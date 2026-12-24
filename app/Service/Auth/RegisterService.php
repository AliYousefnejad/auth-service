<?php

namespace App\Service\Auth;

use App\Enums\LoginMethod;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegisterService
{
    /**
     * Create the account and log the new user in.
     *
     * @param  array{name: string, email: string, password: string}  $attributes
     */
    public function register(Request $request, #[\SensitiveParameter] array $attributes): User
    {
        $user = User::create($attributes);

        event(new Registered($user));

        request()->attributes->set('login_method', LoginMethod::Registration);

        Auth::login($user);

        $request->session()->regenerate();

        return $user;
    }
}
