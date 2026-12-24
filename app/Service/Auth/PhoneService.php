<?php

namespace App\Service\Auth;

use App\Enums\OtpPurpose;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PhoneService
{
    public function __construct(
        private OtpService $otpService,
        private KycService $kycService,
    ) {}

    /**
     * Send a code to a number that the user wants to add. It is saved only after the check.
     *
     * @throws ValidationException
     */
    public function requestVerification(User $user, string $phone): void
    {
        $this->ensureNotTaken($user, $phone);

        $this->otpService->send(OtpPurpose::VerifyPhone, $phone, $user->id);
    }

    /**
     * @throws ValidationException
     */
    public function verify(User $user, string $phone, #[\SensitiveParameter] string $code): void
    {
        if ($this->otpService->verify(OtpPurpose::VerifyPhone, $phone, $code) !== $user->id) {
            throw ValidationException::withMessages(['code' => __('auth.code')]);
        }

        $this->ensureNotTaken($user, $phone);

        DB::transaction(function () use ($user, $phone) {
            User::where('phone', $phone)->whereNull('phone_verified_at')->whereKeyNot($user->id)->update(['phone' => null]);

            $hasNewPhone = $user->phone !== $phone;

            $user->forceFill(['phone' => $phone, 'phone_verified_at' => now()])->save();

            if ($hasNewPhone) {
                $this->kycService->resetAfterPhoneChange($user);
            }
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureNotTaken(User $user, string $phone): void
    {
        if (User::withVerifiedPhone($phone)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['phone' => 'This phone number belongs to another account.']);
        }
    }
}
