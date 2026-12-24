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
}
