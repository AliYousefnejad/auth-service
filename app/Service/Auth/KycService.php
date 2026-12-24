<?php

namespace App\Service\Auth;

use App\Enums\KycLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class KycService
{
    /**
     * Change the level and keep a record of who decided it and why.
     * Automatic changes have no reviewer.
     */
    public function updateLevel(?User $reviewer, User $user, KycLevel $level, string $note): void
    {
        DB::transaction(function () use ($reviewer, $user, $level, $note) {
            $lockedUser = User::lockForUpdate()->findOrFail($user->id);

            $lockedUser->kycReviews()->create([
                'reviewer_id' => $reviewer?->id,
                'old_level' => $lockedUser->kyc_level,
                'new_level' => $level,
                'note' => $note,
            ]);

            $lockedUser->forceFill(['kyc_level' => $level])->save();
            $user->forceFill(['kyc_level' => $level])->syncOriginalAttribute('kyc_level');
        });
    }

    /**
     * Shahkar confirmed the old number, so the new one must be checked again.
     */
    public function resetAfterPhoneChange(User $user): void
    {
        $user->forceFill(['national_code_verified_at' => null])->save();

        if ($user->kyc_level !== KycLevel::Unverified) {
            $this->updateLevel(null, $user, KycLevel::Unverified, 'Phone number changed.');
        }
    }
}
