<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\OAuthClient;
use App\Models\User;
use App\Service\Shahkar\FakeShahkarVerifier;
use App\Service\Shahkar\ShahkarVerifier;
use App\Service\Sms\KavenegarSmsSender;
use App\Service\Sms\LogSmsSender;
use App\Service\Sms\SmsSender;
use Carbon\CarbonInterval;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passkeys\Passkeys;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Passport::$deviceCodeGrantEnabled = false;

        $this->app->bind(SmsSender::class, fn (): SmsSender => match (config('services.sms.driver')) {
            'log' => new LogSmsSender,
            'kavenegar' => new KavenegarSmsSender(
                config('services.sms.kavenegar.api_key'),
                config('services.sms.kavenegar.templates'),
            ),
        });

        $this->app->bind(ShahkarVerifier::class, fn (): ShahkarVerifier => match (config('services.shahkar.driver')) {
            'fake' => new FakeShahkarVerifier(config('services.shahkar.fake_answer')),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }

        Passport::useClientModel(OAuthClient::class);
        Passport::authorizationView('auth.oauth-authorize');
        Passport::tokensExpireIn(CarbonInterval::minutes(15));
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
        Passport::tokensCan([
            'profile' => 'See your name',
            'email' => 'See your email address',
            'phone' => 'See your phone number',
            'kyc' => 'See your identity verification level',
        ]);

        Passkeys::authorizeLoginUsing(fn (Request $request, User $user): bool => ! $user->isBlocked());

        Password::defaults(fn (): Password => Password::min(12)->max(72));

        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(30)->by('auth:'.$request->ip()));
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)->by('api:'.$request->user()?->getAuthIdentifier()));
        RateLimiter::for('oauth-token', fn (Request $request): Limit => Limit::perMinute(600)->by('oauth-token:'.$request->ip()));
        RateLimiter::for('passkeys', fn (Request $request): Limit => Limit::perMinute(30)->by('passkeys:'.$request->ip()));
        RateLimiter::for('phone-verification', fn (Request $request): Limit => Limit::perHour(10)->by('phone:'.$request->user()?->getAuthIdentifier()));
        RateLimiter::for('confirm-password', fn (Request $request): Limit => Limit::perMinute(5)->by('confirm:'.$request->user()?->getAuthIdentifier()));
    }
}
