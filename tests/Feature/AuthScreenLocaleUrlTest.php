<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Enums\PageBuilder;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * A multilingual site has one `/login` route for every language, so the link to an
 * auth page has to name the language: without `?locale=` the record for `en` opened
 * (and opened for editing) the `it` page, which is the same URL.
 */
final class AuthScreenLocaleUrlTest extends TestCase
{
    use RefreshDatabase;

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.locale', 'it');
        $app['config']->set('app.locales', [
            'it' => 'Italiano',
            'en' => 'English',
        ]);
        $app['config']->set('app.default_locale', 'it');
        $app['config']->set('vtuts.features.localization', null);

        // The auth screens are builder pages in this scenario.
        $app['config']->set('voodbuilder.auth.pages.login', 'login');
        $app['config']->set('voodbuilder.auth.pages.register', 'register');
    }

    #[Test]
    public function the_login_page_of_a_language_names_that_language_in_its_url(): void
    {
        $italian = $this->page('login', 'it', 'Accedi');
        $english = $this->page('login', 'en', 'Login');

        $this->assertStringContainsString('locale=it', $italian->getUrl());
        $this->assertStringContainsString('locale=en', $english->getUrl());
        $this->assertNotSame($italian->getUrl(), $english->getUrl());
    }

    #[Test]
    public function the_editor_link_keeps_the_language_of_the_record(): void
    {
        $english = $this->page('login', 'en', 'Login');

        $this->assertStringContainsString('locale=en', $english->editorUrl());
        $this->assertStringContainsString('edit=1', $english->editorUrl());
    }

    #[Test]
    public function asking_for_a_language_renders_that_languages_page(): void
    {
        $this->page('login', 'it', 'Accedi in italiano');
        $this->page('login', 'en', 'Sign in in English');

        // The default language, without a query.
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('voodbuilder::pages.site-page')
            ->assertSee('Accedi in italiano');

        $this->get('/login?locale=en')
            ->assertOk()
            ->assertViewIs('voodbuilder::pages.site-page')
            ->assertSee('Sign in in English')
            ->assertDontSee('Accedi in italiano');
    }

    #[Test]
    public function a_single_language_site_keeps_the_plain_url(): void
    {
        config()->set('app.locales', ['it' => 'Italiano']);

        $page = $this->page('login', 'it', 'Accedi');

        $this->assertStringNotContainsString('locale=', $page->getUrl());
    }

    #[Test]
    public function a_page_that_is_not_an_auth_screen_keeps_its_own_url(): void
    {
        $page = $this->page('chi-siamo', 'en', 'About');

        $this->assertStringNotContainsString('locale=en', $page->getUrl());
    }

    private function page(string $slug, string $locale, string $body): SitePage
    {
        return SitePage::query()->create([
            'title' => $body,
            'slug' => $slug,
            'locale' => $locale,
            'builder' => PageBuilder::Visual,
            'builder_payload' => [
                'html' => '<p>' . $body . '</p>',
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
