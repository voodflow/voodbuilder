<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Modules;

use Voodflow\Voodbuilder\Models\ApiDataSource;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport;
use Voodflow\Voodbuilder\SitePack\SitePackModule;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;

/**
 * Editor data sources (HTTP / static / eloquent / callback).
 *
 * Stable unit key: `slug`. Credentials inside `config` are redacted on export
 * and never overwritten on import, so a pack can travel through a repository
 * or a shared disk without leaking tokens and production keeps its own.
 */
final class ApiDataSourcesModule extends SitePackModule
{
    /**
     * Keys whose value is a credential.
     */
    private const SECRET_PATTERN = '/(token|secret|password|passwd|api[_-]?key|authorization|bearer|private[_-]?key)/i';

    public function key(): string
    {
        return 'api_sources';
    }

    public function label(): string
    {
        return 'Sorgenti API';
    }

    public function file(): string
    {
        return 'api-sources.json';
    }

    public function dependencies(): array
    {
        return [];
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        return ApiDataSource::query()
            ->orderBy('name')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->map(fn (ApiDataSource $source): SitePackUnit => new SitePackUnit(
                key: $this->prefixed($source->slug),
                label: $source->name . ' — ' . $source->slug,
                module: $this->key(),
            ))
            ->all();
    }

    protected function rows(ExportScope $scope): array
    {
        $allowed = $scope->unitKeysFor($this->key());
        $rows = [];

        foreach (ApiDataSource::query()->orderBy('name')->get() as $source) {
            if (! $this->allows($allowed, $source->slug)) {
                continue;
            }

            [$config, $redacted] = $this->redact($this->jsonArray($source->config));

            $rows[] = [
                'unit_key' => $source->slug,
                'name' => $source->name,
                'slug' => $source->slug,
                'driver' => $this->scalar($source->driver),
                'enabled' => (bool) $source->enabled,
                'description' => $source->description,
                'cache_ttl_seconds' => (int) $source->cache_ttl_seconds,
                'config' => $config,
                'redacted' => $redacted,
            ];
        }

        return $rows;
    }

    protected function importRows(array $rows, PackageReader $reader, ImportOptions $options, ImportReport $report, ?array $allowedUnits): void
    {
        foreach ($rows as $row) {
            $slug = trim((string) ($row['slug'] ?? ''));

            if ($slug === '') {
                $report->error('Sorgente API senza slug nel pacchetto: ignorata.');

                continue;
            }

            if (! $this->allows($allowedUnits, $slug)) {
                $report->skipped++;

                continue;
            }

            /** @var ApiDataSource|null $existing */
            $existing = ApiDataSource::query()->where('slug', $slug)->first();

            if ($existing !== null && $options->mode === ImportMode::Skip) {
                $report->skipped++;
                $report->info("Sorgente API [{$slug}] già presente: non modificata.");

                continue;
            }

            if ($existing !== null && $options->mode === ImportMode::Duplicate) {
                $report->skipped++;
                $report->warning("Sorgente API [{$slug}]: la duplicazione non è supportata, ignorata.");

                continue;
            }

            $incoming = is_array($row['config'] ?? null) ? $row['config'] : [];
            $redacted = is_array($row['redacted'] ?? null) ? $row['redacted'] : [];

            $attributes = [
                'name' => (string) ($row['name'] ?? $slug),
                'slug' => $slug,
                'driver' => (string) ($row['driver'] ?? 'http'),
                'enabled' => (bool) ($row['enabled'] ?? true),
                'description' => $row['description'] ?? null,
                'cache_ttl_seconds' => (int) ($row['cache_ttl_seconds'] ?? 0),
                'config' => $existing !== null
                    ? $this->mergeConfig($this->jsonArray($existing->config), $incoming, $redacted)
                    : $incoming,
            ];

            if ($existing !== null) {
                if (! $options->dryRun) {
                    $existing->fill($attributes)->save();
                }

                $report->updated++;
            } else {
                if (! $options->dryRun) {
                    ApiDataSource::query()->create($attributes);
                }

                $report->created++;

                if ($redacted !== []) {
                    $report->warning("Sorgente API [{$slug}]: compila a mano le credenziali sul server ({$this->redactedCount($redacted)} valori).");
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private function redact(array $config, string $prefix = ''): array
    {
        $redacted = [];

        foreach ($config as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (is_array($value)) {
                [$config[$key], $nested] = $this->redact($value, $path);
                $redacted = array_merge($redacted, $nested);

                continue;
            }

            if (preg_match(self::SECRET_PATTERN, (string) $key) === 1 && $value !== null && $value !== '') {
                $config[$key] = null;
                $redacted[] = $path;
            }
        }

        return [$config, $redacted];
    }

    /**
     * Keep the destination credentials for every redacted path.
     *
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $incoming
     * @param  list<string>  $redacted
     * @return array<string, mixed>
     */
    private function mergeConfig(array $existing, array $incoming, array $redacted): array
    {
        $merged = $existing;

        foreach ($incoming as $key => $value) {
            if (is_array($value)) {
                $current = is_array($existing[$key] ?? null) ? $existing[$key] : [];
                $merged[$key] = $this->mergeConfig($current, $value, $redacted);

                continue;
            }

            if ($value === null) {
                continue;
            }

            $merged[$key] = $value;
        }

        return $merged;
    }

    /**
     * @param  list<string>  $redacted
     */
    private function redactedCount(array $redacted): int
    {
        return count($redacted);
    }
}
