<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Modules;

use Voodflow\Voodbuilder\Models\PageTemplate;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport;
use Voodflow\Voodbuilder\SitePack\SitePackModule;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;

/**
 * Reusable editor page templates (the section/catalog library).
 *
 * Stable unit key: `name|category`.
 */
final class PageTemplatesModule extends SitePackModule
{
    public function key(): string
    {
        return 'page_templates';
    }

    public function label(): string
    {
        return 'Template di pagina';
    }

    public function file(): string
    {
        return 'page-templates.json';
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        return PageTemplate::query()
            ->orderBy('name')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->filter(fn (PageTemplate $template): bool => $search === null
                || $search === ''
                || str_contains(mb_strtolower($template->name), mb_strtolower($search)))
            ->map(fn (PageTemplate $template): SitePackUnit => new SitePackUnit(
                key: $this->prefixed($this->unitKey($template->name, $template->category)),
                label: trim($template->name . ' · ' . ($template->category ?? '—')),
                module: $this->key(),
            ))
            ->all();
    }

    protected function rows(ExportScope $scope): array
    {
        $allowed = $scope->unitKeysFor($this->key());
        $rows = [];

        foreach (PageTemplate::query()->orderBy('name')->get() as $template) {
            $unitKey = $this->unitKey($template->name, $template->category);

            if (! $this->allows($allowed, $unitKey)) {
                continue;
            }

            $rows[] = [
                'unit_key' => $unitKey,
                'name' => $template->name,
                'category' => $template->category,
                'description' => $template->description,
                'html' => $template->html,
                'css' => $template->css ?? '',
                'js' => $template->js ?? '',
            ];
        }

        return $rows;
    }

    protected function importRows(array $rows, PackageReader $reader, ImportOptions $options, ImportReport $report, ?array $allowedUnits): void
    {
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));

            if ($name === '') {
                $report->error('Template senza nome nel pacchetto: ignorato.');

                continue;
            }

            $category = isset($row['category']) ? (string) $row['category'] : null;
            $unitKey = $this->unitKey($name, $category);

            if (! $this->allows($allowedUnits, $unitKey)) {
                $report->skipped++;

                continue;
            }

            $attributes = [
                'name' => $name,
                'category' => $category,
                'description' => $row['description'] ?? null,
                'html' => (string) ($row['html'] ?? ''),
                'css' => (string) ($row['css'] ?? ''),
                'js' => (string) ($row['js'] ?? ''),
            ];

            /** @var PageTemplate|null $existing */
            $existing = PageTemplate::query()
                ->where('name', $name)
                ->where('category', $category)
                ->first();

            if ($existing !== null && $options->mode === ImportMode::Skip) {
                $report->skipped++;
                $report->info("Template [{$unitKey}] già presente: non modificato.");

                continue;
            }

            if ($existing !== null && $options->mode === ImportMode::Duplicate) {
                $attributes['name'] = $this->uniqueName($name, $category);

                if (! $options->dryRun) {
                    PageTemplate::query()->create($attributes);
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
                PageTemplate::query()->create($attributes);
            }

            $report->created++;
        }
    }

    private function unitKey(string $name, ?string $category): string
    {
        return $name . '|' . ($category ?? '');
    }

    private function uniqueName(string $name, ?string $category): string
    {
        $candidate = $name . ' (copia)';
        $suffix = 2;

        while (PageTemplate::query()->where('name', $candidate)->where('category', $category)->exists()) {
            $candidate = $name . ' (copia ' . $suffix . ')';
            $suffix++;
        }

        return $candidate;
    }
}
