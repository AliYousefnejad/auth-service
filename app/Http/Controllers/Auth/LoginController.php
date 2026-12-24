<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Service\Auth\LoginService;

class LoginController extends Controller
{
    protected function __construct(LoginService $loginService) {}

    public function login() {}
}
