<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordWithCodeRequest;
use App\Service\Auth\PasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResetPasswordWithCodeController extends Controller
{
    public function __construct(private PasswordService $passwordService) {}

    public function create(Request $request): View|RedirectResponse
    {
        return $request->session()->has('password_reset_phone')
            ? view('auth.reset-password-code')
            : redirect()->route('password.request');
    }

    public function store(ResetPasswordWithCodeRequest $request): RedirectResponse
    {
        $phone = $request->session()->get('password_reset_phone');

        if ($phone === null) {
            return redirect()->route('password.request');
        }

        $this->passwordService->resetWithCode($phone, $request->validated('code'), $request->validated('password'));
        $request->session()->forget('password_reset_phone');

        return redirect()->route('login')->with('status', __('passwords.reset'));
    }
}
