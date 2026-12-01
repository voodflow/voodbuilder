<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Enums\PageBuilder;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\Support\PageBuilderAccess;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * Who may see `/login` and `/register`.
 *
 * A visitor gets the form. The page builder gets the screen too — it is the page it
 * authors — while everybody else signed in keeps the `guest` redirect that has always
 * sent them home.
 */
final class AuthScreenAccessTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_visitor_gets_the_login_screen(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('voodbuilder::pages.auth.login');
    }

    #[Test]
    public function a_page_builder_can_open_the_login_screen_while_signed_in(): void
    {
        PageBuilderAccess::authorizeUsing(static fn (): bool => true);

        $this->actingAs($this->user())
            ->get('/login')
            ->assertOk()
            ->assertViewIs('voodbuilder::pages.auth.login');
    }

    #[Test]
    public function a_page_builder_can_open_the_editor_on_the_login_screen(): void
    {
        PageBuilderAccess::authorizeUsing(static fn (): bool => true);
        $this->loginPage();

        config()->set('voodbuilder.auth.pages.login', 'login');

        // `?edit=1` is what the admin link and SitePage::editorUrl() produce.
        $response = $this->actingAs($this->user())->get('/login?edit=1');

        $response->assertOk();
        $response->assertViewIs('voodbuilder::pages.site-page');
        $response->assertSee('voodbuilder-editor-editing', false);
    }

    #[Test]
    public function a_page_builder_can_open_the_register_screen_while_signed_in(): void
    {
        PageBuilderAccess::authorizeUsing(static fn (): bool => true);

        $this->actingAs($this->user())
            ->get('/register')
            ->assertOk()
            ->assertViewIs('voodbuilder::pages.auth.register');
    }

    #[Test]
    public function a_signed_in_visitor_without_builder_access_is_still_sent_away(): void
    {
        PageBuilderAccess::authorizeUsing(static fn (): bool => false);

        $this->actingAs($this->user())
            ->get('/login')
            ->assertRedirect();
    }

    #[Test]
    public function the_post_endpoints_stay_guest_only(): void
    {
        PageBuilderAccess::authorizeUsing(static fn (): bool => true);

        $this->actingAs($this->user())
            ->post('/login', ['email' => 'a@b.test', 'password' => 'secret'])
            ->assertRedirect();
    }

    #[Test]
    public function the_logout_route_still_requires_a_session(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }

    private function user(): User
    {
        $user = new User;
        $user->forceFill(['name' => 'Editor', 'email' => 'editor@example.com'])->save();

        return $user;
    }

    private function loginPage(): SitePage
    {
        return SitePage::query()->create([
            'title' => 'Accedi',
            'slug' => 'login',
            'locale' => 'en',
            'builder' => PageBuilder::Visual,
            'builder_payload' => [
                'html' => '<p>Auth</p>',
                'css' => '',
                'js' => '',
                'fonts' => [],
                'project' => null,
            ],
            'layout' => 'page',
            'published' => true,
            'published_at' => now(),
        ]);
    }
}
