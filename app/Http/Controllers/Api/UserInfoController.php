<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserInfoResource;
use Illuminate\Http\Request;

class UserInfoController extends Controller
{
    public function show(Request $request): UserInfoResource
    {
        return new UserInfoResource($request->user());
    }
}
