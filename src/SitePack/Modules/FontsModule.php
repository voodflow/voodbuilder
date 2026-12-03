<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Modules;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Voodflow\Voodbuilder\Models\CustomFont;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageWriter;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport;
use Voodflow\Voodbuilder\SitePack\SitePackModule;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;

/**
 * Author-uploaded webfonts: the database row **and** the binary faces.
 *
 * Stable unit key: `slug`. Faces travel inside `files/<slug>/…`, so a
 * production site gets a working @font-face without touching the media library.
 */
final class FontsModule extends SitePackModule
{
    public function key(): string
    {
        return 'fonts';
    }

    public function label(): string
    {
        return 'Font personalizzati';
    }

    public function file(): string
    {
        return 'fonts.json';
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        return CustomFont::query()
            ->orderBy('family')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->map(fn (CustomFont $font): SitePackUnit => new SitePackUnit(
                key: $this->prefixed($font->slug),
                label: $font->family . ' — ' . $font->slug,
                module: $this->key(),
            ))
            ->all();
    }

    protected function rows(ExportScope $scope): array
    {
        $allowed = $scope->unitKeysFor($this->key());
        $rows = [];

        foreach (CustomFont::query()->orderBy('family')->get() as $font) {
            if (! $this->allows($allowed, $font->slug)) {
                continue;
            }

            $rows[] = [
                'unit_key' => $font->slug,
                'family' => $font->family,
                'slug' => $font->slug,
                'category' => $font->category,
                'stack' => $font->stack,
                'weights' => $this->jsonArray($font->weights),
                'files' => $this->jsonArray($font->files),
                'is_active' => (bool) $font->is_active,
                'assets' => $this->assets($font),
            ];
        }

        return $rows;
    }

    protected function exportFiles(PackageWriter $writer, array $rows, ExportScope $scope): void
    {
        $disk = Storage::disk($this->disk());

        foreach ($rows as $row) {
            $assets = $row['assets'] ?? [];

            if (! is_array($assets)) {
                continue;
            }

            foreach ($assets as $asset) {
                if (! is_array($asset)) {
                    continue;
                }

                $path = (string) ($asset['path'] ?? '');
                $pack = (string) ($asset['pack'] ?? '');

                if ($path === '' || $pack === '') {
                    continue;
                }

                $contents = $this->readAsset($disk, $path);

                if ($contents === null) {
                    continue;
                }

                $writer->putContents($pack, $contents);
            }
        }
    }

    protected function importRows(array $rows, PackageReader $reader, ImportOptions $options, ImportReport $report, ?array $allowedUnits): void
    {
        $disk = Storage::disk($this->disk());

        foreach ($rows as $row) {
            $slug = trim((string) ($row['slug'] ?? ''));

            if ($slug === '') {
                $report->error('Font senza slug nel pacchetto: ignorato.');

                continue;
            }

            if (! $this->allows($allowedUnits, $slug)) {
                $report->skipped++;

                continue;
            }

            /** @var CustomFont|null $existing */
            $existing = CustomFont::query()->where('slug', $slug)->first();

            if ($existing !== null && $options->mode === ImportMode::Skip) {
                $report->skipped++;
                $report->info("Font [{$slug}] già presente: non modificato.");

                continue;
            }

            if ($existing !== null && $options->mode === ImportMode::Duplicate) {
                $report->skipped++;
                $report->warning("Font [{$slug}]: la duplicazione non è supportata, ignorato.");

                continue;
            }

            $attributes = [
                'family' => (string) ($row['family'] ?? $slug),
                'slug' => $slug,
                'category' => (string) ($row['category'] ?? 'sans-serif'),
                'stack' => (string) ($row['stack'] ?? ''),
                'weights' => is_array($row['weights'] ?? null) ? $row['weights'] : [],
                'files' => is_array($row['files'] ?? null) ? $row['files'] : [],
                'is_active' => (bool) ($row['is_active'] ?? true),
            ];

            if ($existing !== null) {
                if (! $options->dryRun) {
                    $existing->fill($attributes)->save();
                }

                $report->updated++;
            } else {
                if (! $options->dryRun) {
                    CustomFont::query()->create($attributes);
                }

                $report->created++;
            }

            if ($options->importFiles && ! $options->dryRun) {
                $this->restoreAssets($reader, $disk, $row, $report);
            }
        }
    }

    /**
     * @return list<array{path: string, pack: string}>
     */
    private function assets(CustomFont $font): array
    {
        $assets = [];

        foreach ($font->faces() as $face) {
            $assets[] = [
                'path' => $face['path'],
                'pack' => 'files/' . $font->slug . '/' . basename($face['path']),
            ];
        }

        return $assets;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function restoreAssets(PackageReader $reader, Filesystem $disk, array $row, ImportReport $report): void
    {
        $assets = $row['assets'] ?? [];

        if (! is_array($assets)) {
            return;
        }

        foreach ($assets as $asset) {
            if (! is_array($asset)) {
                continue;
            }

            $path = (string) ($asset['path'] ?? '');
            $pack = (string) ($asset['pack'] ?? '');

            if ($path === '' || $pack === '') {
                continue;
            }

            $contents = $reader->contents($pack);

            if ($contents === null) {
                $report->warning("Font [{$row['slug']}]: file {$pack} assente nel pacchetto.");

                continue;
            }

            $disk->put($path, $contents);
        }
    }

    private function readAsset(Filesystem $disk, string $path): ?string
    {
        if (! $disk->exists($path)) {
            return null;
        }

        $contents = $disk->get($path);

        return is_string($contents) ? $contents : null;
    }

    private function disk(): string
    {
        return (string) config('voodbuilder.fonts.custom.disk', 'public');
    }
}
