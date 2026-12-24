<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Service\Auth\BlockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserBlockController extends Controller
{
    public function __construct(private BlockService $blockService) {}

    public function store(Request $request, User $user): RedirectResponse
    {
        $this->blockService->block($request->user(), $user);

        return redirect()->route('admin.users.show', $user)->with('status', 'User blocked.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->blockService->unblock($request->user(), $user);

        return redirect()->route('admin.users.show', $user)->with('status', 'User unblocked.');
    }
}
