<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Support;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Schema;
use Voodflow\Voodbuilder\Models\SitePage;

/**
 * Site Page Resolver.
 */
final class SitePageResolver
{
    private static ?bool $hasLocalizationColumns = null;

    public static function clearSchemaCache(): void
    {
        self::$hasLocalizationColumns = null;
    }

    public static function hasLocalizationColumns(): bool
    {
        if (self::$hasLocalizationColumns !== null) {
            return self::$hasLocalizationColumns;
        }

        if (! Schema::hasTable('site_pages')) {
            return self::$hasLocalizationColumns = false;
        }

        return self::$hasLocalizationColumns = Schema::hasColumn('site_pages', 'locale')
            && Schema::hasColumn('site_pages', 'translation_group_id');
    }

    public static function publishedFromSlug(string $slug): SitePage
    {
        $page = self::publishedFromSlugOrNull($slug);

        if ($page === null) {
            throw (new ModelNotFoundException)->setModel(SitePage::class, [$slug]);
        }

        return $page;
    }

    /**
     * Same lookup as {@see publishedFromSlug()}, without the exception: callers that
     * have their own fallback (an auth screen rendering the packaged view) must be
     * able to ask "is there a page for this slug?" and carry on.
     */
    public static function publishedFromSlugOrNull(string $slug): ?SitePage
    {
        if (! self::hasLocalizationColumns()) {
            return SitePage::query()
                ->where('slug', $slug)
                ->published()
                ->first();
        }

        $locale = self::preferredLocale();

        $exact = SitePage::query()
            ->where('slug', $slug)
            ->where('locale', $locale)
            ->published()
            ->first();

        if ($exact !== null) {
            return $exact;
        }

        $candidates = SitePage::query()
            ->where('slug', $slug)
            ->published()
            ->orderBy('id')
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        if ($candidates->count() === 1) {
            return $candidates->first();
        }

        $primary = SiteLocales::default();

        return $candidates->firstWhere('locale', $locale)
            ?? $candidates->firstWhere('locale', $primary)
            ?? $candidates->first();
    }

    public static function publishedForMenu(string $slug): ?SitePage
    {
        if (! self::hasLocalizationColumns()) {
            return SitePage::query()
                ->published()
                ->where('slug', $slug)
                ->first();
        }

        $locale = self::preferredLocale();

        $exact = SitePage::query()
            ->published()
            ->where('slug', $slug)
            ->where('locale', $locale)
            ->first();

        if ($exact !== null) {
            return $exact;
        }

        $source = SitePage::query()
            ->published()
            ->where('slug', $slug)
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [
                SiteLocales::default(),
            ])
            ->first();

        if ($source === null) {
            return null;
        }

        if ($source->locale === $locale) {
            return $source;
        }

        return $source->translationFor($locale) ?? $source;
    }

    /**
     * Content translations (page/menu rows linked by `translation_group_id`) are a
     * VoodBuilder feature: they only need the locale columns and more than one locale
     * in `config('app.locales')`. `voodflow/vtuts` is a separate tutorials package and
     * only owns locale *routing* (URL prefix, request locale), so requiring its config
     * flag here removed the "translate page/menu" actions from sites that manage
     * languages without it.
     */
    public static function localizationEnabled(): bool
    {
        return self::hasLocalizationColumns() && count(SiteLocales::codes()) > 1;
    }

    /**
     * Whether URLs are localised per language (prefix or `?locale=`), i.e. the site
     * serves every locale on the same routes. Configured by a locale-routing provider
     * (`vtuts.features.localization` / `SiteLocales::usesUrlPrefix()`); without one a
     * site renders one locale at a time and `?locale=` only sets the visitor choice.
     */
    public static function localeRoutingEnabled(): bool
    {
        return self::localizationEnabled()
            && ((bool) config('vtuts.features.localization', false)
                || SiteLocales::usesUrlPrefix());
    }

    public static function preferredLocale(): string
    {
        $locale = app()->getLocale();

        return SiteLocales::isValid($locale) ? $locale : SiteLocales::default();
    }
}
