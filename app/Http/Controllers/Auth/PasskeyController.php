<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasskeyController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.passkeys', [
            'passkeys' => $request->user()->passkeys()->latest()->get(),
        ]);
    }
}
