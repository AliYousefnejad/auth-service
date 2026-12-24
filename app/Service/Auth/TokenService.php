<?php

namespace App\Service\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;

class TokenService
{
    /**
     * End the access that other applications have to this account.
     */
    public function revokeAll(User $user): void
    {
        DB::transaction(function () use ($user) {
            Passport::authCode()->newQuery()->where('user_id', $user->id)->update(['revoked' => true]);
            Passport::refreshToken()->newQuery()
                ->whereIn('access_token_id', Passport::token()->newQuery()->select('id')->where('user_id', $user->id))
                ->update(['revoked' => true]);
            Passport::token()->newQuery()->where('user_id', $user->id)->update(['revoked' => true]);
        });
    }
}
