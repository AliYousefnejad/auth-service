<?php

namespace App\Service\Auth;

use App\Enums\OtpPurpose;
use App\Jobs\SendOtp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public const LIFETIME_SECONDS = 300;

    private const MAX_SENDS = 3;

    private const SEND_DECAY_SECONDS = 900;

    private const MAX_SENDS_PER_DAY = 10;

    private const MAX_ATTEMPTS = 5;

    /**
     * Send a code for this user to the phone. Without a user nothing is sent, but the limits
     * still count, so the answer does not reveal which numbers have an account.
     *
     * @throws ValidationException
     */
    public function send(OtpPurpose $purpose, string $phone, ?int $userId, string $errorField = 'phone'): void
    {
        $this->limitSends($phone, $errorField);

        if ($userId === null) {
            return;
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
        $key = $this->key($purpose, $phone);

        Cache::put($key, ['user_id' => $userId, 'hash' => $this->hash($code)], self::LIFETIME_SECONDS);
        RateLimiter::clear($key.':attempts');

        SendOtp::dispatch($phone, $code, $purpose);
    }

    /**
     * Check a code and return the user it was sent for. Each code works once.
     *
     * @throws ValidationException
     */
    public function verify(OtpPurpose $purpose, string $phone, #[\SensitiveParameter] string $code): int
    {
        $key = $this->key($purpose, $phone);
        $attempts = RateLimiter::hit($key.':attempts', self::LIFETIME_SECONDS);
        $entry = Cache::get($key);

        if ($attempts > self::MAX_ATTEMPTS || $entry === null || ! hash_equals($entry['hash'], $this->hash($code))) {
            throw ValidationException::withMessages(['code' => __('auth.code')]);
        }

        Cache::forget($key);

        return $entry['user_id'];
    }

    /**
     * @throws ValidationException
     */
    private function limitSends(string $phone, string $errorField): void
    {
        $key = 'otp-sends:'.hash('sha256', $phone);

        if (RateLimiter::hit($key, self::SEND_DECAY_SECONDS) > self::MAX_SENDS
            || RateLimiter::hit($key.':day', 86400) > self::MAX_SENDS_PER_DAY) {
            throw ValidationException::withMessages([$errorField => __('auth.code_limit')]);
        }
    }

    private function key(OtpPurpose $purpose, string $phone): string
    {
        return "otp:{$purpose->value}:".hash('sha256', $phone);
    }

    private function hash(#[\SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
