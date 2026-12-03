<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Modules;

use Voodflow\Voodbuilder\Models\BuilderGlobalClass;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport;
use Voodflow\Voodbuilder\SitePack\SitePackModule;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;

/**
 * Author-defined global CSS classes (voodflow/voodbuilder-components).
 *
 * Stable unit key: `name`.
 */
final class GlobalClassesModule extends SitePackModule
{
    public function key(): string
    {
        return 'global_classes';
    }

    public function label(): string
    {
        return 'Classi globali';
    }

    public function file(): string
    {
        return 'global-classes.json';
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        return BuilderGlobalClass::query()
            ->orderBy('name')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->map(fn (BuilderGlobalClass $class): SitePackUnit => new SitePackUnit(
                key: $this->prefixed($class->name),
                label: $class->label . ' — .' . $class->name,
                module: $this->key(),
            ))
            ->all();
    }

    protected function rows(ExportScope $scope): array
    {
        $allowed = $scope->unitKeysFor($this->key());
        $rows = [];

        foreach (BuilderGlobalClass::query()->orderBy('name')->get() as $class) {
            if (! $this->allows($allowed, $class->name)) {
                continue;
            }

            $rows[] = [
                'unit_key' => $class->name,
                'name' => $class->name,
                'label' => $class->label,
                'css' => $class->css,
                'locked' => (bool) $class->locked,
            ];
        }

        return $rows;
    }

    protected function importRows(array $rows, PackageReader $reader, ImportOptions $options, ImportReport $report, ?array $allowedUnits): void
    {
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));

            if ($name === '') {
                $report->error('Classe globale senza nome nel pacchetto: ignorata.');

                continue;
            }

            if (! $this->allows($allowedUnits, $name)) {
                $report->skipped++;

                continue;
            }

            $attributes = [
                'name' => $name,
                'label' => (string) ($row['label'] ?? $name),
                'css' => (string) ($row['css'] ?? ''),
                'locked' => (bool) ($row['locked'] ?? false),
            ];

            /** @var BuilderGlobalClass|null $existing */
            $existing = BuilderGlobalClass::query()->where('name', $name)->first();

            if ($existing !== null && $options->mode === ImportMode::Skip) {
                $report->skipped++;
                $report->info("Classe [{$name}] già presente: non modificata.");

                continue;
            }

            if ($existing !== null && $options->mode === ImportMode::Duplicate) {
                $attributes['name'] = $this->uniqueName($name);

                if (! $options->dryRun) {
                    BuilderGlobalClass::query()->create($attributes);
                }

                $report->duplicated++;

                continue;
            }

            if ($existing !== null) {
                if (! $options->dryRun) {
                    $existing->fill($attributes)->save();
                }

                $report->updated++;

                continue;
            }

            if (! $options->dryRun) {
                BuilderGlobalClass::query()->create($attributes);
            }

            $report->created++;
        }
    }

    private function uniqueName(string $name): string
    {
        $candidate = $name . '-copia';
        $suffix = 2;

        while (BuilderGlobalClass::query()->where('name', $candidate)->exists()) {
            $candidate = $name . '-copia-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }
}
