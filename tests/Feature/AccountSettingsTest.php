<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Livewire\AccountSettings;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * The account screen is packaged with VoodBuilder, so it must work in apps that
 * authenticate without Laravel Fortify (Filament-only projects). Reading the
 * Fortify contracts directly threw a container resolution error on save, which
 * also made the avatar upload look dead: the file only reached the database
 * inside updateProfile().
 */
final class AccountSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasColumn('users', 'avatar')) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->string('avatar')->nullable();
            });
        }

        Storage::fake('public');
    }

    #[Test]
    public function the_profile_is_saved_without_fortify(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('name', 'Nuovo Nome')
            ->set('email', 'nuovo@example.com')
            ->call('updateProfile')
            ->assertHasNoErrors()
            ->assertDispatched('account-saved');

        $fresh = $user->fresh();

        $this->assertSame('Nuovo Nome', $fresh->name);
        $this->assertSame('nuovo@example.com', $fresh->email);
    }

    #[Test]
    public function a_duplicated_email_is_rejected_without_fortify(): void
    {
        $this->user(email: 'occupata@example.com');
        $user = $this->user();

        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('email', 'occupata@example.com')
            ->call('updateProfile')
            ->assertHasErrors(['email']);

        $this->assertSame('editore@example.com', $user->fresh()->email);
    }

    #[Test]
    public function the_password_is_updated_without_fortify(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('current_password', 'password')
            ->set('password', 'nuova-password-123')
            ->set('password_confirmation', 'nuova-password-123')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('nuova-password-123', (string) $user->fresh()->password));
    }

    #[Test]
    public function a_wrong_current_password_is_rejected(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('current_password', 'sbagliata')
            ->set('password', 'nuova-password-123')
            ->set('password_confirmation', 'nuova-password-123')
            ->call('updatePassword')
            ->assertHasErrors(['current_password']);

        $this->assertTrue(Hash::check('password', (string) $user->fresh()->password));
    }

    #[Test]
    public function choosing_an_avatar_persists_it_right_away(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('avatarUpload', UploadedFile::fake()->image('ritratto.png', 120, 120))
            ->assertHasNoErrors()
            ->assertDispatched('account-saved');

        $avatar = $user->fresh()->avatar;

        $this->assertNotNull($avatar);
        $this->assertStringStartsWith('avatars/', $avatar);
        Storage::disk('public')->assertExists($avatar);
    }

    #[Test]
    public function a_non_image_avatar_is_rejected(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('avatarUpload', UploadedFile::fake()->create('documento.pdf', 20, 'application/pdf'))
            ->assertHasErrors(['avatarUpload']);

        $this->assertNull($user->fresh()->avatar);
    }

    #[Test]
    public function the_avatar_can_be_removed(): void
    {
        $user = $this->user();
        Storage::disk('public')->put('avatars/vecchio.png', 'binary');
        $user->forceFill(['avatar' => 'avatars/vecchio.png'])->save();

        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->call('removeAvatar')
            ->assertHasNoErrors();

        Storage::disk('public')->assertMissing('avatars/vecchio.png');
        $this->assertNull($user->fresh()->avatar);
    }

    private function user(?string $email = null): User
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Editore',
            'email' => $email ?? 'editore@example.com',
            'password' => Hash::make('password'),
        ])->save();

        return $user;
    }
}
