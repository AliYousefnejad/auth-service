<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Service\Auth\PasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ChangePasswordController extends Controller
{
    public function __construct(private PasswordService $passwordService) {}

    public function edit(): View
    {
        return view('account.password');
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $this->passwordService->change($request->user(), $request->validated('password'));

        return redirect()->route('dashboard')->with('status', 'Password changed. Your other devices were logged out.');
    }
}
