<?php

namespace App\Service\Auth;

use App\Enums\LoginMethod;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Auth\Events\Failed;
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

    private const CHALLENGE_KEY = 'two_factor_login';

    private const CHALLENGE_LIFETIME_SECONDS = 600;

    /**
     * Log the user in with an email address or phone number.
     *
     * @return bool Whether the user is logged in now, or false when the second step is needed
     *
     * @throws ValidationException
     */
    public function login(Request $request, string $identifier, #[\SensitiveParameter] string $password, bool $remember): bool
    {
        $credentials = $this->identifierCredentials($identifier);
        $accountKey = 'login:'.hash('sha256', implode($credentials));
        $ipKey = $accountKey.':'.$request->ip();

        $this->countAttempt($request, $ipKey, self::MAX_ATTEMPTS_PER_IP, self::IP_DECAY_SECONDS);
        $this->countAttempt($request, $accountKey, self::MAX_ATTEMPTS_PER_ACCOUNT, self::ACCOUNT_DECAY_SECONDS);

        $credentials['password'] = $password;

        if (! Auth::validate($credentials)) {
            event(new Failed('web', Auth::getLastAttempted(), $credentials));

            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        /** @var User $user */
        $user = Auth::getLastAttempted();

        Auth::getProvider()->rehashPasswordIfRequired($user, $credentials);

        RateLimiter::clear($ipKey);
        RateLimiter::clear($accountKey);

        return $this->complete($request, $user, LoginMethod::Password, $remember);
    }

    /**
     * Finish a login after the user proved who they are. With two-factor
     * login enabled, this only remembers the user for the second step.
     *
     * @return bool Whether the user is logged in now
     *
     * @throws ValidationException
     */
    public function complete(Request $request, User $user, LoginMethod $method, bool $remember = false): bool
    {
        $this->ensureNotBlocked($user);

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            $request->session()->put(self::CHALLENGE_KEY, [
                'user_id' => $user->id,
                'method' => $method->value,
                'remember' => $remember,
                'expires_at' => now()->addSeconds(self::CHALLENGE_LIFETIME_SECONDS)->getTimestamp(),
            ]);

            return false;
        }

        $this->startSession($request, $user, $method, $remember);

        return true;
    }

    public function challengedUser(Request $request): ?User
    {
        $challenge = $request->session()->get(self::CHALLENGE_KEY);

        return $challenge === null || $challenge['expires_at'] < now()->getTimestamp()
            ? null
            : User::find($challenge['user_id']);
    }

    /**
     * Finish a login after the second step.
     *
     * @throws ValidationException
     */
    public function completeChallenge(Request $request, User $user): void
    {
        $this->ensureNotBlocked($user);

        $challenge = $request->session()->pull(self::CHALLENGE_KEY);

        $this->startSession($request, $user, LoginMethod::from($challenge['method']), $challenge['remember']);
    }

    public function logout(Request $request): void
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function startSession(Request $request, User $user, LoginMethod $method, bool $remember): void
    {
        request()->attributes->set('login_method', $method);

        Auth::login($user, $remember);

        $request->session()->regenerate();
    }

    /**
     * @throws ValidationException
     */
    private function ensureNotBlocked(User $user): void
    {
        if ($user->isBlocked()) {
            throw ValidationException::withMessages(['login' => __('auth.blocked')]);
        }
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
