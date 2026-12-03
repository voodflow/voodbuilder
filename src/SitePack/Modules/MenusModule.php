<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Modules;

use Illuminate\Support\Str;
use Voodflow\Voodbuilder\Models\NavigationMenu;
use Voodflow\Voodbuilder\Models\NavigationMenuItem;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport;
use Voodflow\Voodbuilder\SitePack\SitePackModule;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;

/**
 * Navigation menus and their full item tree.
 *
 * Stable unit key: `slug@locale`. Items are exported as a nested tree and
 * matched on `label + type + link` inside the same parent, so re-importing on a
 * site where an editor sorted or translated the menu does not duplicate rows.
 */
final class MenusModule extends SitePackModule
{
    public function key(): string
    {
        return 'menus';
    }

    public function label(): string
    {
        return 'Menu di navigazione';
    }

    public function file(): string
    {
        return 'menus.json';
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        return NavigationMenu::query()
            ->orderBy('slug')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->map(fn (NavigationMenu $menu): SitePackUnit => new SitePackUnit(
                key: $this->prefixed($this->unitKey($menu)),
                label: $menu->name . ' — ' . $menu->slug . ' [' . $menu->locale . ']',
                module: $this->key(),
                meta: ['slug' => $menu->slug, 'locale' => $menu->locale],
            ))
            ->all();
    }

    protected function rows(ExportScope $scope): array
    {
        $allowed = $scope->unitKeysFor($this->key());
        $rows = [];

        foreach (NavigationMenu::query()->orderBy('slug')->orderBy('locale')->get() as $menu) {
            $unitKey = $this->unitKey($menu);

            if (! $this->allows($allowed, $unitKey)) {
                continue;
            }

            $rows[] = [
                'unit_key' => $unitKey,
                'slug' => $menu->slug,
                'name' => $menu->name,
                'locale' => $menu->locale,
                'translation_group_id' => $menu->translation_group_id,
                'link_display' => $this->scalar($menu->link_display),
                'items' => $this->tree($menu),
            ];
        }

        return $rows;
    }

    protected function importRows(array $rows, PackageReader $reader, ImportOptions $options, ImportReport $report, ?array $allowedUnits): void
    {
        foreach ($rows as $row) {
            $slug = trim((string) ($row['slug'] ?? ''));
            $locale = (string) ($row['locale'] ?? config('app.fallback_locale', 'en'));

            if ($slug === '') {
                $report->error('Menu senza slug nel pacchetto: ignorato.');

                continue;
            }

            $unitKey = $slug . '@' . $locale;

            if (! $this->allows($allowedUnits, $unitKey)) {
                $report->skipped++;

                continue;
            }

            /** @var NavigationMenu|null $menu */
            $menu = NavigationMenu::query()->where('slug', $slug)->where('locale', $locale)->first();

            if ($menu !== null && $options->mode === ImportMode::Duplicate) {
                $menu = $this->copyMenu($row, $options, $report);

                if ($menu === null) {
                    continue;
                }

                if (! $options->dryRun) {
                    $this->importItems($menu, $this->items($row), null, $options, $report, matching: false);
                }

                $report->duplicated++;

                continue;
            }

            if ($menu === null) {
                if (! $options->dryRun) {
                    $menu = NavigationMenu::query()->create([
                        'name' => (string) ($row['name'] ?? $slug),
                        'slug' => $slug,
                        'locale' => $locale,
                        'translation_group_id' => $this->translationGroup($row),
                        'link_display' => $row['link_display'] ?? null,
                    ]);
                }

                $report->created++;

                if (! $options->dryRun) {
                    $this->importItems($menu, $this->items($row), null, $options, $report, matching: false);
                }

                continue;
            }

            if (! $options->dryRun) {
                $menu->fill([
                    'name' => (string) ($row['name'] ?? $menu->name),
                    'link_display' => $row['link_display'] ?? $menu->link_display,
                ])->save();
            }

            $report->updated++;

            if (! $options->dryRun) {
                $this->importItems($menu, $this->items($row), null, $options, $report, matching: true);
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tree(NavigationMenu $menu): array
    {
        $items = NavigationMenuItem::query()
            ->where('menu_id', $menu->getKey())
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $items->map(fn (NavigationMenuItem $item): array => $this->node($item))->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function node(NavigationMenuItem $item): array
    {
        $children = NavigationMenuItem::query()
            ->where('parent_id', $item->getKey())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return [
            'label' => $item->label,
            'description' => $item->description,
            'icon' => $item->icon,
            'dropdown_layout' => $this->scalar($item->dropdown_layout),
            'type' => $item->typeKey(),
            'link' => $item->link,
            'route_parameters' => $this->jsonArray($item->route_parameters),
            'route_match' => $item->route_match,
            'open_in_new_tab' => (bool) $item->open_in_new_tab,
            'sort_order' => (int) $item->sort_order,
            'children' => $children->map(fn (NavigationMenuItem $child): array => $this->node($child))->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<array<string, mixed>>
     */
    private function items(array $row): array
    {
        $items = $row['items'] ?? [];

        if (! is_array($items)) {
            return [];
        }

        return array_values(array_filter($items, 'is_array'));
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function copyMenu(array $row, ImportOptions $options, ImportReport $report): ?NavigationMenu
    {
        if ($options->dryRun) {
            return null;
        }

        $slug = (string) $row['slug'];
        $locale = (string) ($row['locale'] ?? config('app.fallback_locale', 'en'));

        return NavigationMenu::query()->create([
            'name' => trim((string) ($row['name'] ?? $slug)) . ' (copia)',
            'slug' => $this->uniqueSlug($slug, $locale),
            'locale' => $locale,
            'translation_group_id' => (string) Str::uuid(),
            'link_display' => $row['link_display'] ?? null,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function importItems(
        NavigationMenu $menu,
        array $items,
        ?int $parentId,
        ImportOptions $options,
        ImportReport $report,
        bool $matching,
    ): void {
        foreach ($items as $index => $item) {
            $attributes = [
                'label' => (string) ($item['label'] ?? ''),
                'description' => $item['description'] ?? null,
                'icon' => $item['icon'] ?? null,
                'dropdown_layout' => $item['dropdown_layout'] ?? null,
                'type' => (string) ($item['type'] ?? 'url'),
                'link' => $item['link'] ?? null,
                'route_parameters' => is_array($item['route_parameters'] ?? null) ? $item['route_parameters'] : null,
                'route_match' => $item['route_match'] ?? null,
                'open_in_new_tab' => (bool) ($item['open_in_new_tab'] ?? false),
                'sort_order' => (int) ($item['sort_order'] ?? $index),
            ];

            /** @var NavigationMenuItem|null $existing */
            $existing = $matching ? $this->matchingItem($menu, $parentId, $attributes) : null;

            if ($existing !== null && $options->mode === ImportMode::Skip) {
                $report->skipped++;
            } elseif ($existing !== null) {
                $existing->fill($attributes)->save();
                $report->updated++;
            } else {
                $existing = NavigationMenuItem::query()->create([
                    ...$attributes,
                    'menu_id' => $menu->getKey(),
                    'parent_id' => $parentId,
                ]);
                $report->created++;
            }

            $children = $item['children'] ?? [];

            if (is_array($children) && $children !== []) {
                $this->importItems(
                    $menu,
                    array_values(array_filter($children, 'is_array')),
                    (int) $existing->getKey(),
                    $options,
                    $report,
                    $matching,
                );
            }
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function matchingItem(NavigationMenu $menu, ?int $parentId, array $attributes): ?NavigationMenuItem
    {
        return NavigationMenuItem::query()
            ->where('menu_id', $menu->getKey())
            ->where('parent_id', $parentId)
            ->where('label', $attributes['label'])
            ->where('type', $attributes['type'])
            ->where(function ($query) use ($attributes): void {
                $link = $attributes['link'];

                if ($link === null || $link === '') {
                    $query->whereNull('link')->orWhere('link', '');
                } else {
                    $query->where('link', $link);
                }
            })
            ->first();
    }

    private function unitKey(NavigationMenu $menu): string
    {
        return $menu->slug . '@' . $menu->locale;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function translationGroup(array $row): string
    {
        $incoming = $row['translation_group_id'] ?? null;

        return is_string($incoming) && $incoming !== '' ? $incoming : (string) Str::uuid();
    }

    private function uniqueSlug(string $slug, string $locale): string
    {
        $candidate = $slug . '-copia';
        $suffix = 2;

        while (NavigationMenu::query()->where('slug', $candidate)->where('locale', $locale)->exists()) {
            $candidate = $slug . '-copia-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }
}
