<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Livewire;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Voodflow\Voodbuilder\Support\ExternalAuth;
use Voodflow\Voodbuilder\Support\UserAvatar;

/**
 * Account Settings.
 *
 * Fortify is optional: when the host app installs it, its profile/password
 * updaters are used (they own verification mails and password rules). Without
 * Fortify — the common case for Filament-only apps — the component updates the
 * user itself instead of throwing a container resolution error on save.
 */
class AccountSettings extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public TemporaryUploadedFile | string | null $avatarUpload = null;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(401);
        }

        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
    }

    public function updateProfile(): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(401);
        }

        if ($this->isManagedElsewhere()) {
            $this->refuseManagedChange();

            return;
        }

        $data = [
            'name' => $this->name,
            'email' => $this->email,
        ];

        if ($this->avatarsEnabled() && $this->avatarUpload instanceof TemporaryUploadedFile) {
            $this->updateAvatar($user);
        }

        $updater = $this->fortifyUpdater(UpdatesUserProfileInformation::class);

        if ($updater !== null) {
            try {
                $updater->update($user, $data);
            } catch (ValidationException $exception) {
                $this->copyValidationErrors($exception);

                return;
            }

            session()->flash('account_status', __('voodbuilder::account.profile_saved'));
            $this->dispatch('account-saved');

            return;
        }

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->messages() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $emailChanged = (string) $user->email !== $data['email'];
        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'],
        ];

        // Same contract as Fortify: a new address has to be verified again.
        if ($emailChanged && Schema::hasColumn('users', 'email_verified_at')) {
            $attributes['email_verified_at'] = null;
        }

        $user->forceFill($attributes)->save();

        session()->flash('account_status', __('voodbuilder::account.profile_saved'));
        $this->dispatch('account-saved');
    }

    public function updatePassword(): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(401);
        }

        if ($this->isManagedElsewhere()) {
            $this->refuseManagedChange();

            return;
        }

        $data = [
            'current_password' => $this->current_password,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
        ];

        $updater = $this->fortifyUpdater(UpdatesUserPasswords::class);

        if ($updater !== null) {
            try {
                $updater->update($user, $data);
            } catch (ValidationException $exception) {
                $this->copyValidationErrors($exception);

                return;
            }

            $this->reset(['current_password', 'password', 'password_confirmation']);
            session()->flash('account_status', __('voodbuilder::account.password_saved'));

            return;
        }

        $validator = Validator::make($data, [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->messages() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        if (! Hash::check((string) $this->current_password, (string) $user->getAuthPassword())) {
            $this->addError('current_password', __('auth.password'));

            return;
        }

        $user->forceFill([
            'password' => Hash::make((string) $this->password),
        ])->setRememberToken(Str::random(60));

        $user->save();

        $this->reset(['current_password', 'password', 'password_confirmation']);

        session()->flash('account_status', __('voodbuilder::account.password_saved'));
    }

    /**
     * Persist the avatar as soon as the author picks a file: the upload button
     * reads as a standalone action, so it must not wait for "Save profile".
     */
    public function updatedAvatarUpload(): void
    {
        if (! $this->avatarUpload instanceof TemporaryUploadedFile) {
            return;
        }

        $user = auth()->user();

        if ($user === null) {
            abort(401);
        }

        if ($this->isManagedElsewhere()) {
            $this->avatarUpload = null;
            $this->refuseManagedChange();

            return;
        }

        if (! $this->avatarsEnabled()) {
            $this->avatarUpload = null;

            return;
        }

        $this->updateAvatar($user);
    }

    public function removeAvatar(): void
    {
        $user = auth()->user();

        if ($user === null || $this->isManagedElsewhere()) {
            return;
        }

        if (! $this->avatarsEnabled()) {
            return;
        }

        if (blank($user->avatar ?? null)) {
            return;
        }

        $disk = (string) config('voodbuilder.account.avatar.disk', 'public');
        Storage::disk($disk)->delete((string) $user->avatar);

        $user->forceFill(['avatar' => null])->save();

        session()->flash('account_status', __('voodbuilder::account.avatar_removed'));
    }

    public function avatarsEnabled(): bool
    {
        return (bool) config('voodbuilder.account.avatar.enabled', true)
            && Schema::hasColumn('users', 'avatar')
            && ! $this->isManagedElsewhere();
    }

    /**
     * Whether the account is owned by an external identity provider.
     *
     * A profile provisioned (or linked) by SSO is kept in sync from the token on
     * every login: a local edit would be overwritten silently, and a locally set
     * password would survive as a second, stale way into the account. The screen
     * therefore becomes read-only — enforced here, not only in the view.
     */
    public function isManagedElsewhere(): bool
    {
        return ExternalAuth::manages(auth()->user());
    }

    /**
     * Provider label shown to the visitor ("Accedi con …"), or null.
     */
    public function externalProvider(): ?string
    {
        return ExternalAuth::providerFor(auth()->user());
    }

    public function avatarUrl(): ?string
    {
        return UserAvatar::url(auth()->user());
    }

    public function render(): View
    {
        return view('voodbuilder::livewire.account-settings');
    }

    /**
     * @param  Authenticatable  $user
     */
    protected function updateAvatar(mixed $user): void
    {
        if ($this->isManagedElsewhere()) {
            return;
        }

        if (! $this->avatarsEnabled() || ! $this->avatarUpload instanceof TemporaryUploadedFile) {
            return;
        }

        $validator = Validator::make(
            ['avatarUpload' => $this->avatarUpload],
            ['avatarUpload' => ['required', 'image', 'max:2048']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->messages() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            $this->avatarUpload = null;

            return;
        }

        $disk = (string) config('voodbuilder.account.avatar.disk', 'public');
        $directory = (string) config('voodbuilder.account.avatar.directory', 'avatars');

        if (filled($user->avatar ?? null)) {
            Storage::disk($disk)->delete((string) $user->avatar);
        }

        $path = $this->avatarUpload->store($directory, $disk);

        $user->forceFill(['avatar' => $path])->save();

        $this->avatarUpload = null;

        session()->flash('account_status', __('voodbuilder::account.avatar_saved'));
        $this->dispatch('account-saved');
    }

    /**
     * Fortify's updater when the host app ships it; null keeps the component
     * usable in apps that authenticate without Fortify.
     *
     * @template T of object
     *
     * @param  class-string<T>  $contract
     * @return T|null
     */
    private function fortifyUpdater(string $contract): ?object
    {
        if (! interface_exists($contract) || ! app()->bound($contract)) {
            return null;
        }

        return app($contract);
    }

    private function copyValidationErrors(ValidationException $exception): void
    {
        foreach ($exception->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $this->addError($field, $message);
            }
        }
    }

    /**
     * A managed account has no editable field: report it instead of silently
     * dropping the request, so a stale browser tab cannot pretend it saved.
     */
    private function refuseManagedChange(): void
    {
        $provider = $this->externalProvider();

        $this->addError('account', $provider !== null
            ? __('voodbuilder::account.managed_error', ['provider' => $provider])
            : __('voodbuilder::account.managed_error_generic'));
    }
}
