<?php

namespace App\Service\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegisterService
{
    /**
     * Create the account and log the new user in.
     *
     * @param  array{name: string, email: string, phone?: string|null, password: string}  $attributes
     */
    public function register(Request $request, #[\SensitiveParameter] array $attributes): User
    {
        $user = User::create($attributes);

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        return $user;
    }
}
