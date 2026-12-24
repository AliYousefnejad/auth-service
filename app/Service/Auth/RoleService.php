<?php

namespace App\Service\Auth;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RoleService
{
    /**
     * Replace the roles of a user. The actor can only add or remove roles
     * whose permissions they hold too, so nobody can raise their own access.
     *
     * @param  list<int>  $roleIds
     *
     * @throws AuthorizationException
     */
    public function updateRoles(User $actor, User $user, array $roleIds): void
    {
        DB::transaction(function () use ($actor, $user, $roleIds) {
            $currentIds = $user->roles()->pluck('roles.id')->all();
            $addedIds = array_values(array_diff($roleIds, $currentIds));
            $removedIds = array_values(array_diff($currentIds, $roleIds));

            Role::findMany([...$addedIds, ...$removedIds])
                ->each(fn (Role $role) => $this->ensureActorHolds($actor, $role));

            $user->roles()->attach($addedIds);
            $user->roles()->detach($removedIds);

            Log::info('User roles changed.', [
                'actor_id' => $actor->id,
                'user_id' => $user->id,
                'added_role_ids' => $addedIds,
                'removed_role_ids' => $removedIds,
            ]);
        });
    }

    /**
     * @throws AuthorizationException
     */
    private function ensureActorHolds(User $actor, Role $role): void
    {
        foreach (Permission::cases() as $permission) {
            if ($role->hasPermission($permission) && ! $actor->hasPermission($permission)) {
                throw new AuthorizationException("You cannot change the {$role->name} role, because it has more access than you.");
            }
        }
    }
}
