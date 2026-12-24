<?php

namespace App\Service\Auth;

use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LoginService
{
    public function getUser(LoginRequest $request)
    {
        $user = DB::find($request->id)->with($request->phone)->orWith($request->email);

        return $user;
    }

    public function login(LoginRequest $request)
    {
        if ($this->getUser($request) == Auth::user()) {
            return 'logged in';
        }

return 'unAuthorized';
    }
}
