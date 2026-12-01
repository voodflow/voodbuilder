<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Support\Editor;

use Voodflow\Voodbuilder\Support\ExternalAuth;

/**
 * Login form an author can drop on any page.
 *
 * The button for the configured single sign-on provider is contributed by the
 * companion package that owns it: the block asks the view layer whether
 * `filament-sso::frontend-login-button` exists and hides the whole SSO area when
 * it does not. Core knows nothing about SSO, and the block looks complete either
 * way.
 */
final class LoginBlock extends AbstractAuthFormBlock
{
    public static function getId(): string
    {
        return 'auth_login';
    }

    public static function getLabel(): string
    {
        return __('voodbuilder::pro.editor.blocks.auth_login');
    }

    protected static function view(): string
    {
        return 'voodbuilder::editor.blocks.auth.login';
    }

    protected static function submitRoute(): string
    {
        return 'login';
    }

    protected static function defaultTitle(): string
    {
        return __('voodbuilder::auth.login_title');
    }

    protected static function defaultIntro(): string
    {
        return '';
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected static function formConfig(array $config): array
    {
        return [
            'show_sso' => self::flag($config['show_sso'] ?? null, true),
            'show_register' => self::flag($config['show_register'] ?? null, true),
            // Defaults to the installation-level switch, so a site that accepts
            // only the provider is SSO-only on every page that already exists.
            'sso_only' => self::flag($config['sso_only'] ?? null, ExternalAuth::onlyExternal()),
        ];
    }
}
