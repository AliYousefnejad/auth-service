<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorLoginRequest;
use App\Service\Auth\LoginService;
use App\Service\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorLoginController extends Controller
{
    public function __construct(
        private LoginService $loginService,
        private TwoFactorService $twoFactorService,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        return $this->loginService->challengedUser($request) === null
            ? redirect()->route('login')
            : view('auth.two-factor');
    }

    public function store(TwoFactorLoginRequest $request): RedirectResponse
    {
        $user = $this->loginService->challengedUser($request);

        if ($user === null) {
            return redirect()->route('login')->withErrors(['login' => 'This login took too long. Please start again.']);
        }

        $this->twoFactorService->verifyLogin($user, $request->validated('code'));
        $this->loginService->completeChallenge($request, $user);

        return redirect()->intended(route('dashboard'));
    }
}
