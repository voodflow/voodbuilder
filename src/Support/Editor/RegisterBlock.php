<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Support\Editor;

use Voodflow\Voodbuilder\Support\ExternalAuth;

/**
 * Registration form an author can drop on any page.
 *
 * Shares the shell with {@see LoginBlock}: same card, same declarative settings,
 * different route and fields. The account is created by the package controller,
 * so the roles and the post-registration hook stay in one place.
 */
final class RegisterBlock extends AbstractAuthFormBlock
{
    public static function getId(): string
    {
        return 'auth_register';
    }

    public static function getLabel(): string
    {
        return __('voodbuilder::pro.editor.blocks.auth_register');
    }

    protected static function view(): string
    {
        return 'voodbuilder::editor.blocks.auth.register';
    }

    protected static function submitRoute(): string
    {
        return 'register';
    }

    protected static function defaultTitle(): string
    {
        return __('voodbuilder::auth.register_title');
    }

    protected static function defaultIntro(): string
    {
        return __('voodbuilder::auth.register_lead');
    }

    /**
     * SSO-only installations create accounts at the provider: a registration form
     * there would offer a password the login route refuses to accept.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $context
     */
    public static function toHtml(array $config, array $context): string
    {
        return ExternalAuth::onlyExternal() ? '' : parent::toHtml($config, $context);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $context
     */
    public static function toPreviewHtml(array $config, array $context): string
    {
        // The canvas keeps the block: an empty node would be unselectable, and the
        // author could not reach its settings to see why nothing is published.
        return parent::toPreviewHtml($config, $context);
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected static function formConfig(array $config): array
    {
        return [
            'show_login' => self::flag($config['show_login'] ?? null, true),
        ];
    }
}
