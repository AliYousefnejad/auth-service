<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginMethod;
use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OtpLoginRequest;
use App\Http\Requests\Auth\OtpLoginVerifyRequest;
use App\Models\User;
use App\Service\Auth\LoginService;
use App\Service\Auth\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OtpLoginController extends Controller
{
    private const PHONE_KEY = 'otp_login_phone';

    public function __construct(
        private OtpService $otpService,
        private LoginService $loginService,
    ) {}

    public function create(): View
    {
        return view('auth.login-code');
    }

    /**
     * The answer is the same whether or not the account exists.
     */
    public function send(OtpLoginRequest $request): RedirectResponse
    {
        $phone = $request->validated('phone');

        $this->otpService->send(OtpPurpose::Login, $phone, User::withVerifiedPhone($phone)->value('id'));
        $request->session()->put(self::PHONE_KEY, $phone);

        return redirect()->route('login.code.verify')->with('status', 'If this number has an account, we sent it a code.');
    }

    public function edit(Request $request): View|RedirectResponse
    {
        return $request->session()->has(self::PHONE_KEY)
            ? view('auth.login-code-verify')
            : redirect()->route('login.code');
    }

    public function store(OtpLoginVerifyRequest $request): RedirectResponse
    {
        $phone = $request->session()->get(self::PHONE_KEY);

        if ($phone === null) {
            return redirect()->route('login.code');
        }

        $userId = $this->otpService->verify(OtpPurpose::Login, $phone, $request->validated('code'));
        $request->session()->forget(self::PHONE_KEY);

        return $this->loginService->complete($request, User::findOrFail($userId), LoginMethod::Otp, $request->boolean('remember'))
            ? redirect()->intended(route('dashboard'))
            : redirect()->route('login.two-factor');
    }
}
