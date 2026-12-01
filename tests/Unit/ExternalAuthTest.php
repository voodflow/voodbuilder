<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Unit;

use Illuminate\Foundation\Auth\User;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Support\ExternalAuth;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * VoodBuilder never owns an external provider: a companion registers the answers
 * here. With nothing registered the behaviour must stay exactly the local one.
 */
final class ExternalAuthTest extends TestCase
{
    #[Test]
    public function without_a_resolver_every_account_is_local(): void
    {
        $this->assertNull(ExternalAuth::providerFor($this->user()));
        $this->assertFalse(ExternalAuth::manages($this->user()));
        $this->assertNull(ExternalAuth::loginUrl());
        $this->assertFalse(ExternalAuth::onlyExternal());
    }

    #[Test]
    public function a_resolver_labels_the_account_with_its_provider(): void
    {
        ExternalAuth::resolveIdentityUsing(
            static fn ($user): ?string => $user !== null ? '  PolitoID  ' : null,
        );

        $user = $this->user();

        $this->assertSame('PolitoID', ExternalAuth::providerFor($user));
        $this->assertTrue(ExternalAuth::manages($user));
        $this->assertNull(ExternalAuth::providerFor());
    }

    #[Test]
    public function a_failing_resolver_does_not_break_the_screen(): void
    {
        ExternalAuth::resolveIdentityUsing(static fn (): ?string => throw new \RuntimeException('boom'));
        ExternalAuth::resolveLoginUrlUsing(static fn (): ?string => throw new \RuntimeException('boom'));

        $this->assertNull(ExternalAuth::providerFor($this->user()));
        $this->assertNull(ExternalAuth::loginUrl());
    }

    #[Test]
    public function sso_only_needs_a_provider_url_to_bite(): void
    {
        config()->set('voodbuilder.auth.sso_only', true);

        // No URL: locking the form would leave the site with no way in.
        $this->assertFalse(ExternalAuth::onlyExternal());

        ExternalAuth::resolveLoginUrlUsing(static fn (): ?string => 'https://idp.example.com/auth');

        $this->assertTrue(ExternalAuth::onlyExternal());
    }

    #[Test]
    public function a_companion_can_turn_sso_only_on_without_the_config_file(): void
    {
        ExternalAuth::resolveLoginUrlUsing(static fn (): ?string => 'https://idp.example.com/auth');
        ExternalAuth::resolveOnlyUsing(static fn (): bool => true);

        $this->assertTrue(ExternalAuth::onlyExternal());
    }

    private function user(): User
    {
        return (new User)->forceFill([
            'name' => 'Editor',
            'email' => 'editor@example.com',
        ]);
    }
}
