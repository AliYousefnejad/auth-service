<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

class UserPolicy
{
    /**
     * Nobody can change their own roles, so an admin cannot lock themselves out.
     */
    public function updateRoles(User $actor, User $user): bool
    {
        return $actor->hasPermission(Permission::AssignRoles) && ! $actor->is($user);
    }

    /**
     * Nobody can block themselves or someone with more access.
     */
    public function block(User $actor, User $user): bool
    {
        return $actor->hasPermission(Permission::BlockUsers)
            && ! $actor->is($user)
            && $actor->holdsPermissionsOf($user);
    }

    /**
     * Two-factor login protects the account from others, so this has the same limits as blocking.
     */
    public function resetTwoFactor(User $actor, User $user): bool
    {
        return $actor->hasPermission(Permission::ResetTwoFactor)
            && ! $actor->is($user)
            && $actor->holdsPermissionsOf($user);
    }

    /**
     * Nobody can review their own identity.
     */
    public function updateKyc(User $actor, User $user): bool
    {
        return $actor->hasPermission(Permission::UpdateKyc) && ! $actor->is($user);
    }
}
