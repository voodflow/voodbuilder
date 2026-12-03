<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Modules;

use Illuminate\Support\Str;
use Voodflow\Voodbuilder\Models\ChromeLayout;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport;
use Voodflow\Voodbuilder\SitePack\SitePackModule;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;

/**
 * Full site chrome layouts (navbar/footer shell) with their reading typography.
 *
 * Stable unit key: `slug`. The UUID is exported too: pages point at it, so
 * keeping it lets a page import stay linked to the right layout.
 */
final class ChromeLayoutsModule extends SitePackModule
{
    public function key(): string
    {
        return 'chrome_layouts';
    }

    public function label(): string
    {
        return 'Layout del sito';
    }

    public function file(): string
    {
        return 'chrome-layouts.json';
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        return ChromeLayout::query()
            ->orderBy('name')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->map(fn (ChromeLayout $layout): SitePackUnit => new SitePackUnit(
                key: $this->prefixed($this->unitKey($layout)),
                label: $layout->name . ' — ' . $layout->slug,
                module: $this->key(),
            ))
            ->all();
    }

    protected function rows(ExportScope $scope): array
    {
        $allowed = $scope->unitKeysFor($this->key());
        $rows = [];

        foreach (ChromeLayout::query()->orderBy('name')->get() as $layout) {
            $unitKey = $this->unitKey($layout);

            if (! $this->allows($allowed, $unitKey)) {
                continue;
            }

            $rows[] = [
                'unit_key' => $unitKey,
                'uuid' => (string) $layout->getKey(),
                'name' => $layout->name,
                'slug' => $layout->slug,
                'html' => $layout->html,
                'css' => $layout->css,
                'js' => $layout->js,
                'enabled' => (bool) $layout->enabled,
                'is_default' => (bool) $layout->is_default,
                'channel_ids' => $this->jsonArray($layout->channel_ids),
                'content_width' => $layout->content_width,
                'content_max_width' => $layout->content_max_width,
                'chrome_width' => $layout->chrome_width,
                'reading_font' => $layout->reading_font,
                'reading_heading_font' => $layout->reading_heading_font,
                'reading_type_scale' => $this->jsonArray($layout->reading_type_scale),
            ];
        }

        return $rows;
    }

    protected function importRows(array $rows, PackageReader $reader, ImportOptions $options, ImportReport $report, ?array $allowedUnits): void
    {
        foreach ($rows as $row) {
            $slug = trim((string) ($row['slug'] ?? ''));

            if ($slug === '') {
                $report->error('Layout senza slug nel pacchetto: ignorato.');

                continue;
            }

            if (! $this->allows($allowedUnits, $slug)) {
                $report->skipped++;

                continue;
            }

            /** @var ChromeLayout|null $existing */
            $existing = ChromeLayout::query()->where('slug', $slug)->first()
                ?? (isset($row['uuid']) && is_string($row['uuid'])
                    ? ChromeLayout::query()->whereKey($row['uuid'])->first()
                    : null);

            if ($existing !== null && $options->mode === ImportMode::Skip) {
                $report->skipped++;
                $report->info("Layout [{$slug}] già presente: non modificato.");

                continue;
            }

            $attributes = $this->attributes($row, $report, $existing);

            if ($existing !== null && $options->mode === ImportMode::Duplicate) {
                $attributes['id'] = (string) Str::uuid();
                $attributes['slug'] = $this->uniqueSlug($slug);
                $attributes['is_default'] = false;

                if (! $options->dryRun) {
                    ChromeLayout::query()->create($attributes);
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

            $attributes['id'] = $this->availableUuid($row['uuid'] ?? null);
            $attributes['slug'] = $slug;

            if (! $options->dryRun) {
                ChromeLayout::query()->create($attributes);
            }

            $report->created++;
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function attributes(array $row, ImportReport $report, ?ChromeLayout $existing): array
    {
        $isDefault = (bool) ($row['is_default'] ?? false);

        // A second default would make the destination pick one at random.
        if ($isDefault) {
            $taken = ChromeLayout::query()
                ->where('is_default', true)
                ->when($existing !== null, fn ($query) => $query->whereKeyNot($existing->getKey()))
                ->exists();

            if ($taken) {
                $isDefault = false;
                $report->warning("Layout [{$row['slug']}]: esiste già un layout predefinito, il flag is_default non è stato importato.");
            }
        }

        return [
            'name' => (string) ($row['name'] ?? $row['slug']),
            'html' => (string) ($row['html'] ?? ''),
            'css' => $row['css'] ?? null,
            'js' => $row['js'] ?? null,
            'enabled' => (bool) ($row['enabled'] ?? true),
            'is_default' => $isDefault,
            'channel_ids' => is_array($row['channel_ids'] ?? null) ? $row['channel_ids'] : null,
            'content_width' => $row['content_width'] ?? null,
            'content_max_width' => $row['content_max_width'] ?? null,
            'chrome_width' => $row['chrome_width'] ?? null,
            'reading_font' => $row['reading_font'] ?? null,
            'reading_heading_font' => $row['reading_heading_font'] ?? null,
            'reading_type_scale' => is_array($row['reading_type_scale'] ?? null) ? $row['reading_type_scale'] : null,
        ];
    }

    private function unitKey(ChromeLayout $layout): string
    {
        return (string) $layout->slug;
    }

    private function availableUuid(mixed $uuid): string
    {
        if (is_string($uuid) && $uuid !== '' && ! ChromeLayout::query()->whereKey($uuid)->exists()) {
            return $uuid;
        }

        return (string) Str::uuid();
    }

    private function uniqueSlug(string $slug): string
    {
        $candidate = $slug . '-copia';
        $suffix = 2;

        while (ChromeLayout::query()->where('slug', $candidate)->exists()) {
            $candidate = $slug . '-copia-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }
}
