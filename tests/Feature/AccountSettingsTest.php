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
use Voodflow\Voodbuilder\Support\ExternalAuth;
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

    #[Test]
    public function an_account_managed_by_a_provider_is_read_only(): void
    {
        $this->managedBy('PolitoID');
        $user = $this->user();

        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('name', 'Nome Locale')
            ->set('email', 'locale@example.com')
            ->call('updateProfile')
            ->assertHasErrors(['account']);

        $fresh = $user->fresh();

        $this->assertSame('Editore', $fresh->name);
        $this->assertSame('editore@example.com', $fresh->email);
    }

    #[Test]
    public function an_account_managed_by_a_provider_cannot_set_a_local_password(): void
    {
        $this->managedBy('PolitoID');
        $user = $this->user();

        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('current_password', 'password')
            ->set('password', 'nuova-password-123')
            ->set('password_confirmation', 'nuova-password-123')
            ->call('updatePassword')
            ->assertHasErrors(['account']);

        $this->assertTrue(Hash::check('password', (string) $user->fresh()->password));
    }

    #[Test]
    public function an_account_managed_by_a_provider_cannot_upload_or_remove_an_avatar(): void
    {
        $this->managedBy('PolitoID');
        $user = $this->user();

        Livewire::actingAs($user)
            ->test(AccountSettings::class)
            ->set('avatarUpload', UploadedFile::fake()->image('ritratto.png', 60, 60))
            ->assertHasErrors(['account']);

        $this->assertNull($user->fresh()->avatar);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $component = Livewire::actingAs($user)->test(AccountSettings::class);
        $component->call('removeAvatar');

        $this->assertNull($user->fresh()->avatar);
    }

    #[Test]
    public function the_screen_names_the_provider_and_hides_the_editable_fields(): void
    {
        $this->managedBy('PolitoID');

        Livewire::actingAs($this->user())
            ->test(AccountSettings::class)
            ->assertSee('PolitoID')
            ->assertDontSee(__('voodbuilder::account.save_password'))
            ->assertDontSee(__('voodbuilder::account.upload_avatar'))
            ->assertDontSee(__('voodbuilder::account.save_profile'));
    }

    #[Test]
    public function a_local_account_keeps_the_editable_screen(): void
    {
        ExternalAuth::resolveIdentityUsing(static fn (): ?string => null);

        Livewire::actingAs($this->user())
            ->test(AccountSettings::class)
            ->assertSee(__('voodbuilder::account.save_password'))
            ->assertSee(__('voodbuilder::account.upload_avatar'));
    }

    private function managedBy(string $provider): void
    {
        ExternalAuth::resolveIdentityUsing(
            static fn ($user): ?string => $user !== null ? $provider : null,
        );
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
