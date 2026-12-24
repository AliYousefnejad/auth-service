<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Service\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserTwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactorService) {}

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->hasTwoFactorEnabled()) {
            $this->twoFactorService->reset($request->user(), $user);
        }

        return redirect()->route('admin.users.show', $user)->with('status', 'Two-factor login is off for this user.');
    }
}
