<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.show', [
            'user' => $request->user(),
            'passkeyCount' => $request->user()->passkeys()->count(),
            'connectedProviders' => $request->user()->socialAccounts()->pluck('provider'),
            'loginAttempts' => $request->user()->loginAttempts()->latest()->latest('id')->limit(10)->get(),
        ]);
    }
}
