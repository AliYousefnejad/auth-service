<?php

namespace App\Service\Auth;

use App\Models\User;
use App\Notifications\PasswordChanged;
use App\Notifications\PasswordResetCode;
use App\Support\PhoneNumber;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordService
{
    private const MAX_REQUESTS = 3;

    private const REQUEST_DECAY_SECONDS = 900;

    private const MAX_CODE_ATTEMPTS = 5;

    private const CODE_LIFETIME_SECONDS = 600;

    public function __construct(private TokenService $tokenService) {}

    /**
     * Send a reset link by email. Unknown addresses are ignored silently.
     *
     * @throws ValidationException
     */
    public function sendResetLink(string $email): void
    {
        $email = Str::lower($email);

        $this->limitRequests($email);

        Password::sendResetLink(['email' => $email]);
    }

    /**
     * Send a reset code by SMS. Unknown numbers are ignored silently.
     *
     * @throws ValidationException
     */
    public function sendResetCode(string $phone): void
    {
        $phone = PhoneNumber::normalize($phone);

        $this->limitRequests($phone);

        $user = User::firstWhere('phone', $phone);

        if ($user === null) {
            return;
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->codeKey($phone), ['user_id' => $user->id, 'hash' => $this->hashCode($code)], self::CODE_LIFETIME_SECONDS);
        RateLimiter::clear($this->codeKey($phone).':attempts');

        $user->notify(new PasswordResetCode($code));
    }

    /**
     * @param  array{email: string, token: string, password: string}  $credentials
     *
     * @throws ValidationException
     */
    public function resetWithLink(#[\SensitiveParameter] array $credentials): void
    {
        $credentials['email'] = Str::lower($credentials['email']);

        $status = Password::reset($credentials, fn (User $user, string $password) => $this->reset($user, $password));

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }
    }

    /**
     * @throws ValidationException
     */
    public function resetWithCode(string $phone, #[\SensitiveParameter] string $code, #[\SensitiveParameter] string $password): void
    {
        $key = $this->codeKey(PhoneNumber::normalize($phone));
        $attempts = RateLimiter::hit($key.':attempts', self::CODE_LIFETIME_SECONDS);
        $entry = Cache::get($key);

        if ($attempts > self::MAX_CODE_ATTEMPTS || $entry === null || ! hash_equals($entry['hash'], $this->hashCode($code))) {
            throw ValidationException::withMessages(['code' => __('passwords.code')]);
        }

        Cache::forget($key);

        $this->reset(User::findOrFail($entry['user_id']), $password);
    }

    /**
     * Save the new password. Every other device is logged out,
     * because sessions store a fingerprint of the old password,
     * and other applications must ask for a new login.
     */
    public function change(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        $this->tokenService->revokeAll($user);

        $user->notify(new PasswordChanged);
    }

    private function reset(User $user, #[\SensitiveParameter] string $password): void
    {
        $this->change($user, $password);

        event(new PasswordReset($user));
    }

    /**
     * Count unknown accounts too, so the limit does not reveal which ones exist.
     *
     * @throws ValidationException
     */
    private function limitRequests(string $identifier): void
    {
        $key = 'password-reset:'.hash('sha256', $identifier);

        if (RateLimiter::hit($key, self::REQUEST_DECAY_SECONDS) > self::MAX_REQUESTS) {
            throw ValidationException::withMessages(['login' => __('passwords.throttled')]);
        }
    }

    private function codeKey(string $phone): string
    {
        return 'password-reset-code:'.hash('sha256', $phone);
    }

    private function hashCode(#[\SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
