<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Service\Auth\PhoneService;
use App\Service\Auth\RegisterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        private RegisterService $registerService,
        private PhoneService $phoneService,
    ) {}

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = $this->registerService->register($request, $request->safe()->only(['name', 'email', 'password']));

        $phone = $request->validated('phone');

        if ($phone === null) {
            return redirect()->route('dashboard');
        }

        $request->session()->put(PhoneController::PENDING_KEY, $phone);

        try {
            $this->phoneService->requestVerification($user, $phone);
        } catch (ValidationException $exception) {
            return redirect()->route('account.phone')->withErrors($exception->errors());
        }

        return redirect()->route('account.phone')->with('status', 'We sent you a code by SMS.');
    }
}
