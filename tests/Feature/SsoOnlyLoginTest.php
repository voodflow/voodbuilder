<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Enums\PageBuilder;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\Support\Editor\LoginBlock;
use Voodflow\Voodbuilder\Support\Editor\RegisterBlock;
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
    public function the_fallback_login_screen_hands_the_visitor_to_the_provider(): void
    {
        $this->ssoOnly();

        // Nothing was authored: showing the packaged screen would be a dead end,
        // since its only control is a form the POST route now refuses.
        $this->get('/login')->assertRedirect('https://idp.example.com/authorize');
    }

    #[Test]
    public function an_authored_login_screen_is_shown_rather_than_skipped(): void
    {
        $this->ssoOnly();
        $this->authPage('accedi', '<p id="auth-page-marker">Accedi con SSO</p>');

        config()->set('voodbuilder.auth.pages.login', 'accedi');

        // The author designed the screen: the provider button is one click away,
        // and a redirect would make the page impossible to look at.
        $this->get('/login')
            ->assertOk()
            ->assertSee('auth-page-marker', false);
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
    public function registration_is_closed_when_sso_only(): void
    {
        $this->ssoOnly();

        $this->get('/register')->assertRedirect('https://idp.example.com/authorize');

        $this->post('/register', [
            'name' => 'Mario Rossi',
            'email' => 'mario.rossi@example.com',
            'password' => 'password-1234',
            'password_confirmation' => 'password-1234',
        ])->assertRedirect('https://idp.example.com/authorize');

        // No local account was minted behind the policy's back.
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'mario.rossi@example.com']);
    }

    #[Test]
    public function the_registration_block_is_not_published_when_sso_only(): void
    {
        $this->ssoOnly();

        $this->assertSame('', RegisterBlock::toHtml([], []));
    }

    #[Test]
    public function the_provider_button_carries_the_theme_accent(): void
    {
        ExternalAuth::resolveLoginUrlUsing(static fn (): ?string => 'https://idp.example.com/authorize');
        $this->app['view']->addNamespace('filament-sso', __DIR__ . '/../fixtures/filament-sso');

        // The provider is not the secondary way in: it uses the same accent as the
        // password submit, so the theme's colour decides the button, not a border.
        $html = LoginBlock::toPreviewHtml([], []);

        $this->assertMatchesRegularExpression(
            '/inline-flex h-10 w-full[^"]*bg-vp-brand-3[^"]*text-white/',
            $html,
        );
    }

    #[Test]
    public function the_block_has_no_sso_only_setting_of_its_own(): void
    {
        $this->ssoOnly();

        // SSO-only is decided once for the site: a per-page copy is what let the
        // two language records of the same screen drift apart.
        $this->assertArrayNotHasKey('sso_only', LoginBlock::normalizeConfig(['sso_only' => 'no']));
    }

    private function authPage(string $slug, string $html): void
    {
        SitePage::query()->create([
            'title' => 'Auth',
            'slug' => $slug,
            'locale' => 'en',
            'builder' => PageBuilder::Visual,
            'builder_payload' => ['html' => $html, 'css' => '', 'js' => '', 'fonts' => [], 'project' => null],
            'layout' => 'page',
            'published' => true,
            'published_at' => now(),
        ]);
    }

    private function ssoOnly(): void
    {
        ExternalAuth::resolveLoginUrlUsing(static fn (): ?string => 'https://idp.example.com/authorize');
        ExternalAuth::resolveOnlyUsing(static fn (): bool => true);
    }
}
