<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Support;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Authentication authority contributed by a companion package.
 *
 * Some installations do not own the credentials of their users: an external
 * identity provider (OIDC, SAML, an enterprise directory) creates the account
 * and keeps name, e-mail and avatar in sync on every login. Two things follow,
 * and VoodBuilder cannot know either on its own:
 *
 *  1. an account can be *managed* elsewhere, and then the account screen must be
 *     read-only — changing the name locally would be overwritten by the next
 *     login, and letting the visitor set a local password on an SSO account is a
 *     security downgrade (a stale password that still authenticates);
 *  2. the installation may accept *only* the external provider, in which case
 *     the password form must never be offered and `/login` should hand the
 *     visitor straight to the provider.
 *
 * The package that owns the provider registers the answers here; VoodBuilder
 * never depends on it. Every resolver is optional: with none registered the
 * behaviour is exactly the local one, which is what a plain installation gets.
 */
final class ExternalAuth
{
    /** @var list<callable(?Authenticatable): ?string> */
    private static array $identityResolvers = [];

    /** @var list<callable(): ?string> */
    private static array $loginUrlResolvers = [];

    /** @var list<callable(): bool> */
    private static array $onlyResolvers = [];

    /**
     * Register the authority that manages an account, if any.
     *
     * The resolver receives the user and returns the provider name (a short
     * human label shown to the visitor) or null for a locally managed account.
     *
     * @param  callable(?Authenticatable): ?string  $resolver
     */
    public static function resolveIdentityUsing(callable $resolver): void
    {
        self::$identityResolvers[] = $resolver;
    }

    /**
     * Register the URL that starts the external login flow.
     *
     * @param  callable(): ?string  $resolver
     */
    public static function resolveLoginUrlUsing(callable $resolver): void
    {
        self::$loginUrlResolvers[] = $resolver;
    }

    /**
     * Register whether the installation accepts the external provider only.
     *
     * @param  callable(): bool  $resolver
     */
    public static function resolveOnlyUsing(callable $resolver): void
    {
        self::$onlyResolvers[] = $resolver;
    }

    /**
     * Name of the provider that manages this account, or null when the account
     * is local (including a local account that has never been linked).
     */
    public static function providerFor(?Authenticatable $user = null): ?string
    {
        $user ??= auth()->user();

        if ($user === null) {
            return null;
        }

        foreach (self::$identityResolvers as $resolver) {
            try {
                $provider = $resolver($user);
            } catch (\Throwable) {
                continue;
            }

            if (is_string($provider) && trim($provider) !== '') {
                return trim($provider);
            }
        }

        return null;
    }

    /**
     * Whether the credentials and the profile of this account live elsewhere.
     */
    public static function manages(?Authenticatable $user = null): bool
    {
        return self::providerFor($user) !== null;
    }

    /**
     * URL of the external login flow, when a companion can start one.
     */
    public static function loginUrl(): ?string
    {
        foreach (self::$loginUrlResolvers as $resolver) {
            try {
                $url = $resolver();
            } catch (\Throwable) {
                continue;
            }

            if (is_string($url) && trim($url) !== '') {
                return trim($url);
            }
        }

        return null;
    }

    /**
     * Whether the local password login must be offered.
     *
     * `voodbuilder.auth.sso_only` is the configuration-level switch so an
     * installation can be locked down without opening the panel; a companion
     * resolver can turn it on too (the panel toggle writes there). Either source
     * is enough, and the switch only bites when a provider URL really exists:
     * otherwise the site would be left with no way in at all.
     */
    public static function onlyExternal(): bool
    {
        if (self::loginUrl() === null) {
            return false;
        }

        if ((bool) config('voodbuilder.auth.sso_only', false)) {
            return true;
        }

        foreach (self::$onlyResolvers as $resolver) {
            try {
                if ($resolver() === true) {
                    return true;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return false;
    }

    /**
     * Forget every resolver (tests, and a long-running worker that re-registers).
     */
    public static function flush(): void
    {
        self::$identityResolvers = [];
        self::$loginUrlResolvers = [];
        self::$onlyResolvers = [];
    }
}
