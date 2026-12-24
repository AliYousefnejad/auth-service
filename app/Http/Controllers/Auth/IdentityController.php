<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\NationalCodeRequest;
use App\Service\Auth\IdentityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IdentityController extends Controller
{
    public function __construct(private IdentityService $identityService) {}

    public function edit(Request $request): View
    {
        return view('account.identity', ['user' => $request->user()]);
    }

    public function store(NationalCodeRequest $request): RedirectResponse
    {
        $this->identityService->verifyNationalCode($request->user(), $request->validated('national_code'));

        return redirect()->route('dashboard')->with('status', 'Your identity was confirmed.');
    }
}
