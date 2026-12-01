<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Unit;

use Illuminate\Foundation\Auth\User;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Support\Editor\AccountStatusBlock;
use Voodflow\Voodbuilder\Support\Editor\AuthBlocks;
use Voodflow\Voodbuilder\Support\Editor\EditorDynamicBlockRenderer;
use Voodflow\Voodbuilder\Support\Editor\EditorRichContentBlockAdapter;
use Voodflow\Voodbuilder\Support\Editor\LoginBlock;
use Voodflow\Voodbuilder\Support\Editor\RegisterBlock;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * The authentication blocks are server blocks: the stored markup is the inert
 * preview, the published page is a working form. These tests pin both halves.
 */
final class AuthEditorBlockTest extends TestCase
{
    #[Test]
    public function the_three_blocks_are_registered_together(): void
    {
        $this->assertSame(
            [LoginBlock::class, RegisterBlock::class, AccountStatusBlock::class],
            AuthBlocks::blockClasses(),
        );

        $this->assertTrue(AuthBlocks::isAuthBlockId('auth_login'));
        $this->assertFalse(AuthBlocks::isAuthBlockId('site_footer_columns_simple'));
    }

    #[Test]
    public function the_login_preview_is_inert(): void
    {
        $html = LoginBlock::toPreviewHtml([], []);

        $this->assertStringContainsString('action="#"', $html);
        $this->assertStringContainsString('onsubmit="return false;"', $html);
        $this->assertStringNotContainsString('name="_token"', $html);
        $this->assertStringNotContainsString('method="POST"', $html);
        $this->assertStringContainsString('disabled', $html);
    }

    #[Test]
    public function the_login_preview_declares_its_editable_fields(): void
    {
        $html = LoginBlock::toPreviewHtml([], []);

        foreach (['title', 'intro', 'redirect', 'show_register'] as $field) {
            $this->assertStringContainsString('data-vb-field="' . $field . '"', $html);
        }
    }

    #[Test]
    public function the_published_login_form_posts_to_the_login_route(): void
    {
        $html = LoginBlock::toHtml(['redirect' => '/accedi/dopo'], []);

        // Relative action: a proxy whose public host differs from APP_URL must not break it.
        $this->assertStringContainsString('method="POST" action="/login"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('name="redirect" value="/accedi/dopo"', $html);
        $this->assertStringNotContainsString('onsubmit', $html);
        // The submit control has to stay a button: the editor promotes bare buttons to CTAs.
        $this->assertStringContainsString('type="submit"', $html);
    }

    #[Test]
    public function an_unsafe_redirect_setting_never_reaches_the_form(): void
    {
        $html = LoginBlock::toHtml(['redirect' => 'https://evil.test/accedi'], []);

        $this->assertStringNotContainsString('evil.test', $html);
    }

    #[Test]
    public function the_auth_forms_reserve_their_vertical_space_in_both_renderings(): void
    {
        // A published page replaces the block node with the Blade markup, so a
        // padding the author adds to the canvas never survives: the block has to
        // carry the spacing itself, in the preview and in the working form.
        foreach ([LoginBlock::class, RegisterBlock::class, AccountStatusBlock::class] as $block) {
            $this->assertStringContainsString(
                'class="py-20"',
                $block::toPreviewHtml([], []),
                $block . ': the canvas has no vertical space',
            );

            $this->assertStringContainsString(
                'class="py-20"',
                $block::toHtml([], []),
                $block . ': the published page has no vertical space',
            );
        }
    }

    #[Test]
    public function the_spacing_survives_the_render_of_a_page_saved_before_it_existed(): void
    {
        // The canvas pins the class list of the replaced root node to whatever the
        // author saved, so a utility added to the block root later would never reach
        // an existing page. The wrapper inside the block is regenerated every time.
        $stored = str_replace('class="py-20"', 'class="custom-space"', LoginBlock::toPreviewHtml([], []));

        $this->assertStringContainsString('custom-space', $stored);

        $html = app(EditorDynamicBlockRenderer::class)
            ->render(EditorRichContentBlockAdapter::wrap(
                'auth_login',
                LoginBlock::defaultConfig(),
                $stored,
            ));

        $this->assertStringContainsString('class="py-20"', $html);
    }

    #[Test]
    public function the_title_falls_back_to_the_language_file(): void
    {
        $this->assertStringContainsString(
            __('voodbuilder::auth.login_title'),
            LoginBlock::toHtml([], []),
        );

        $this->assertStringContainsString(
            'Bentornato',
            LoginBlock::toHtml(['title' => 'Bentornato'], []),
        );
    }

    #[Test]
    public function the_published_register_form_posts_to_the_register_route(): void
    {
        $html = RegisterBlock::toHtml([], []);

        $this->assertStringContainsString('method="POST" action="/register"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('name="password_confirmation"', $html);
        $this->assertStringContainsString(__('voodbuilder::auth.register_lead'), $html);
    }

    #[Test]
    public function the_account_block_prompts_an_anonymous_visitor(): void
    {
        $html = AccountStatusBlock::toHtml([], []);

        $this->assertStringContainsString(__('voodbuilder::blocks.auth.signed_out'), $html);
        $this->assertStringContainsString(__('voodbuilder::blocks.auth.go_login'), $html);
        $this->assertStringNotContainsString('name="_token"', $html);
    }

    #[Test]
    public function the_account_block_shows_the_signed_in_user(): void
    {
        $this->actingAs($this->user('Mario Rossi', 'mario.rossi@example.com'));

        $html = AccountStatusBlock::toHtml([], []);

        $this->assertStringContainsString('Mario Rossi', $html);
        $this->assertStringContainsString('mario.rossi@example.com', $html);
        $this->assertStringContainsString(__('voodbuilder::auth.logout'), $html);
        $this->assertStringContainsString('name="_token"', $html);
    }

    #[Test]
    public function the_account_block_honours_its_toggles(): void
    {
        $this->actingAs($this->user('Mario Rossi', 'mario.rossi@example.com'));

        $html = AccountStatusBlock::toHtml([
            'show_email' => false,
            'show_account_link' => false,
            'show_logout' => false,
        ], []);

        $this->assertStringNotContainsString('mario.rossi@example.com', $html);
        $this->assertStringNotContainsString(__('voodbuilder::blocks.auth.go_account'), $html);
        $this->assertStringNotContainsString(__('voodbuilder::auth.logout'), $html);
    }

    #[Test]
    public function the_account_preview_never_leaks_the_editor_identity(): void
    {
        $this->actingAs($this->user('Admin Reale', 'admin@example.com'));

        $html = AccountStatusBlock::toPreviewHtml([], []);

        $this->assertStringContainsString(__('voodbuilder::blocks.auth.preview_name'), $html);
        $this->assertStringNotContainsString('Admin Reale', $html);
        $this->assertStringNotContainsString('admin@example.com', $html);
    }

    #[Test]
    public function a_disabled_register_link_disappears_from_the_canvas_too(): void
    {
        $html = LoginBlock::toPreviewHtml(['show_register' => false], []);

        $this->assertStringNotContainsString(__('voodbuilder::auth.create_account'), $html);
        // The toggle itself stays reachable, or the author could not turn it back on.
        $this->assertStringContainsString('data-vb-field="show_register"', $html);
    }

    #[Test]
    public function a_disabled_login_link_disappears_from_the_canvas_too(): void
    {
        $html = RegisterBlock::toPreviewHtml(['show_login' => false], []);

        $this->assertStringNotContainsString(__('voodbuilder::auth.already_have_account'), $html);
        $this->assertStringContainsString('data-vb-field="show_login"', $html);
    }

    #[Test]
    public function the_sso_button_follows_its_toggle_and_keeps_its_switch(): void
    {
        $this->fakeSsoButton();

        $hidden = LoginBlock::toPreviewHtml(['show_sso' => false], []);

        $this->assertStringNotContainsString(__('filament-sso::filament-sso.login'), $hidden);
        // Without the marker the inspector loses the setting: "no" would be a one-way trip.
        $this->assertStringContainsString('data-vb-field="show_sso"', $hidden);
        $this->assertStringContainsString('data-vb-status="no"', $hidden);

        $shown = LoginBlock::toPreviewHtml(['show_sso' => true], []);

        $this->assertStringContainsString(__('filament-sso::filament-sso.login'), $shown);
        $this->assertStringContainsString('data-vb-status="yes"', $shown);
    }

    #[Test]
    public function a_published_login_page_hides_the_sso_button_when_disabled(): void
    {
        $this->fakeSsoButton();

        $this->assertStringNotContainsString(
            'sso/default/redirect',
            LoginBlock::toHtml(['show_sso' => false], []),
        );

        $this->assertStringContainsString(
            'sso/default/redirect',
            LoginBlock::toHtml(['show_sso' => true], []),
        );
    }

    /**
     * A stand-in for the companion package: the block only renders the button when
     * the provider's view exists, and the package is not installed in these tests.
     */
    private function fakeSsoButton(): void
    {
        $path = sys_get_temp_dir() . '/voodbuilder-sso-button-' . getmypid() . '/frontend-login-button.blade.php';

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents(
            $path,
            '<a href="/sso/default/redirect" class="sso">{{ __(\'filament-sso::filament-sso.login\') }}</a>',
        );

        view()->addNamespace('filament-sso', dirname($path));
    }

    private function user(string $name, string $email): User
    {
        $user = new User;
        $user->forceFill(['name' => $name, 'email' => $email])->save();

        return $user;
    }
}
