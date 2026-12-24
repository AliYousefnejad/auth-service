<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Service\Auth\LoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private LoginService $loginService) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $isLoggedIn = $this->loginService->login(
            $request,
            $request->validated('login'),
            $request->validated('password'),
            $request->boolean('remember'),
        );

        return $isLoggedIn
            ? redirect()->intended(route('dashboard'))
            : redirect()->route('login.two-factor');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->loginService->logout($request);

        return redirect()->route('login');
    }
}
