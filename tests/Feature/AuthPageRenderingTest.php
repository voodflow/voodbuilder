<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Enums\PageBuilder;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * `/login` can be a builder page, so the auth blocks are the real screen and not a
 * decorative copy of it. The packaged view stays the fallback: authentication must
 * never depend on a page that someone unpublished.
 */
final class AuthPageRenderingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function without_a_configured_page_the_packaged_view_is_used(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('voodbuilder::pages.auth.login');
    }

    #[Test]
    public function the_configured_page_renders_at_the_login_route(): void
    {
        $this->page('accedi', '<p id="auth-page-marker">Pagina di accesso</p>');

        config()->set('voodbuilder.auth.pages.login', 'accedi');

        $response = $this->get('/login');

        $response->assertOk();
        // The page layout, not the packaged auth view.
        $response->assertViewIs('voodbuilder::pages.site-page');
        $response->assertSee('auth-page-marker', false);
    }

    #[Test]
    public function the_configured_page_renders_at_the_register_route(): void
    {
        $this->page('registrati', '<p id="register-page-marker">Registrazione</p>');

        config()->set('voodbuilder.auth.pages.register', 'registrati');

        $response = $this->get('/register');

        $response->assertOk();
        $response->assertViewIs('voodbuilder::pages.site-page');
        $response->assertSee('register-page-marker', false);
    }

    #[Test]
    public function an_unpublished_page_falls_back_to_the_packaged_view(): void
    {
        $this->page('accedi', '<p id="auth-page-marker">Bozza</p>', published: false);

        config()->set('voodbuilder.auth.pages.login', 'accedi');

        $response = $this->get('/login');

        $response->assertOk();
        $response->assertViewIs('voodbuilder::pages.auth.login');
        $response->assertDontSee('auth-page-marker', false);
    }

    #[Test]
    public function a_page_built_in_the_rich_editor_is_ignored(): void
    {
        $page = $this->page('accedi', '<p id="auth-page-marker">Contenuto</p>');
        $page->update(['builder' => PageBuilder::RichEditor]);

        config()->set('voodbuilder.auth.pages.login', 'accedi');

        $this->get('/login')
            ->assertOk()
            ->assertViewIs('voodbuilder::pages.auth.login');
    }

    #[Test]
    public function a_missing_page_falls_back_to_the_packaged_view(): void
    {
        config()->set('voodbuilder.auth.pages.login', 'non-esiste');

        $this->get('/login')
            ->assertOk()
            ->assertViewIs('voodbuilder::pages.auth.login');
    }

    private function page(string $slug, string $html, bool $published = true): SitePage
    {
        return SitePage::query()->create([
            'title' => 'Auth',
            'slug' => $slug,
            'locale' => 'en',
            'builder' => PageBuilder::Visual,
            'builder_payload' => [
                'html' => $html,
                'css' => '',
                'js' => '',
                'fonts' => [],
                'project' => null,
            ],
            'layout' => 'page',
            'published' => $published,
            'published_at' => $published ? now() : null,
        ]);
    }
}
