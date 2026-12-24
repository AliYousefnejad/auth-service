<?php

use App\Enums\Permission;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\UserBlockController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserKycController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\ResetPasswordWithCodeController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('dashboard');
});

Route::get('/session', [SessionController::class, 'show'])->name('session.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:auth')->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:auth')->name('register.store');

    Route::get('/auth/{provider}/redirect', [SocialLoginController::class, 'redirect'])->name('social.redirect');
});

Route::get('/auth/{provider}/callback', [SocialLoginController::class, 'callback'])->middleware('throttle:auth')->name('social.callback');

Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
Route::get('/reset-password-code', [ResetPasswordWithCodeController::class, 'create'])->name('password.code');

Route::middleware('throttle:auth')->group(function () {
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
    Route::post('/reset-password-code', [ResetPasswordWithCodeController::class, 'store'])->name('password.code.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/confirm-password', [ConfirmPasswordController::class, 'create'])->name('password.confirm');
    Route::post('/confirm-password', [ConfirmPasswordController::class, 'store'])
        ->middleware('throttle:confirm-password')
        ->name('password.confirm.store');

    Route::get('/dashboard', [AccountController::class, 'show'])->name('dashboard');
    Route::get('/account/passkeys', [PasskeyController::class, 'index'])
        ->middleware('password.confirm')
        ->name('account.passkeys');
    Route::middleware('password.confirm')->group(function () {
        Route::get('/account/social/{provider}/connect', [SocialLoginController::class, 'connect'])->name('social.connect');
        Route::delete('/account/social/{provider}', [SocialLoginController::class, 'destroy'])->name('social.destroy');
    });
    Route::get('/account/password', [ChangePasswordController::class, 'edit'])->name('account.password');
    Route::put('/account/password', [ChangePasswordController::class, 'update'])
        ->middleware('throttle:confirm-password')
        ->name('account.password.update');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->can(Permission::ViewUsers)->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->can(Permission::ViewUsers)->name('users.show');
        Route::put('/users/{user}/roles', [UserRoleController::class, 'update'])
            ->middleware('password.confirm')
            ->name('users.roles.update');
        Route::put('/users/{user}/kyc', [UserKycController::class, 'update'])->name('users.kyc.update');
        Route::post('/users/{user}/block', [UserBlockController::class, 'store'])->can('block', 'user')->name('users.block');
        Route::delete('/users/{user}/block', [UserBlockController::class, 'destroy'])->can('block', 'user')->name('users.unblock');
    });
});
