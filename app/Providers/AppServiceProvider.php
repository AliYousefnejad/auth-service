<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }

        Password::defaults(fn (): Password => Password::min(12)->max(72));

        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(30)->by('auth:'.$request->ip()));
        RateLimiter::for('passkeys', fn (Request $request): Limit => Limit::perMinute(30)->by('passkeys:'.$request->ip()));
        RateLimiter::for('confirm-password', fn (Request $request): Limit => Limit::perMinute(5)->by('confirm:'.$request->user()?->getAuthIdentifier()));
    }
}
