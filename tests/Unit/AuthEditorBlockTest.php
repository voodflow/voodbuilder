<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Unit;

use Illuminate\Foundation\Auth\User;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Support\Editor\AccountStatusBlock;
use Voodflow\Voodbuilder\Support\Editor\AuthBlocks;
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

    private function user(string $name, string $email): User
    {
        $user = new User;
        $user->forceFill(['name' => $name, 'email' => $email])->save();

        return $user;
    }
}
