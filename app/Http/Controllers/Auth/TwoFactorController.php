<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CodeRequest;
use App\Service\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactorService) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $isPending = $user->two_factor_secret !== null && ! $user->hasTwoFactorEnabled();

        return view('account.two-factor', [
            'isEnabled' => $user->hasTwoFactorEnabled(),
            'secret' => $isPending ? $user->two_factor_secret : null,
            'qrCode' => $isPending ? $this->twoFactorService->qrCode($user) : null,
            'remainingRecoveryCodes' => count($user->two_factor_recovery_codes ?? []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->hasTwoFactorEnabled()) {
            $this->twoFactorService->start($request->user());
        }

        return redirect()->route('account.two-factor');
    }

    public function confirm(CodeRequest $request): RedirectResponse
    {
        if ($request->user()->hasTwoFactorEnabled()) {
            return redirect()->route('account.two-factor');
        }

        $recoveryCodes = $this->twoFactorService->confirm($request->user(), $request->validated('code'));

        return redirect()->route('account.two-factor')
            ->with('status', 'Two-factor login is on.')
            ->with('recoveryCodes', $recoveryCodes);
    }

    public function replaceRecoveryCodes(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasTwoFactorEnabled(), 404);

        return redirect()->route('account.two-factor')
            ->with('recoveryCodes', $this->twoFactorService->replaceRecoveryCodes($request->user()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->twoFactorService->disable($request->user());

        return redirect()->route('account.two-factor')->with('status', 'Two-factor login is off.');
    }
}
