<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CodeRequest;
use App\Http\Requests\Auth\PhoneRequest;
use App\Service\Auth\PhoneService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhoneController extends Controller
{
    public const PENDING_KEY = 'pending_phone';

    public function __construct(private PhoneService $phoneService) {}

    public function edit(Request $request): View
    {
        return view('account.phone', [
            'user' => $request->user(),
            'pendingPhone' => $request->session()->get(self::PENDING_KEY),
        ]);
    }

    public function store(PhoneRequest $request): RedirectResponse
    {
        $phone = $request->validated('phone');

        $this->phoneService->requestVerification($request->user(), $phone);
        $request->session()->put(self::PENDING_KEY, $phone);

        return redirect()->route('account.phone')->with('status', 'We sent you a code by SMS.');
    }

    public function verify(CodeRequest $request): RedirectResponse
    {
        $phone = $request->session()->get(self::PENDING_KEY);

        if ($phone === null) {
            return redirect()->route('account.phone');
        }

        $this->phoneService->verify($request->user(), $phone, $request->validated('code'));
        $request->session()->forget(self::PENDING_KEY);

        return redirect()->route('dashboard')->with('status', 'Phone number verified.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::PENDING_KEY);

        return redirect()->route('account.phone');
    }
}
