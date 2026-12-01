<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Support\PageBuilderAccess;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * A login block dropped in the middle of a page returns the visitor where they
 * were, and never anywhere else: the destination travels as a form field.
 */
final class AuthBlockRedirectTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function logging_in_returns_to_the_page_that_hosts_the_block(): void
    {
        $this->user('mario.rossi@example.com', 'correct-horse');

        $this->post('/login', [
            'email' => 'mario.rossi@example.com',
            'password' => 'correct-horse',
            'redirect' => '/labspaces/inbox',
        ])->assertRedirect('/labspaces/inbox');

        $this->assertAuthenticated();
    }

    #[Test]
    public function registering_returns_to_the_page_that_hosts_the_block(): void
    {
        // Testbench's default auth model is guarded; the controller mass-assigns the
        // attributes it has just validated, as a host application model would allow.
        User::unguard();

        try {
            $this->post('/register', [
                'name' => 'Giulia Bianchi',
                'email' => 'giulia.bianchi@example.com',
                'password' => 'correct-horse',
                'password_confirmation' => 'correct-horse',
                'redirect' => '/benvenuta',
            ])->assertRedirect('/benvenuta');
        } finally {
            User::reguard();
        }

        $this->assertAuthenticated();
    }

    #[Test]
    public function without_a_destination_the_configured_default_is_used(): void
    {
        $this->user('luca.verdi@example.com', 'correct-horse');

        $this->post('/login', [
            'email' => 'luca.verdi@example.com',
            'password' => 'correct-horse',
        ])->assertRedirect(route('voodbuilder.account'));

        $this->assertAuthenticated();
    }

    #[Test]
    public function a_foreign_destination_is_ignored(): void
    {
        $this->user('anna.neri@example.com', 'correct-horse');

        $this->post('/login', [
            'email' => 'anna.neri@example.com',
            'password' => 'correct-horse',
            'redirect' => 'https://evil.test/phishing',
        ])->assertRedirect(route('voodbuilder.account'));

        $this->assertAuthenticated();
    }

    #[Test]
    public function a_protocol_relative_destination_is_ignored(): void
    {
        $this->user('paola.planner@example.com', 'correct-horse');

        $this->post('/login', [
            'email' => 'paola.planner@example.com',
            'password' => 'correct-horse',
            'redirect' => '//evil.test/phishing',
        ])->assertRedirect(route('voodbuilder.account'));

        $this->assertAuthenticated();
    }

    #[Test]
    public function the_login_form_cannot_bounce_the_visitor_back_to_itself(): void
    {
        $this->user('elena.editor@example.com', 'correct-horse');

        $this->post('/login', [
            'email' => 'elena.editor@example.com',
            'password' => 'correct-horse',
            'redirect' => '/login',
        ])->assertRedirect(route('voodbuilder.account'));

        $this->assertAuthenticated();
    }

    #[Test]
    public function a_wrong_password_keeps_the_visitor_out(): void
    {
        $this->user('eve.attacker@example.com', 'correct-horse');

        $this->post('/login', [
            'email' => 'eve.attacker@example.com',
            'password' => 'wrong-password',
            'redirect' => '/labspaces/inbox',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function the_auth_blocks_reach_the_editor_palette(): void
    {
        $user = $this->user('builder@example.com', 'correct-horse');

        PageBuilderAccess::authorizeUsing(static fn (): bool => true);

        $response = $this->actingAs($user)->getJson(route('voodbuilder.editor.blocks'));

        $response->assertOk();

        $payload = json_encode($response->json(), JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('voodbuilder-auth_login', $payload);
        $this->assertStringContainsString('voodbuilder-auth_register', $payload);
        $this->assertStringContainsString('voodbuilder-auth_account', $payload);
    }

    private function user(string $email, string $password): User
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Test User',
            'email' => $email,
            'password' => Hash::make($password),
        ])->save();

        return $user;
    }
}
