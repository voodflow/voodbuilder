<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Voodflow\Voodbuilder\Models\CustomFont;
use Voodflow\Voodbuilder\Support\AdminAuthorization;

/**
 * Authorization policy for Custom Font.
 *
 * Without a registered policy Filament allows every panel user when
 * `shouldCheckPolicyExistence` is true, so Shield toggles on CustomFont
 * had no effect. Mirror SitePage / ChromeLayout.
 */
class CustomFontPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return AdminAuthorization::allows($authUser, 'ViewAny:CustomFont');
    }

    public function view(AuthUser $authUser, CustomFont $customFont): bool
    {
        return AdminAuthorization::allows($authUser, 'View:CustomFont');
    }

    public function create(AuthUser $authUser): bool
    {
        return AdminAuthorization::allows($authUser, 'Create:CustomFont');
    }

    public function update(AuthUser $authUser, CustomFont $customFont): bool
    {
        return AdminAuthorization::allows($authUser, 'Update:CustomFont');
    }

    public function delete(AuthUser $authUser, CustomFont $customFont): bool
    {
        return AdminAuthorization::allows($authUser, 'Delete:CustomFont');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return AdminAuthorization::allows($authUser, 'DeleteAny:CustomFont');
    }

    public function restore(AuthUser $authUser, CustomFont $customFont): bool
    {
        return AdminAuthorization::allows($authUser, 'Restore:CustomFont');
    }

    public function forceDelete(AuthUser $authUser, CustomFont $customFont): bool
    {
        return AdminAuthorization::allows($authUser, 'ForceDelete:CustomFont');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return AdminAuthorization::allows($authUser, 'ForceDeleteAny:CustomFont');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return AdminAuthorization::allows($authUser, 'RestoreAny:CustomFont');
    }

    public function replicate(AuthUser $authUser, CustomFont $customFont): bool
    {
        return AdminAuthorization::allows($authUser, 'Replicate:CustomFont');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return AdminAuthorization::allows($authUser, 'Reorder:CustomFont');
    }
}
