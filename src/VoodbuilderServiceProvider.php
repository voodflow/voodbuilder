<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Livewire\Livewire;
use RalphJSmit\Laravel\SEO\Facades\SEOManager;
use RalphJSmit\Laravel\SEO\TagManager;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Voodflow\Voodbuilder\Console\BuildSectionsCommand;
use Voodflow\Voodbuilder\Console\CompileThemeAssetsCommand;
use Voodflow\Voodbuilder\Console\InstallCommand;
use Voodflow\Voodbuilder\Console\InstallFontCommand;
use Voodflow\Voodbuilder\Console\MakeSubThemeCommand;
use Voodflow\Voodbuilder\Console\SeedDemoLandingCommand;
use Voodflow\Voodbuilder\Console\SeedMarketingSiteCommand;
use Voodflow\Voodbuilder\Console\SiteExportCommand;
use Voodflow\Voodbuilder\Console\SiteImportCommand;
use Voodflow\Voodbuilder\Console\SiteUnitsCommand;
use Voodflow\Voodbuilder\Console\SubThemeCommand;
use Voodflow\Voodbuilder\Console\SyncNpmDepsCommand;
use Voodflow\Voodbuilder\Console\SyncThemeStylesheetImportsCommand;
use Voodflow\Voodbuilder\Console\ThemePresetCommand;
use Voodflow\Voodbuilder\Filament\RichContent\CustomBlocks\FeaturesGridBlock;
use Voodflow\Voodbuilder\Filament\RichContent\CustomBlocks\HeroBlock;
use Voodflow\Voodbuilder\Filament\RichContent\CustomBlocks\PackagePromosBlock;
use Voodflow\Voodbuilder\Filament\RichContent\CustomBlocks\PartnerBannerBlock;
use Voodflow\Voodbuilder\Filament\RichContent\CustomBlocks\ProductPromoBlock;
use Voodflow\Voodbuilder\Http\Controllers\Admin\LicenseStatusController;
use Voodflow\Voodbuilder\Http\Controllers\EditorBindingsController;
use Voodflow\Voodbuilder\Http\Controllers\EditorBindingsPreviewController;
use Voodflow\Voodbuilder\Http\Controllers\EditorBlockRenderController;
use Voodflow\Voodbuilder\Http\Controllers\EditorBlocksController;
use Voodflow\Voodbuilder\Http\Controllers\EditorCodeHighlightController;
use Voodflow\Voodbuilder\Http\Controllers\EditorCompileCssController;
use Voodflow\Voodbuilder\Http\Controllers\EditorLinkTargetsController;
use Voodflow\Voodbuilder\Http\Controllers\EditorMediaPreviewController;
use Voodflow\Voodbuilder\Http\Controllers\SiteVisitPublicController;
use Voodflow\Voodbuilder\Http\Middleware\ApplyVoodbuilderSiteConfig;
use Voodflow\Voodbuilder\Http\Middleware\EnsurePageBuilderAccess;
use Voodflow\Voodbuilder\Licensing\EntitlementManager;
use Voodflow\Voodbuilder\Licensing\EntitlementProviderFactory;
use Voodflow\Voodbuilder\Livewire\AccountSettings;
use Voodflow\Voodbuilder\Livewire\SiteNotificationBell;
use Voodflow\Voodbuilder\Models\ChromeLayout;
use Voodflow\Voodbuilder\Models\CustomFont;
use Voodflow\Voodbuilder\Models\ModelIntegration;
use Voodflow\Voodbuilder\Models\NavigationMenu;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\Models\VoodbuilderSettings;
use Voodflow\Voodbuilder\Modules\Conditions\ConditionsModule;
use Voodflow\Voodbuilder\Modules\History\HistoryModule;
use Voodflow\Voodbuilder\Modules\Layouts\LayoutsModule;
use Voodflow\Voodbuilder\Modules\Menus\MenusModule;
use Voodflow\Voodbuilder\Modules\ModuleRegistry;
use Voodflow\Voodbuilder\Modules\Pages\PagesModule;
use Voodflow\Voodbuilder\Modules\Templates\TemplatesModule;
use Voodflow\Voodbuilder\Modules\Themes\ThemesModule;
use Voodflow\Voodbuilder\Policies\ChromeLayoutPolicy;
use Voodflow\Voodbuilder\Policies\CustomFontPolicy;
use Voodflow\Voodbuilder\Policies\ModelIntegrationPolicy;
use Voodflow\Voodbuilder\Policies\NavigationMenuPolicy;
use Voodflow\Voodbuilder\Policies\SitePagePolicy;
use Voodflow\Voodbuilder\Portable\VoodbuilderPortableModule;
use Voodflow\Voodbuilder\SitePack\SitePack;
use Voodflow\Voodbuilder\SitePack\SitePackImporter;
use Voodflow\Voodbuilder\SitePack\SitePackRegistry;
use Voodflow\Voodbuilder\Support\BrandMarkAssets;
use Voodflow\Voodbuilder\Support\ChannelStylesheetRegistry;
use Voodflow\Voodbuilder\Support\ContentChannelRegistry;
use Voodflow\Voodbuilder\Support\DynamicPages\DynamicPageRegistry;
use Voodflow\Voodbuilder\Support\DynamicPages\DynamicPageRelatedBindingSourceRegistry;
use Voodflow\Voodbuilder\Support\Editor\AuthBlocks;
use Voodflow\Voodbuilder\Support\Editor\Bindings\BindingImageResolverRegistry;
use Voodflow\Voodbuilder\Support\Editor\Bindings\BindingRegistry;
use Voodflow\Voodbuilder\Support\Editor\Bindings\BuiltinBindingSources;
use Voodflow\Voodbuilder\Support\Editor\Bindings\ModelIntegrationBindingRegistrar;
use Voodflow\Voodbuilder\Support\Editor\Bindings\ModelIntegrationRegistry;
use Voodflow\Voodbuilder\Support\Editor\EditorBlockConfigRegistry;
use Voodflow\Voodbuilder\Support\Editor\EditorBlockRegistry;
use Voodflow\Voodbuilder\Support\Editor\EditorDynamicBlockRegistry;
use Voodflow\Voodbuilder\Support\Editor\EditorServerBlockRegistry;
use Voodflow\Voodbuilder\Support\Editor\MediaEndpointRegistry;
use Voodflow\Voodbuilder\Support\Editor\MediaRuntimeRegistry;
use Voodflow\Voodbuilder\Support\Editor\SiteFooterBlocks;
use Voodflow\Voodbuilder\Support\Editor\SiteNavBlocks;
use Voodflow\Voodbuilder\Support\Editor\VoodbuilderEditorBlockConfigs;
use Voodflow\Voodbuilder\Support\Editor\VoodbuilderLanding01Sections;
use Voodflow\Voodbuilder\Support\Editor\VoodbuilderLandingEditorBlocks;
use Voodflow\Voodbuilder\Support\Editor\VoodbuilderMediaSections;
use Voodflow\Voodbuilder\Support\Editor\VoodbuilderSectionEditorBlocks;
use Voodflow\Voodbuilder\Support\FilamentAdminAssets;
use Voodflow\Voodbuilder\Support\Fonts\FontCatalog;
use Voodflow\Voodbuilder\Support\IntegrationRegistrar;
use Voodflow\Voodbuilder\Support\LanguageSwitcherRegistry;
use Voodflow\Voodbuilder\Support\MenuItemTypeRegistry;
use Voodflow\Voodbuilder\Support\ModelRegistry;
use Voodflow\Voodbuilder\Support\NavigationRouteParameterTranslator;
use Voodflow\Voodbuilder\Support\ReadingPreviewRegistry;
use Voodflow\Voodbuilder\Support\ReservedPathRegistry;
use Voodflow\Voodbuilder\Support\ReverseRelationRegistry;
use Voodflow\Voodbuilder\Support\RichContentBlockRegistry;
use Voodflow\Voodbuilder\Support\SitePageRoutes;
use Voodflow\Voodbuilder\Support\SiteVisit\SiteVisitWorkflowRunner;
use Voodflow\Voodbuilder\Support\SubThemeRegistry;
use Voodflow\Voodbuilder\Support\VoodbuilderLandingBlocks;
use Voodflow\Voodbuilder\Support\VoodbuilderSeo;
use Voodflow\Vportable\Contracts\PortableModule;
use Voodflow\Vportable\Vportable;

/**
 * Package service provider: registers modules, editor routes, Filament plugin hooks, and view/config merges.
 *
 * Companion packages should register via {@see Voodbuilder} / {@see VoodBuilderModule}, not by editing this class.
 */
class VoodbuilderServiceProvider extends PackageServiceProvider
{
    public static string $name = 'voodbuilder';

    public static string $viewNamespace = 'voodbuilder';

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasConfigFile()
            ->hasViews(static::$viewNamespace)
            ->hasTranslations()
            ->discoversMigrations()
            ->runsMigrations()
            ->hasRoutes('web')
            ->hasCommand(InstallCommand::class)
            ->hasCommand(InstallFontCommand::class)
            ->hasCommand(MakeSubThemeCommand::class)
            ->hasCommand(BuildSectionsCommand::class)
            ->hasCommand(SeedDemoLandingCommand::class)
            ->hasCommand(SeedMarketingSiteCommand::class)
            ->hasCommand(ThemePresetCommand::class)
            ->hasCommand(SubThemeCommand::class)
            ->hasCommand(SyncThemeStylesheetImportsCommand::class)
            ->hasCommand(SyncNpmDepsCommand::class)
            ->hasCommand(CompileThemeAssetsCommand::class)
            ->hasCommand(SiteExportCommand::class)
            ->hasCommand(SiteImportCommand::class)
            ->hasCommand(SiteUnitsCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(RichContentBlockRegistry::class);
        $this->app->singleton(EditorBlockRegistry::class);
        $this->app->singleton(EditorDynamicBlockRegistry::class);
        $this->app->singleton(EditorServerBlockRegistry::class);
        $this->app->singleton(BindingRegistry::class);
        $this->app->singleton(BindingImageResolverRegistry::class);
        $this->app->singleton(ModelRegistry::class);
        $this->app->singleton(ReverseRelationRegistry::class);
        $this->app->singleton(ModelIntegrationRegistry::class);
        // ApiDataSource* singletons live in voodflow/voodbuilder-dynamic-api.
        // RepeatListRegistry / ModelIntegrationListResolver are bound by
        // voodbuilder-dynamic-data when that package is installed.
        $this->app->singleton(ModelIntegrationBindingRegistrar::class);
        $this->app->singleton(SubThemeRegistry::class);
        $this->app->singleton(ContentChannelRegistry::class);
        $this->app->singleton(DynamicPageRegistry::class);
        $this->app->singleton(DynamicPageRelatedBindingSourceRegistry::class);
        $this->app->singleton(ChannelStylesheetRegistry::class);
        $this->app->singleton(MediaEndpointRegistry::class);
        $this->app->singleton(MediaRuntimeRegistry::class);
        $this->app->singleton(LanguageSwitcherRegistry::class);
        $this->app->singleton(NavigationRouteParameterTranslator::class);
        $this->app->singleton(EditorBlockConfigRegistry::class);
        $this->app->singleton(MenuItemTypeRegistry::class);
        $this->app->singleton(ModuleRegistry::class);
        $this->app->singleton(SitePackRegistry::class);
        $this->app->singleton(SitePack::class);
        $this->app->singleton(SitePackImporter::class);
        $this->app->singleton(FontCatalog::class);
        $this->app->singleton(ReservedPathRegistry::class);
        $this->app->singleton(ReadingPreviewRegistry::class);
        $this->app->singleton(EntitlementManager::class, function (): EntitlementManager {
            return new EntitlementManager(EntitlementProviderFactory::make());
        });

        // Controllers call seo()->for($page); layouts render {!! seo() !!}. Without a
        // singleton the second resolve is a fresh TagManager and drops page SEO (title).
        $this->app->singleton(TagManager::class);
    }

    public function packageBooted(): void
    {
        // Same visitor cookie used by popups + site-visit beacons (must be JS-readable).
        EncryptCookies::except([SiteVisitWorkflowRunner::VISITOR_COOKIE]);

        Relation::morphMap([
            'site_page' => SitePage::class,
        ]);

        Gate::policy(SitePage::class, SitePagePolicy::class);
        Gate::policy(NavigationMenu::class, NavigationMenuPolicy::class);
        Gate::policy(ChromeLayout::class, ChromeLayoutPolicy::class);
        Gate::policy(CustomFont::class, CustomFontPolicy::class);
        Gate::policy(ModelIntegration::class, ModelIntegrationPolicy::class);

        $this->ensureMediaRuntime();

        // After all packages boot (and reserve path prefixes), register catch-alls last.
        $this->app->booted(static function (): void {
            SitePageRoutes::register();
        });

        $this->registerMediaPluginVault();
        $this->app->make(SubThemeRegistry::class)->bootFromConfig();
        $this->app->make(ContentChannelRegistry::class)->bootFromConfig();
        IntegrationRegistrar::boot();

        // Upstream drag handle span is empty; our node-row adds a visible grip icon.
        View::prependNamespace('filament-nestable-tree', [
            __DIR__ . '/../resources/views/vendor/filament-nestable-tree',
        ]);

        Blade::componentNamespace('Voodflow\\Voodbuilder\\Components', 'voodbuilder');

        Livewire::component('voodbuilder.site-notification-bell', SiteNotificationBell::class);
        Livewire::component('voodbuilder.account-settings', AccountSettings::class);

        BrandMarkAssets::ensurePublished();
        FilamentAdminAssets::register();
        $this->configureViteAssetPreloads();

        if (config('voodbuilder.editor.enabled', true)) {
            VoodbuilderEditorBlockConfigs::register();
            $this->registerEditorRoutes();
            $this->registerEditorBlocks();
            $this->registerEditorBindings();
        }

        $this->registerAdminRoutes();
        $this->registerSiteVisitRoutes();
        $this->registerInternalModules();
        $this->app->make(ModuleRegistry::class)->boot();
        $this->registerPortableModule();

        if (class_exists(VoodbuilderVoodflowServiceProvider::class)) {
            $this->app->register(VoodbuilderVoodflowServiceProvider::class);
        }

        SEOManager::SEODataTransformer(static function ($seoData) {
            return VoodbuilderSeo::applyDefaults($seoData);
        });

        SEOManager::tagTransformer(static function ($tags) {
            return VoodbuilderSeo::transformTags($tags);
        });

        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->pushMiddlewareToGroup('web', ApplyVoodbuilderSiteConfig::class);

        $registry = $this->app->make(RichContentBlockRegistry::class);

        $registry
            ->register('Layout', HeroBlock::class)
            ->register('Layout', FeaturesGridBlock::class)
            ->register('Layout', PartnerBannerBlock::class)
            ->register('Layout', ProductPromoBlock::class)
            ->register('Layout', PackagePromosBlock::class);

        foreach (VoodbuilderLandingBlocks::blockClasses() as $blockClass) {
            $registry->register('Landing', $blockClass);
        }

        foreach (config('voodbuilder.rich_content_blocks', []) as $definition) {
            $group = $definition['group'] ?? null;
            $blockClass = $definition['class'] ?? null;

            if (! is_string($group) || ! is_string($blockClass) || ! class_exists($blockClass)) {
                continue;
            }

            $registry->register($group, $blockClass);
        }
    }

    protected function registerEditorRoutes(): void
    {
        $this->configureEditorRateLimiters();

        Route::middleware(['web', 'auth', EnsurePageBuilderAccess::class, 'throttle:voodbuilder-editor'])
            ->prefix('voodbuilder/editor')
            ->name('voodbuilder.editor.')
            ->group(function (): void {
                Route::get('blocks', EditorBlocksController::class)->name('blocks');
                Route::get('bindings', EditorBindingsController::class)->name('bindings');
                Route::get('bindings/preview/{sitePage}', EditorBindingsPreviewController::class)->name('bindings.preview');
                Route::get('link-targets', EditorLinkTargetsController::class)->name('link-targets');
                // Media list/upload: Core owns them unless the Media companion plugin is active.
                // Deferred so Filament plugin activation can claim the routes first.
                Route::get('media/{media}', EditorMediaPreviewController::class)
                    ->whereNumber('media')
                    ->name('media.preview');
                Route::get('blocks/render', EditorBlockRenderController::class)->name('blocks.render');
                Route::post('code/highlight', EditorCodeHighlightController::class)->name('code.highlight');
            });

        // Separate quota from catalog/bindings — page JIT can burst without starving the library.
        Route::middleware(['web', 'auth', EnsurePageBuilderAccess::class, 'throttle:voodbuilder-compile-css'])
            ->prefix('voodbuilder/editor')
            ->name('voodbuilder.editor.')
            ->group(function (): void {
                Route::post('compile-css', EditorCompileCssController::class)->name('compile-css');
            });

        // Media list/upload/replace/galleries belong to whichever media package the
        // host installs; see ensureMediaRuntime().
    }

    /**
     * Expose the site pack as a Vportable module when the plugin is installed.
     *
     * Resolved lazily by class name: VoodBuilder has no compile-time dependency
     * on voodflow/vportable.
     */
    protected function registerPortableModule(): void
    {
        if (! class_exists(Vportable::class)
            || ! interface_exists(PortableModule::class)) {
            return;
        }

        try {
            $registry = Vportable::registry();

            if ($registry->has('voodbuilder')) {
                return;
            }

            Vportable::register(
                new VoodbuilderPortableModule(
                    $this->app->make(SitePackRegistry::class),
                ),
            );
        } catch (\Throwable) {
            // Vportable not booted yet, disabled, or a previous boot registered
            // the module: a site pack must never break the application boot.
        }
    }

    /**
     * Media packages may publish a “plugin vault” root so admins can browse uploads
     * per package. Resolved lazily by class name: VoodBuilder has no compile-time
     * dependency on any media package.
     */
    protected function registerMediaPluginVault(): void
    {
        $vault = 'Voodflow\\Vmedia\\Support\\Integration\\RegistersPluginVault';

        if (! class_exists($vault) || ! method_exists($vault, 'register')) {
            return;
        }

        $vault::register(
            'voodbuilder',
            'voodbuilder',
            // The vault root is the site's own library: name it after the brand the
            // admin configured, never a raw translation key.
            static fn (): string => VoodbuilderSettings::brandName(),
        );

        if (method_exists($vault, 'ensureOnBoot')) {
            $vault::ensureOnBoot($this->app, 'voodbuilder');
        }
    }

    /**
     * Bring the media runtime up whether or not the host registered its panel plugin.
     *
     * The editor cannot open without an upload endpoint: EditorGate resolves the URL at
     * boot and previously 500'd `?edit=1` when the route was missing, so the page never
     * mounted and saves could not persist. Registering the media Filament plugin on a
     * panel is what normally activates those routes, but that is a panel concern and the
     * editor is not — a host can reasonably keep media resources out of the sidebar and
     * still expect the canvas to accept an image.
     *
     * Which runtime to activate, and which route proves it is up, come from
     * `config('voodbuilder.integrations.*')`; a media package can register its own hook
     * with {@see Voodbuilder::mediaRuntime()}.
     */
    protected function ensureMediaRuntime(): void
    {
        // Deferred: media packages register their HTTP routes outside Filament's route
        // group, and calling them mid-boot nests route names under `filament.`.
        $this->app->booted(function (): void {
            if (Route::has($this->mediaUploadRoute())) {
                return;
            }

            $this->app->make(MediaRuntimeRegistry::class)->boot();
        });
    }

    /**
     * Route that proves the Asset Manager can accept an upload.
     */
    protected function mediaUploadRoute(): string
    {
        $route = config('voodbuilder.integrations.media_upload_route', 'vmedia.media.upload');

        return is_string($route) && $route !== '' ? $route : 'vmedia.media.upload';
    }

    protected function configureEditorRateLimiters(): void
    {
        RateLimiter::for(
            'voodbuilder-editor',
            static function (Request $request): Limit {
                return Limit::perMinute(120)
                    ->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
            },
        );

        RateLimiter::for(
            'voodbuilder-compile-css',
            static function (Request $request): Limit {
                return Limit::perMinute(180)
                    ->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
            },
        );
    }

    protected function registerSiteVisitRoutes(): void
    {
        RateLimiter::for(
            'voodbuilder-site-visits',
            static function (Request $request): Limit {
                return Limit::perMinute(60)->by((string) $request->ip());
            },
        );

        Route::middleware(['web', 'throttle:voodbuilder-site-visits'])
            ->prefix('voodbuilder')
            ->name('voodbuilder.')
            ->group(function (): void {
                Route::post('visits', [SiteVisitPublicController::class, 'store'])
                    ->name('visits.store')
                    ->withoutMiddleware([ValidateCsrfToken::class]);
            });
    }

    protected function registerAdminRoutes(): void
    {
        // Stable JSON contract for a future Filament licenses dashboard plugin.
        Route::middleware(['web', 'auth', EnsurePageBuilderAccess::class, 'throttle:60,1'])
            ->prefix('voodbuilder/admin/license')
            ->name('voodbuilder.admin.license.')
            ->group(function (): void {
                Route::get('status', [LicenseStatusController::class, 'status'])->name('status');
                Route::post('refresh', [LicenseStatusController::class, 'refresh'])->name('refresh');
            });
    }

    protected function registerEditorBlocks(): void
    {
        $this->app->booted(function (): void {
            $registry = $this->app->make(EditorBlockRegistry::class);
            $serverRegistry = $this->app->make(EditorServerBlockRegistry::class);

            if (config('voodbuilder.editor.site_blocks.header_footer', true)) {
                foreach (SiteNavBlocks::blockClasses() as $navBlockClass) {
                    $serverRegistry->register('Site', $navBlockClass);
                }

                foreach (SiteFooterBlocks::blockClasses() as $footerBlockClass) {
                    $serverRegistry->register('Site', $footerBlockClass);
                }
            }

            if (config('voodbuilder.auth.enabled', true)) {
                $authCategory = (string) __('voodbuilder::pro.editor.blocks.auth_category');

                foreach (AuthBlocks::blockClasses() as $authBlockClass) {
                    $serverRegistry->register($authCategory, $authBlockClass);
                }
            }

            // Server blocks are their own palette section: syncing them here, outside the
            // site-chrome toggle, is what keeps companion blocks (and the auth blocks, which
            // are not chrome at all) available when an installation hides nav and footer.
            // Check console first: Schema::hasTable() connects to DB and fails on host builds (DB_HOST=mysql).
            if (! $this->app->runningInConsole() && $this->schemaHasTable('voodbuilder_settings')) {
                // Nested booted callbacks can run before sibling package route
                // name lookups are refreshed (visible under php-fpm).
                $this->app->make('router')->getRoutes()->refreshNameLookups();
                $serverRegistry->registerEditorBlocks($registry);
            }

            if (config('voodbuilder.editor.include_landing_blocks', false)) {
                VoodbuilderLandingEditorBlocks::register();
            }

            VoodbuilderLanding01Sections::registerBlocks();
            VoodbuilderMediaSections::registerBlocks();

            if (config('voodbuilder.editor.sections.enabled', true) && ! $this->app->runningInConsole()) {
                VoodbuilderSectionEditorBlocks::register($registry);
            }
        });
    }

    protected function registerEditorBindings(): void
    {
        $this->app->booted(function (): void {
            BuiltinBindingSources::register($this->app->make(BindingRegistry::class));
            // Model-integration sources are owned by DynamicDataModule.
        });
    }

    /**
     * Safe Schema::hasTable that returns false when the database is unreachable
     * (e.g. host npm build with DB_HOST=mysql resolving only inside Docker).
     */
    protected function schemaHasTable(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }

    protected function registerInternalModules(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);

        $registry->register(
            new HistoryModule,
            enabled: (bool) config('voodbuilder.modules.history.enabled', true),
        );

        $registry->register(
            new ConditionsModule,
            enabled: (bool) config('voodbuilder.modules.conditions.enabled', true),
        );

        $registry->register(
            new TemplatesModule,
            enabled: (bool) config('voodbuilder.modules.templates.enabled', true),
        );

        $registry->register(
            new ThemesModule,
            enabled: (bool) config('voodbuilder.modules.themes.enabled', true),
        );

        $registry->register(
            new MenusModule,
            enabled: (bool) config('voodbuilder.modules.menus.enabled', true),
        );

        $registry->register(
            new LayoutsModule,
            enabled: (bool) config('voodbuilder.modules.layouts.enabled', true),
        );

        $registry->register(
            new PagesModule,
            enabled: (bool) config('voodbuilder.modules.pages.enabled', true)
                && (bool) config('voodbuilder.pages.enabled', true),
        );

        // Dynamic Data lives in voodflow/voodbuilder-dynamic-data (Filament plugin).

        // Components live in voodflow/voodbuilder-components (Filament plugin) and
        // register via Voodbuilder::registerModule() during Application::booting.

        // Popups live in voodflow/vpopups (Filament plugin) and
        // register via Voodbuilder::registerModule() during Application::booting.
    }

    /**
     * Chromium double-fetches CSS when Laravel emits both rel=preload as=style and
     * rel=stylesheet for the same file (~700KB theme.css ×2 on every public page).
     * Shared Vite chunks (_site-chrome-*) are already pulled by the entry module graph,
     * so modulepreload of those imports is redundant noise in Network.
     */
    protected function configureViteAssetPreloads(): void
    {
        if (! class_exists(Vite::class)) {
            return;
        }

        Vite::usePreloadTagAttributes(static function (?string $src, string $url, ?array $chunk, ?array $manifest) {
            $path = parse_url($url, PHP_URL_PATH);
            $path = is_string($path) ? strtolower($path) : strtolower($url);

            if (str_ends_with($path, '.css')) {
                return false;
            }

            if (is_string($src) && str_starts_with($src, '_')) {
                return false;
            }

            $file = is_array($chunk) ? (string) ($chunk['file'] ?? '') : '';

            if ($file !== '' && str_starts_with(basename($file), '_')) {
                return false;
            }

            return [];
        });
    }
}
