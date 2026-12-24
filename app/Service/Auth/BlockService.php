<?php

namespace App\Service\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BlockService
{
    public function __construct(private TokenService $tokenService) {}

    /**
     * Block the user. Their open sessions end on the next request,
     * and other applications lose access.
     */
    public function block(User $actor, User $user): void
    {
        $user->forceFill([
            'blocked_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();

        $this->tokenService->revokeAll($user);

        Log::info('User blocked.', ['actor_id' => $actor->id, 'user_id' => $user->id]);
    }

    public function unblock(User $actor, User $user): void
    {
        $user->forceFill(['blocked_at' => null])->save();

        Log::info('User unblocked.', ['actor_id' => $actor->id, 'user_id' => $user->id]);
    }
}
