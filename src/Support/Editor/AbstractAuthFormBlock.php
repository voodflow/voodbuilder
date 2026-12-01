<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Support\Editor;

use Illuminate\Support\Facades\Route;
use Voodflow\Voodbuilder\Contracts\EditorConfigurableBlock;
use Voodflow\Voodbuilder\Support\SafeLocalRedirect;
use Voodflow\Voodbuilder\Support\VoodbuilderUrls;

/**
 * Shared shell for the authentication blocks that submit a form.
 *
 * These are server blocks, and that is the whole point: the markup is rebuilt on
 * every public request, which is what makes `@csrf`, `@error` and `old()` work on
 * a page whose HTML the builder stores. The stored copy is the *preview* — no
 * action, no token, disabled controls — so a canvas refresh can never leak a
 * token or submit anything by accident.
 *
 * The post-login destination is a block setting (`redirect`, a local path). When
 * it is empty the block sends the visitor back to the page that hosts it, so a
 * login dropped in the middle of a site does not lose the visitor's place.
 */
abstract class AbstractAuthFormBlock implements EditorConfigurableBlock
{
    /**
     * Blade view rendering this block, in the `voodbuilder` namespace.
     */
    abstract protected static function view(): string;

    /**
     * Name of the route the form posts to.
     */
    abstract protected static function submitRoute(): string;

    /**
     * Heading used when the author leaves `title` empty. Resolved per request,
     * so an empty title follows the current language instead of freezing the
     * editor's language into the saved page.
     */
    abstract protected static function defaultTitle(): string;

    /**
     * Sub-paragraph used when the author leaves `intro` empty.
     */
    abstract protected static function defaultIntro(): string;

    /**
     * Block-specific settings, normalized.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    abstract protected static function formConfig(array $config): array;

    /**
     * @return array<string, mixed>
     */
    public static function defaultConfig(): array
    {
        return static::normalizeConfig([]);
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function normalizeConfig(array $config): array
    {
        return array_merge([
            'title' => self::text($config['title'] ?? null),
            'intro' => self::text($config['intro'] ?? null),
            // An unsafe value is dropped on every render, so a page built with a
            // bad destination never posts it; the stored setting stays editable.
            'redirect' => SafeLocalRedirect::path($config['redirect'] ?? null) ?? '',
        ], static::formConfig($config));
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $context
     */
    public static function toHtml(array $config, array $context): string
    {
        return static::render($config, preview: false);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $context
     */
    public static function toPreviewHtml(array $config, array $context): string
    {
        return static::render($config, preview: true);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected static function render(array $config, bool $preview): string
    {
        $config = static::normalizeConfig($config);

        $action = Route::has(static::submitRoute())
            // Relative, so the form keeps working behind a proxy whose public host
            // does not match APP_URL.
            ? route(static::submitRoute(), [], false)
            : null;

        if ($action === null && ! $preview) {
            // Authentication was turned off after the page was built: render nothing
            // instead of a form posting to a route that no longer exists.
            return '';
        }

        return view(static::view(), [
            'config' => $config,
            'preview' => $preview,
            'action' => $action,
            'returnTo' => static::returnTo($config),
            'fallbackTitle' => static::defaultTitle(),
            'fallbackIntro' => static::defaultIntro(),
            'registerAvailable' => config('voodbuilder.auth.registration_enabled', true)
                && Route::has('register'),
            'urls' => [
                'login' => VoodbuilderUrls::login(),
                'register' => VoodbuilderUrls::register(),
                'account' => VoodbuilderUrls::account(),
                'logout' => Route::has('logout') ? VoodbuilderUrls::logout() : null,
            ],
        ])->render();
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected static function returnTo(array $config): string
    {
        $configured = (string) ($config['redirect'] ?? '');

        if ($configured !== '') {
            return $configured;
        }

        // The request URI is this page, query string included: it is local by
        // construction but still goes through the validator.
        return SafeLocalRedirect::path(request()->getRequestUri()) ?? '';
    }

    /**
     * Trimmed string, or empty. Kept out of `normalizeConfig` so an unset title
     * can fall back to the language file at render time.
     */
    protected static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Declarative-toggle value: absent means "use the block default", so a stored
     * `false` is not confused with a missing key.
     */
    protected static function flag(mixed $value, bool $default): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
