<?php

use App\Enums\Permission;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:auth')->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:auth')->name('register.store');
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

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->can(Permission::ViewUsers)->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->can(Permission::ViewUsers)->name('users.show');
        Route::put('/users/{user}/roles', [UserRoleController::class, 'update'])
            ->middleware('password.confirm')
            ->name('users.roles.update');
    });
});
