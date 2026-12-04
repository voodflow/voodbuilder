<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Voodflow\Voodbuilder\Support\VoodbuilderPackageVersion;
use ZipArchive;

/**
 * Export / import of a VoodBuilder site as a self-contained ZIP.
 *
 * The layout is deliberately identical to a Vportable pack (`manifest.json`,
 * `packages/voodbuilder/*.json`, `checksums.json`), so:
 *  - `voodbuilder:site-pack export` works on a site without the portable plugin;
 *  - `vportable:import` accepts the same ZIP when the module is registered;
 *  - a pack produced by Vportable can be imported by the standalone command.
 */
final class SitePack
{
    public const FORMAT = 'voodflow-pack';

    public const FORMAT_VERSION = 1;

    public const MODULE_KEY = 'voodbuilder';

    public const SITE_PACK_FORMAT = 'voodbuilder-site-pack';

    public function __construct(private readonly SitePackRegistry $registry) {}

    public static function make(): self
    {
        return app(self::class);
    }

    public function registry(): SitePackRegistry
    {
        return $this->registry;
    }

    /**
     * Write the pack files into an existing directory.
     *
     * @return array{manifest: array<string, mixed>, counts: array<string, int>}
     */
    public function exportToDirectory(string $root, ExportScope $scope, ?string $label = null): array
    {
        File::ensureDirectoryExists($root);

        $writer = new DirectoryPackageWriter($root . '/packages/' . self::MODULE_KEY);
        $counts = [];

        foreach ($this->registry->ordered() as $module) {
            if ($scope->isSelective() && $scope->unitKeysFor($module->key()) === []) {
                continue;
            }

            $counts[$module->key()] = $module->export($writer, $scope);
        }

        $media = (new SitePackMedia)->export($root, $scope);
        $manifest = $this->manifest($scope, $counts, $label, $media);

        (new DirectoryPackageWriter($root))->putJson('manifest.json', $manifest);
        PackChecksums::write($root);

        return ['manifest' => $manifest, 'counts' => $counts];
    }

    /**
     * Build a ZIP and return its path.
     *
     * @return array{path: string, manifest: array<string, mixed>, counts: array<string, int>}
     */
    public function exportZip(string $zipPath, ExportScope $scope, ?string $label = null): array
    {
        $work = $this->tempDirectory('site-pack-export-');

        try {
            $result = $this->exportToDirectory($work, $scope, $label);
            $this->zip($work, $zipPath);

            return ['path' => $zipPath, ...$result];
        } finally {
            File::deleteDirectory($work);
        }
    }

    public function importFromDirectory(string $root, ImportOptions $options): ImportReport
    {
        $report = new ImportReport;

        if (! is_dir($root . '/packages/' . self::MODULE_KEY)) {
            $report->error('Il pacchetto non contiene la cartella packages/' . self::MODULE_KEY . ': non è un pacchetto VoodBuilder.');

            return $report;
        }

        $this->verifyChecksums($root, $report);

        $media = new SitePackMedia;

        // Vault media first so UUID-stable rows exist before content rewrite.
        $media->import($root, $options, $report);

        $reader = new DirectoryPackageReader($root . '/packages/' . self::MODULE_KEY);

        foreach ($this->registry->ordered() as $module) {
            if (! $reader->has($module->file())) {
                continue;
            }

            if ($options->unitKeys !== null && $options->unitKeysFor($module->key()) === []) {
                continue;
            }

            $module->import($reader, $options, $report);
        }

        // Branding + remap `src` after entity rows (and settings) are in place.
        $media->finalize($root, $options, $report);

        return $report;
    }

    public function importZip(string $zipPath, ImportOptions $options): ImportReport
    {
        if (! is_file($zipPath)) {
            $report = new ImportReport;
            $report->error("Pacchetto non trovato: {$zipPath}");

            return $report;
        }

        $work = $this->tempDirectory('site-pack-import-');

        try {
            $this->unzip($zipPath, $work);

            return $this->importFromDirectory($work, $options);
        } finally {
            File::deleteDirectory($work);
        }
    }

    /**
     * Destination used by the CLI/UI when no path is given.
     */
    public function defaultDirectory(): string
    {
        $configured = (string) config('voodbuilder.site_packs.directory', 'voodbuilder/site-packs');

        return str_starts_with($configured, '/')
            ? $configured
            : storage_path('app/' . trim($configured, '/'));
    }

    public function defaultZipPath(?string $label = null): string
    {
        $slug = $label === null || $label === ''
            ? 'site'
            : preg_replace('/[^a-z0-9]+/i', '-', $label);

        return $this->defaultDirectory() . '/voodbuilder-' . trim((string) $slug, '-') . '-' . now()->format('Ymd-His') . '.zip';
    }

    /**
     * @return list<SitePackUnit>
     */
    public function units(?string $search = null, int $limit = 50): array
    {
        return $this->registry->units($search, $limit);
    }

    /**
     * Units of the running site grouped by module, for the export picker.
     *
     * @return array<string, array{label: string, units: list<SitePackUnit>}>
     */
    public function unitGroups(?string $search = null, int $limit = 200): array
    {
        return $this->registry->unitGroups($search, $limit);
    }

    /**
     * Units carried by an existing archive, grouped by module.
     *
     * The import picker cannot read the local database: the pack may come from
     * another installation and carry rows this site never had. It lists what
     * the archive really contains, read from the `unit_key` of every exported
     * row.
     *
     * @return array<string, array{label: string, units: list<SitePackUnit>}>
     */
    public function unitsInZip(string $zipPath): array
    {
        if (! is_file($zipPath)) {
            return [];
        }

        $work = $this->tempDirectory('site-pack-units-');

        try {
            $this->unzip($zipPath, $work);

            $reader = new DirectoryPackageReader($work . '/packages/' . self::MODULE_KEY);
            $groups = [];

            foreach ($this->registry->ordered() as $module) {
                if (! $reader->has($module->file())) {
                    continue;
                }

                $payload = $reader->getJson($module->file());
                $rows = $payload['rows'] ?? [];

                if (! is_array($rows)) {
                    continue;
                }

                $units = [];

                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $unitKey = (string) ($row['unit_key'] ?? '');

                    if ($unitKey === '') {
                        continue;
                    }

                    $units[] = new SitePackUnit(
                        key: $module->key() . ':' . $unitKey,
                        label: $module->rowLabel($row),
                        module: $module->key(),
                        meta: ['unit_key' => $unitKey],
                    );
                }

                if ($units === []) {
                    continue;
                }

                $groups[$module->key()] = [
                    'label' => $module->label(),
                    'units' => $units,
                ];
            }

            return $groups;
        } finally {
            File::deleteDirectory($work);
        }
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array{included: bool, reference_count: int, bridge: ?string, branding_count?: int}  $media
     * @return array<string, mixed>
     */
    private function manifest(ExportScope $scope, array $counts, ?string $label, array $media = []): array
    {
        $modules = [];

        foreach ($this->registry->ordered() as $module) {
            $modules[] = [
                'key' => $module->key(),
                'label' => $module->label(),
                'file' => $module->file(),
                'count' => $counts[$module->key()] ?? 0,
                'dependencies' => $module->dependencies(),
            ];
        }

        return [
            'format' => self::FORMAT,
            'format_version' => self::FORMAT_VERSION,
            'generator' => 'voodflow/voodbuilder',
            'generator_version' => $this->version(),
            'created_at' => now()->toIso8601String(),
            'label' => $label,
            'scope' => ['modules' => [self::MODULE_KEY], 'units' => $scope->unitKeys],
            'source' => [
                'app_name' => (string) config('app.name'),
                'app_url' => (string) config('app.url'),
                'locale' => (string) config('app.locale'),
            ],
            'packages' => [[
                'key' => self::MODULE_KEY,
                'label' => 'Voodbuilder',
                'version' => (string) 1,
                'dependencies' => [],
                'selective' => $scope->isSelective(),
                'unit_keys' => $scope->unitKeys,
            ]],
            'media' => [
                'included' => (bool) ($media['included'] ?? false),
                'reference_count' => (int) ($media['reference_count'] ?? 0),
                'bridge' => $media['bridge'] ?? null,
                'branding_count' => (int) ($media['branding_count'] ?? 0),
            ],
            self::MODULE_KEY => [
                'format' => self::SITE_PACK_FORMAT,
                'format_version' => self::FORMAT_VERSION,
                'modules' => $modules,
            ],
        ];
    }

    private function verifyChecksums(string $root, ImportReport $report): void
    {
        $path = $root . '/checksums.json';

        if (! is_file($path)) {
            return;
        }

        /** @var array<string, string> $expected */
        $expected = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($expected)) {
            return;
        }

        $failed = PackChecksums::verify($root, $expected);

        if ($failed !== []) {
            $report->warning('Checksum non corrispondenti per: ' . implode(', ', array_slice($failed, 0, 5)));
        }
    }

    private function version(): string
    {
        return class_exists(VoodbuilderPackageVersion::class)
            ? VoodbuilderPackageVersion::current()
            : 'unknown';
    }

    private function tempDirectory(string $prefix): string
    {
        $path = storage_path('framework/cache/' . $prefix . bin2hex(random_bytes(6)));
        File::ensureDirectoryExists($path);

        return $path;
    }

    private function zip(string $sourceDir, string $zipPath): void
    {
        File::ensureDirectoryExists(dirname($zipPath));

        if (is_file($zipPath)) {
            File::delete($zipPath);
        }

        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Unable to create zip [{$zipPath}].");
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $absolute = $file->getPathname();
            $relative = ltrim(str_replace('\\', '/', substr($absolute, strlen(rtrim($sourceDir, DIRECTORY_SEPARATOR)))), '/');
            $zip->addFile($absolute, $relative);
        }

        $zip->close();
    }

    private function unzip(string $zipPath, string $targetDir): void
    {
        File::ensureDirectoryExists($targetDir);

        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException("Unable to open zip [{$zipPath}].");
        }

        $zip->extractTo($targetDir);
        $zip->close();
    }
}
