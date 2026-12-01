<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Support\Editor;

use Illuminate\Support\Facades\Route;
use Voodflow\Voodbuilder\Contracts\EditorConfigurableBlock;
use Voodflow\Voodbuilder\Support\VoodbuilderUrls;

/**
 * Shows the visitor who they are, with a link to the account page and a way out.
 *
 * Anonymous visitors get a short prompt with the login link instead: a public
 * page can carry this block on every template without a second variant.
 *
 * The canvas renders the signed-in card, because that is the surface an author
 * styles — the anonymous prompt is one line of text and one link. The card shows
 * a placeholder persona in the canvas: the saved page HTML must not freeze the
 * name of whoever last opened the editor.
 */
final class AccountStatusBlock implements EditorConfigurableBlock
{
    public static function getId(): string
    {
        return 'auth_account';
    }

    public static function getLabel(): string
    {
        return __('voodbuilder::pro.editor.blocks.auth_account');
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultConfig(): array
    {
        return self::normalizeConfig([]);
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function normalizeConfig(array $config): array
    {
        return [
            'show_email' => self::flag($config['show_email'] ?? null, true),
            'show_account_link' => self::flag($config['show_account_link'] ?? null, true),
            'show_logout' => self::flag($config['show_logout'] ?? null, true),
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $context
     */
    public static function toHtml(array $config, array $context): string
    {
        return self::render($config, preview: false);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $context
     */
    public static function toPreviewHtml(array $config, array $context): string
    {
        return self::render($config, preview: true);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function render(array $config, bool $preview): string
    {
        $config = self::normalizeConfig($config);
        $user = $preview ? null : auth()->user();

        // Without a login route the block cannot offer a way in, and a signed-out
        // card pointing nowhere is worse than nothing on a published page.
        if (! $preview && ! Route::has('login')) {
            return '';
        }

        return view('voodbuilder::editor.blocks.auth.account', [
            'config' => $config,
            'preview' => $preview,
            'user' => $user,
            'name' => $user !== null ? (string) data_get($user, 'name') : '',
            'email' => $user !== null ? (string) data_get($user, 'email') : '',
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

    private static function flag(mixed $value, bool $default): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
