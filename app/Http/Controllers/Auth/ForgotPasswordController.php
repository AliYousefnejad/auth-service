<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Service\Auth\PasswordService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function __construct(private PasswordService $passwordService) {}

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * The answer is the same whether or not the account exists.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $login = $request->validated('login');

        if (str_contains($login, '@')) {
            $this->passwordService->sendResetLink($login);

            return back()->with('status', 'If this account exists, we sent it an email with a reset link.');
        }

        $phone = PhoneNumber::normalize($login);

        $this->passwordService->sendResetCode($phone);
        $request->session()->put('password_reset_phone', $phone);

        return redirect()->route('password.code')->with('status', 'If this account exists, we sent it a code by SMS.');
    }
}
