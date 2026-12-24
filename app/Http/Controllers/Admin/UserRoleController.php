<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRolesRequest;
use App\Models\User;
use App\Service\Auth\RoleService;
use Illuminate\Http\RedirectResponse;

class UserRoleController extends Controller
{
    public function __construct(private RoleService $roleService) {}

    public function update(UpdateUserRolesRequest $request, User $user): RedirectResponse
    {
        $this->roleService->updateRoles($request->user(), $user, $request->roleIds());

        return redirect()->route('admin.users.show', $user)->with('status', 'Roles saved.');
    }
}
