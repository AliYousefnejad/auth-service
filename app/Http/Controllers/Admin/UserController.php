<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $email = Str::lower($request->string('email')->trim()->toString());

        return view('admin.users.index', [
            'email' => $email,
            'users' => User::with('roles')
                ->when($email !== '', fn ($query) => $query->where('email', $email))
                ->orderByDesc('id')
                ->cursorPaginate(25)
                ->withQueryString(),
        ]);
    }

    public function show(Request $request, User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->load('roles'),
            'roles' => Role::orderBy('name')->get(),
            'kycReviews' => $user->kycReviews()->with('reviewer')->latest()->latest('id')->limit(10)->get(),
            'loginAttempts' => $request->user()->can(Permission::ViewLoginAttempts)
                ? $user->loginAttempts()->latest()->latest('id')->limit(25)->get()
                : null,
        ]);
    }
}
