<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack\Modules;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Voodflow\Voodbuilder\Models\ChromeLayout;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\SitePack\Contracts\PackageReader;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\ImportReport;
use Voodflow\Voodbuilder\SitePack\SitePackModule;
use Voodflow\Voodbuilder\SitePack\SitePackUnit;

/**
 * Site pages, including the whole visual builder payload.
 *
 * Stable unit key: `slug@locale` (the same unique pair the table enforces).
 * Page credentials (password-protected pages) are never exported: they are
 * access secrets, not content.
 */
final class PagesModule extends SitePackModule
{
    public function key(): string
    {
        return 'pages';
    }

    public function label(): string
    {
        return 'Pagine';
    }

    public function file(): string
    {
        return 'pages.json';
    }

    /**
     * @return list<SitePackUnit>
     */
    public function listUnits(?string $search = null, int $limit = 50): array
    {
        $query = SitePage::query()->orderBy('slug');

        if (is_string($search) && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('title', 'like', $term)->orWhere('slug', 'like', $term);
            });
        }

        return $query->limit(max(1, min(200, $limit)))
            ->get()
            ->map(fn (SitePage $page): SitePackUnit => new SitePackUnit(
                key: $this->prefixed($this->unitKey($page)),
                label: sprintf('%s — /%s [%s]', $page->title, $page->slug, $page->locale),
                module: $this->key(),
                meta: ['slug' => $page->slug, 'locale' => $page->locale],
            ))
            ->all();
    }

    protected function rows(ExportScope $scope): array
    {
        $allowed = $scope->unitKeysFor($this->key());
        $rows = [];

        foreach (SitePage::query()->orderBy('locale')->orderBy('slug')->get() as $page) {
            $unitKey = $this->unitKey($page);

            if (! $this->allows($allowed, $unitKey)) {
                continue;
            }

            $rows[] = [
                'unit_key' => $unitKey,
                'slug' => $page->slug,
                'locale' => $page->locale,
                'title' => $page->title,
                'content' => $this->jsonArray($page->content),
                'builder' => $this->scalar($page->builder),
                'builder_payload' => $this->jsonArray($page->builder_payload),
                'layout' => $page->layout,
                'chrome_layout' => $this->chromeLayoutSlug($page->chrome_layout_id),
                'hide_site_footer' => (bool) $page->hide_site_footer,
                'hide_site_nav' => (bool) $page->hide_site_nav,
                'hide_site_header' => (bool) $page->hide_site_header,
                'sub_theme' => $page->sub_theme,
                'section' => $page->section,
                'excerpt' => $page->excerpt,
                'section_home' => (bool) $page->section_home,
                'is_home' => (bool) $page->is_home,
                'is_dynamic' => (bool) $page->is_dynamic,
                'dynamic_channel' => $page->dynamic_channel,
                'dynamic_routes' => $this->jsonArray($page->dynamic_routes),
                'dynamic_priority' => (int) $page->dynamic_priority,
                'translation_group_id' => $page->translation_group_id,
                'published' => (bool) $page->published,
                'published_at' => $page->published_at?->toIso8601String(),
                'visibility' => $this->scalar($page->visibility),
                'password_protected' => (bool) $page->password_protected,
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
                $report->error('Pagina senza slug nel pacchetto: ignorata.');

                continue;
            }

            $unitKey = $slug . '@' . $locale;

            if (! $this->allows($allowedUnits, $unitKey)) {
                $report->skipped++;

                continue;
            }

            /** @var SitePage|null $existing */
            $existing = SitePage::query()->where('slug', $slug)->where('locale', $locale)->first();

            if ($existing !== null && $options->mode === ImportMode::Skip) {
                $report->skipped++;
                $report->info("Pagina [{$unitKey}] già presente: non modificata.");

                continue;
            }

            $attributes = $this->attributes($row, $options, $report, $existing);

            if ($existing !== null && $options->mode === ImportMode::Duplicate) {
                $attributes['slug'] = $this->uniqueSlug($slug, $locale);
                $attributes['is_home'] = false;
                $attributes['section_home'] = false;

                if (! $options->dryRun) {
                    SitePage::query()->create($attributes);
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
                SitePage::query()->create($attributes);
            }

            $report->created++;
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function attributes(array $row, ImportOptions $options, ImportReport $report, ?SitePage $existing): array
    {
        $isHome = (bool) ($row['is_home'] ?? false);

        // Only one home page can exist: a pack must not silently replace the
        // destination home, so the flag is dropped when it is already taken.
        if ($isHome) {
            $taken = SitePage::query()
                ->where('is_home', true)
                ->when($existing !== null, fn (Builder $q) => $q->whereKeyNot($existing->getKey()))
                ->exists();

            if ($taken) {
                $isHome = false;
                $report->warning("Pagina [{$row['slug']}]: esiste già una home, il flag is_home non è stato importato.");
            }
        }

        return [
            'title' => (string) ($row['title'] ?? $row['slug'] ?? 'Page'),
            'slug' => (string) $row['slug'],
            'locale' => (string) ($row['locale'] ?? config('app.fallback_locale', 'en')),
            'content' => is_array($row['content'] ?? null) ? $row['content'] : null,
            'builder' => (string) ($row['builder'] ?? 'visual'),
            'builder_payload' => is_array($row['builder_payload'] ?? null) ? $row['builder_payload'] : null,
            'layout' => (string) ($row['layout'] ?? 'page'),
            'chrome_layout_id' => $this->resolveChromeLayout($row['chrome_layout'] ?? null, $report, $row),
            'hide_site_footer' => (bool) ($row['hide_site_footer'] ?? false),
            'hide_site_nav' => (bool) ($row['hide_site_nav'] ?? false),
            'hide_site_header' => (bool) ($row['hide_site_header'] ?? false),
            'sub_theme' => $row['sub_theme'] ?? null,
            'section' => $row['section'] ?? null,
            'excerpt' => $row['excerpt'] ?? null,
            'section_home' => (bool) ($row['section_home'] ?? false),
            'is_home' => $isHome,
            'is_dynamic' => (bool) ($row['is_dynamic'] ?? false),
            'dynamic_channel' => $row['dynamic_channel'] ?? null,
            'dynamic_routes' => is_array($row['dynamic_routes'] ?? null) ? $row['dynamic_routes'] : null,
            'dynamic_priority' => (int) ($row['dynamic_priority'] ?? 0),
            'translation_group_id' => $this->translationGroup($row, $existing),
            'published' => (bool) ($row['published'] ?? false),
            'published_at' => $this->publishedAt($row),
            'visibility' => (string) ($row['visibility'] ?? 'public'),
            'password_protected' => (bool) ($row['password_protected'] ?? false),
        ];
    }

    private function unitKey(SitePage $page): string
    {
        return $page->slug . '@' . $page->locale;
    }

    private function chromeLayoutSlug(?string $id): ?string
    {
        if ($id === null || $id === '') {
            return null;
        }

        return ChromeLayout::query()->whereKey($id)->value('slug');
    }

    private function resolveChromeLayout(mixed $slug, ImportReport $report, array $row): ?string
    {
        if (! is_string($slug) || trim($slug) === '') {
            return null;
        }

        $id = ChromeLayout::query()->where('slug', $slug)->value('id');

        if ($id === null) {
            $report->warning("Pagina [{$row['slug']}]: layout \"{$slug}\" assente sulla destinazione, riferimento rimosso.");

            return null;
        }

        return (string) $id;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function translationGroup(array $row, ?SitePage $existing): ?string
    {
        $incoming = $row['translation_group_id'] ?? null;

        if (is_string($incoming) && $incoming !== '') {
            return $incoming;
        }

        $current = $existing?->translation_group_id;

        return is_string($current) && $current !== '' ? $current : (string) Str::uuid();
    }

    private function publishedAt(array $row): mixed
    {
        $value = $row['published_at'] ?? null;

        if (! is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }

    private function uniqueSlug(string $slug, string $locale): string
    {
        $candidate = $slug . '-copia';
        $suffix = 2;

        while (SitePage::query()->where('slug', $candidate)->where('locale', $locale)->exists()) {
            $candidate = $slug . '-copia-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }
}
