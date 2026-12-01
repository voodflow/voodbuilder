<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Voodflow\Voodbuilder\Http\Controllers\AccountController;
use Voodflow\Voodbuilder\Http\Controllers\AuthController;
use Voodflow\Voodbuilder\Http\Controllers\HomeController;
use Voodflow\Voodbuilder\Http\Controllers\SearchController;
use Voodflow\Voodbuilder\Http\Controllers\SearchSuggestController;
use Voodflow\Voodbuilder\Http\Middleware\AllowPageBuilderOnAuthScreens;
use Voodflow\Voodbuilder\Support\SiteLocales;

$localeMiddleware = [];

if (config('vtuts.features.localization', false)) {
    $localeMiddleware[] = 'vtuts.locale';
}

$usesLocaleUrlPrefix = SiteLocales::usesUrlPrefix();
$nonDefaultLocales = $usesLocaleUrlPrefix ? SiteLocales::nonDefaultCodes() : [];

Route::middleware(array_merge(['web'], $localeMiddleware))->group(function () use ($nonDefaultLocales): void {
    if (config('voodbuilder.home.route_enabled', true)) {
        Route::get('/', HomeController::class)->name('home');

        if ($nonDefaultLocales !== []) {
            Route::prefix('{locale}')
                ->where(['locale' => implode('|', $nonDefaultLocales)])
                ->group(function (): void {
                    Route::get('/', HomeController::class)->name('home.localized');
                });
        }
    }

    if (config('voodbuilder.search.enabled', true)) {
        $searchRoute = trim((string) config('voodbuilder.search.route', 'search'), '/');

        Route::get('/' . $searchRoute, SearchController::class)
            ->name('voodbuilder.search');

        Route::get('/' . $searchRoute . '/suggest', SearchSuggestController::class)
            ->middleware('throttle:60,1')
            ->name('voodbuilder.search.suggest');
    }

    if (config('voodbuilder.auth.enabled', true)) {
        // A signed-in page builder must be able to open the screen it authors, and the
        // editor only loads it in place (`?edit`): `guest` alone would bounce them home.
        Route::middleware(AllowPageBuilderOnAuthScreens::class)->group(function (): void {
            Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
            Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
        });

        Route::middleware('guest')->group(function (): void {
            Route::post('/login', [AuthController::class, 'login']);
            Route::post('/register', [AuthController::class, 'register']);
        });

        Route::post('/logout', [AuthController::class, 'logout'])
            ->middleware('auth')
            ->name('logout');
    }

    if (config('voodbuilder.account.enabled', true)) {
        Route::middleware('auth')
            ->get('/' . trim((string) config('voodbuilder.account.route', 'account'), '/'), AccountController::class)
            ->name('voodbuilder.account');
    }
});

// Site-page catch-alls are registered in VoodbuilderServiceProvider after boot so
// companions can Voodbuilder::reservePathPrefix() first.
