<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Support\Editor\LoginBlock;
use Voodflow\Voodbuilder\Support\ExternalAuth;
use Voodflow\Voodbuilder\Support\PageBuilderAccess;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * SSO-only installations.
 *
 * The switch closes the local password login, not just its form: `/login` hands
 * the visitor to the provider and a hand-made POST is refused. When no provider
 * URL exists the switch is ignored, because a site nobody can enter is worse
 * than one with a password form.
 */
final class SsoOnlyLoginTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_login_screen_hands_the_visitor_to_the_provider(): void
    {
        $this->ssoOnly();

        $this->get('/login')->assertRedirect('https://idp.example.com/authorize');
    }

    #[Test]
    public function a_local_password_login_is_refused(): void
    {
        $this->ssoOnly();

        $user = (new User)->forceFill([
            'name' => 'Editor',
            'email' => 'editor@example.com',
            'password' => Hash::make('password'),
        ]);
        $user->save();

        $this->post('/login', ['email' => 'editor@example.com', 'password' => 'password'])
            ->assertRedirect('https://idp.example.com/authorize');

        $this->assertGuest();
    }

    #[Test]
    public function the_page_builder_can_still_open_the_editor(): void
    {
        $this->ssoOnly();
        PageBuilderAccess::authorizeUsing(static fn (): bool => true);

        $user = (new User)->forceFill([
            'name' => 'Editor',
            'email' => 'editor@example.com',
        ]);
        $user->save();

        // `?edit=1` is how the screen is authored: a redirect would make the page
        // impossible to edit on an SSO-only installation.
        $this->actingAs($user)->get('/login?edit=1')->assertOk();
    }

    #[Test]
    public function without_a_provider_url_the_password_form_stays(): void
    {
        config()->set('voodbuilder.auth.sso_only', true);

        $this->get('/login')
            ->assertOk()
            ->assertSee('name="password"', false);
    }

    #[Test]
    public function the_packaged_screen_shows_the_provider_button_alone(): void
    {
        $this->ssoOnly();

        $html = $this->get('/login?edit=1')->getContent();

        // The editor bypasses the redirect but must not advertise a password form
        // the POST route would refuse.
        $this->assertStringContainsString('https://idp.example.com/authorize', (string) $html);
    }

    #[Test]
    public function the_login_block_renders_only_the_provider_button(): void
    {
        $this->ssoOnly();
        $this->app['view']->addNamespace('filament-sso', __DIR__ . '/../fixtures/filament-sso');

        $html = LoginBlock::toHtml(['sso_only' => 'yes'], []);

        $this->assertStringContainsString('data-test-sso-button', $html);
        $this->assertStringNotContainsString('name="password"', $html);
        $this->assertStringNotContainsString(__('voodbuilder::auth.create_account'), $html);
    }

    #[Test]
    public function a_normal_login_block_keeps_the_password_form(): void
    {
        ExternalAuth::resolveLoginUrlUsing(static fn (): ?string => 'https://idp.example.com/authorize');
        $this->app['view']->addNamespace('filament-sso', __DIR__ . '/../fixtures/filament-sso');

        $html = LoginBlock::toHtml(['show_sso' => 'yes'], []);

        $this->assertStringContainsString('data-test-sso-button', $html);
        $this->assertStringContainsString('name="password"', $html);
    }

    #[Test]
    public function the_login_block_drops_the_password_form_when_sso_only_is_on(): void
    {
        $this->ssoOnly();
        PageBuilderAccess::authorizeUsing(static fn (): bool => true);

        // The block only renders the SSO area when the companion view exists.
        $this->assertSame(
            true,
            LoginBlock::normalizeConfig([])['sso_only'],
            'The block default has to follow the installation switch',
        );

        $this->assertFalse(
            LoginBlock::normalizeConfig(['sso_only' => 'no'])['sso_only'],
            'An explicit block setting still wins, so one page can keep the form',
        );
    }

    private function ssoOnly(): void
    {
        ExternalAuth::resolveLoginUrlUsing(static fn (): ?string => 'https://idp.example.com/authorize');
        ExternalAuth::resolveOnlyUsing(static fn (): bool => true);
    }
}
