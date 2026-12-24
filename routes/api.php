<?php

use App\Http\Controllers\Api\UserInfoController;
use App\Http\Middleware\EnsureUserIsNotBlocked;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:api', EnsureUserIsNotBlocked::class, 'throttle:api'])->group(function () {
    Route::get('/user', [UserInfoController::class, 'show'])->name('api.user');
});
