<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Support;

use Illuminate\Support\Facades\Route;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\Support\DynamicPages\DynamicPageRegistry;

/**
 * Voodbuilder Urls.
 */
final class VoodbuilderUrls
{
    public static function home(?string $locale = null): string
    {
        $locale ??= SitePageResolver::preferredLocale();

        if (
            SiteLocales::usesUrlPrefix()
            && $locale !== SiteLocales::default()
            && Route::has('home.localized')
        ) {
            return route('home.localized', ['locale' => $locale]);
        }

        $url = Route::has('home') ? route('home') : url('/');

        if (SitePageResolver::localeRoutingEnabled()) {
            return SiteLanguageSwitcher::appendLocaleQuery($url, $locale);
        }

        if ($locale === SiteLocales::default()) {
            return $url;
        }

        // The home route is shared by every locale: without the query the request
        // resolves the default language's home (and its editor), not this one. The
        // middleware reads `?locale=` even when the site has no locale routing at all.
        return SiteLanguageSwitcher::appendLocaleQuery($url, $locale);
    }

    public static function page(SitePage $page): string
    {
        if ($page->is_home) {
            return self::home($page->locale);
        }

        $authRoute = self::authScreenRoute($page->slug);

        if ($authRoute !== null) {
            // `/login` is a single fixed route for every language, so the query is
            // the only thing that tells the page (and its editor) which language was
            // asked for: without it, the record for `en` opens the `it` page.
            $url = route($authRoute);

            return SitePageResolver::localizationEnabled()
                ? SiteLanguageSwitcher::appendLocaleQuery($url, (string) $page->locale)
                : $url;
        }

        if ($page->is_dynamic && filled($page->dynamic_channel)) {
            $preview = app(DynamicPageRegistry::class)
                ->get((string) $page->dynamic_channel)
                ?->previewUrl($page);

            if (filled($preview)) {
                return $preview;
            }
        }

        if (SitePageMenuPath::enabled()) {
            return SitePageMenuPath::url($page);
        }

        if (! Route::has('voodbuilder.pages.show')) {
            return url('/pages/' . $page->slug);
        }

        return route('voodbuilder.pages.show', ['slug' => $page->slug]);
    }

    public static function login(): string
    {
        return Route::has('login') ? route('login') : url('/login');
    }

    public static function register(): string
    {
        return Route::has('register') ? route('register') : url('/register');
    }

    public static function logout(): string
    {
        return Route::has('logout') ? route('logout') : url('/logout');
    }

    public static function account(): string
    {
        if (Route::has('voodbuilder.account')) {
            return route('voodbuilder.account');
        }

        $path = trim((string) config('voodbuilder.account.route', 'account'), '/');

        return url('/' . ($path !== '' ? $path : 'account'));
    }

    public static function search(array $query = []): string
    {
        if (! Route::has('voodbuilder.search')) {
            return url('/search');
        }

        return route('voodbuilder.search', $query);
    }

    public static function searchSuggest(array $query = []): string
    {
        if (! Route::has('voodbuilder.search.suggest')) {
            return url('/search/suggest');
        }

        return route('voodbuilder.search.suggest', $query);
    }

    /**
     * Route serving a page whose slug is configured as an auth screen.
     *
     * Those pages are not served by the page route: `login` and `register` are
     * reserved, and `AuthController` renders the page the config points at. Their
     * URL therefore cannot carry a path segment of its own, and in a multilingual
     * site every language shares it.
     */
    private static function authScreenRoute(string $slug): ?string
    {
        if ($slug === '') {
            return null;
        }

        foreach (['login', 'register'] as $route) {
            if ((string) config('voodbuilder.auth.pages.' . $route) === $slug && Route::has($route)) {
                return $route;
            }
        }

        return null;
    }
}
