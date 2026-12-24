<?php

namespace App\Service\Auth;

use App\Enums\KycLevel;
use App\Models\User;
use App\Service\Shahkar\ShahkarException;
use App\Service\Shahkar\ShahkarVerifier;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class IdentityService
{
    private const MAX_ATTEMPTS_PER_DAY = 3;

    public function __construct(
        private ShahkarVerifier $shahkarVerifier,
        private KycService $kycService,
    ) {}

    /**
     * Check with Shahkar that the verified phone belongs to the owner of the national code.
     *
     * @throws ValidationException
     */
    public function verifyNationalCode(User $user, #[\SensitiveParameter] string $nationalCode): void
    {
        $mobile = $user->phone_verified_at === null ? null : PhoneNumber::toIranianMobile($user->phone);

        if ($mobile === null) {
            $this->fail('Verify an Iranian mobile number first.');
        }

        $hash = User::hashNationalCode($nationalCode);

        if ($user->national_code_hash !== null && $user->national_code_hash !== $hash) {
            $this->fail('This account was already confirmed with another national code. Please contact support.');
        }

        $key = "shahkar:{$user->id}";

        if (RateLimiter::hit($key, 86400) > self::MAX_ATTEMPTS_PER_DAY) {
            $this->fail('You have tried too often. Please try again tomorrow.');
        }

        try {
            $isMatch = $this->shahkarVerifier->matches($mobile, $nationalCode);
        } catch (ShahkarException $exception) {
            report($exception);
            RateLimiter::decrement($key, 86400);

            $this->fail('The check is not available right now. Please try again later.');
        }

        if (! $isMatch) {
            $this->fail('This national code does not match the owner of your phone number.');
        }

        if (User::where('national_code_hash', $hash)->whereKeyNot($user->id)->exists()) {
            $this->fail('Another account already uses this national code. Please contact support.');
        }

        DB::transaction(function () use ($user, $nationalCode, $hash) {
            $user->forceFill([
                'national_code' => $nationalCode,
                'national_code_hash' => $hash,
                'national_code_verified_at' => now(),
            ])->save();

            if ($user->kyc_level === KycLevel::Unverified) {
                $this->kycService->updateLevel(null, $user, KycLevel::Shahkar, 'Confirmed by Shahkar.');
            }
        });
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['national_code' => $message]);
    }
}
