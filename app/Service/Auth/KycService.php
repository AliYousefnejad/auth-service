<?php

namespace App\Service\Auth;

use App\Enums\KycLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class KycService
{
    /**
     * Change the level and keep a record of who decided it and why.
     */
    public function updateLevel(User $reviewer, User $user, KycLevel $level, string $note): void
    {
        DB::transaction(function () use ($reviewer, $user, $level, $note) {
            $lockedUser = User::lockForUpdate()->findOrFail($user->id);

            $lockedUser->kycReviews()->create([
                'reviewer_id' => $reviewer->id,
                'old_level' => $lockedUser->kyc_level,
                'new_level' => $level,
                'note' => $note,
            ]);

            $lockedUser->forceFill(['kyc_level' => $level])->save();
        });
    }
}
