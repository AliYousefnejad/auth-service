<?php

namespace App\Service\Auth;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginService
{
    /**
     * Attempts allowed for one account from one IP address.
     */
    private const MAX_ATTEMPTS_PER_IP = 5;

    private const IP_DECAY_SECONDS = 300;

    /**
     * Attempts allowed for one account from all IP addresses together.
     */
    private const MAX_ATTEMPTS_PER_ACCOUNT = 100;

    private const ACCOUNT_DECAY_SECONDS = 3600;

    /**
     * Log the user in with an email address or phone number.
     *
     * @throws ValidationException
     */
    public function login(Request $request, string $identifier, #[\SensitiveParameter] string $password, bool $remember): void
    {
        $credentials = $this->identifierCredentials($identifier);
        $accountKey = 'login:'.hash('sha256', implode($credentials));
        $ipKey = $accountKey.':'.$request->ip();

        $this->countAttempt($request, $ipKey, self::MAX_ATTEMPTS_PER_IP, self::IP_DECAY_SECONDS);
        $this->countAttempt($request, $accountKey, self::MAX_ATTEMPTS_PER_ACCOUNT, self::ACCOUNT_DECAY_SECONDS);

        $isBlocked = false;

        $isLoggedIn = Auth::attemptWhen([...$credentials, 'password' => $password], function (User $user) use (&$isBlocked): bool {
            $isBlocked = $user->isBlocked();

            return ! $isBlocked;
        }, $remember);

        if (! $isLoggedIn) {
            throw ValidationException::withMessages(['login' => $isBlocked ? __('auth.blocked') : __('auth.failed')]);
        }

        RateLimiter::clear($ipKey);
        RateLimiter::clear($accountKey);

        $request->session()->regenerate();
    }

    public function logout(Request $request): void
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * @return array{email: string}|array{phone: string}
     */
    private function identifierCredentials(string $identifier): array
    {
        return str_contains($identifier, '@')
            ? ['email' => Str::lower($identifier)]
            : ['phone' => PhoneNumber::normalize($identifier)];
    }

    /**
     * Count before checking the password, so parallel requests cannot pass the limit.
     *
     * @throws ValidationException
     */
    private function countAttempt(Request $request, string $key, int $maxAttempts, int $decaySeconds): void
    {
        $attempts = RateLimiter::hit($key, $decaySeconds);

        if ($attempts <= $maxAttempts) {
            return;
        }

        if ($attempts === $maxAttempts + 1) {
            event(new Lockout($request));
        }

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'login' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]),
        ]);
    }
}
