<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Modules;

use Voodflow\Voodbuilder\Models\BuilderComponent;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport;
use Voodflow\Voodbuilder\SitePack\SitePackModule;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;

/**
 * Saved component library (voodflow/voodbuilder-components).
 *
 * Stable unit key: `name|category`.
 */
final class ComponentsModule extends SitePackModule
{
    public function key(): string
    {
        return 'components';
    }

    public function label(): string
    {
        return 'Componenti salvati';
    }

    public function file(): string
    {
        return 'components.json';
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        return BuilderComponent::query()
            ->orderBy('name')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->map(fn (BuilderComponent $component): SitePackUnit => new SitePackUnit(
                key: $this->prefixed($this->unitKey($component->name, $component->category)),
                label: trim($component->name . ' · ' . ($component->category ?? '—')),
                module: $this->key(),
            ))
            ->all();
    }

    protected function rows(ExportScope $scope): array
    {
        $allowed = $scope->unitKeysFor($this->key());
        $rows = [];

        foreach (BuilderComponent::query()->orderBy('name')->get() as $component) {
            $unitKey = $this->unitKey($component->name, $component->category);

            if (! $this->allows($allowed, $unitKey)) {
                continue;
            }

            $rows[] = [
                'unit_key' => $unitKey,
                'name' => $component->name,
                'category' => $component->category,
                'description' => $component->description,
                'html' => $component->html,
                'css' => $component->css,
                'properties' => $this->jsonArray($component->properties),
            ];
        }

        return $rows;
    }

    protected function importRows(array $rows, PackageReader $reader, ImportOptions $options, ImportReport $report, ?array $allowedUnits): void
    {
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));

            if ($name === '') {
                $report->error('Componente senza nome nel pacchetto: ignorato.');

                continue;
            }

            $category = isset($row['category']) ? (string) $row['category'] : null;
            $unitKey = $this->unitKey($name, $category);

            if (! $this->allows($allowedUnits, $unitKey)) {
                $report->skipped++;

                continue;
            }

            $html = (string) ($row['html'] ?? '');

            $attributes = [
                'name' => $name,
                'category' => $category,
                'description' => $row['description'] ?? null,
                'html' => $html,
                'css' => (string) ($row['css'] ?? ''),
                'html_checksum' => $this->checksum($html),
                'properties' => is_array($row['properties'] ?? null) ? $row['properties'] : null,
            ];

            /** @var BuilderComponent|null $existing */
            $existing = BuilderComponent::query()
                ->where('name', $name)
                ->where('category', $category)
                ->first();

            if ($existing !== null && $options->mode === ImportMode::Skip) {
                $report->skipped++;
                $report->info("Componente [{$unitKey}] già presente: non modificato.");

                continue;
            }

            if ($existing !== null && $options->mode === ImportMode::Duplicate) {
                $attributes['name'] = $name . ' (copia)';

                if (! $options->dryRun) {
                    BuilderComponent::query()->create($attributes);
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
                BuilderComponent::query()->create($attributes);
            }

            $report->created++;
        }
    }

    private function unitKey(string $name, ?string $category): string
    {
        return $name . '|' . ($category ?? '');
    }

    private function checksum(string $html): ?string
    {
        $normalizer = 'Voodflow\\Voodbuilder\\Support\\Editor\\EditorPastedComponentNormalizer';

        if (class_exists($normalizer) && method_exists($normalizer, 'htmlChecksum')) {
            return (string) $normalizer::htmlChecksum($html);
        }

        return $html === '' ? null : hash('sha256', $html);
    }
}
