<?php

namespace App\Service\Auth;

use App\Enums\OtpPurpose;
use App\Models\User;
use App\Notifications\PasswordChanged;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordService
{
    private const MAX_REQUESTS = 3;

    private const REQUEST_DECAY_SECONDS = 900;

    public function __construct(
        private TokenService $tokenService,
        private OtpService $otpService,
    ) {}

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
     * Send a reset code by SMS. Unknown and unverified numbers are ignored silently.
     *
     * @throws ValidationException
     */
    public function sendResetCode(string $phone): void
    {
        $this->otpService->send(OtpPurpose::ResetPassword, $phone, User::withVerifiedPhone($phone)->value('id'), 'login');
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
        $userId = $this->otpService->verify(OtpPurpose::ResetPassword, $phone, $code);

        $this->reset(User::findOrFail($userId), $password);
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
}
