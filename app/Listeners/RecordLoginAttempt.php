<?php

namespace App\Listeners;

use App\Enums\LoginMethod;
use App\Enums\LoginStatus;
use App\Models\LoginAttempt;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Laravel discovers these methods automatically from their event type hints.
 */
class RecordLoginAttempt
{
    public function handleLogin(Login $event): void
    {
        $request = request();

        $method = match (true) {
            Auth::viaRemember() => LoginMethod::RememberMe,
            $request->routeIs('passkey.login') => LoginMethod::Passkey,
            default => $this->methodFrom($request),
        };

        $this->record($request, LoginStatus::Succeeded, $method, $event->user->getAuthIdentifier());
    }

    public function handleFailed(Failed $event): void
    {
        $this->record(request(), LoginStatus::Failed, $this->methodFrom(request()), $event->user?->getAuthIdentifier());
    }

    public function handleLockout(Lockout $event): void
    {
        $this->record($event->request, LoginStatus::Blocked, LoginMethod::Password);
    }

    /**
     * The login services note the method on the global request, because form requests are copies of it.
     */
    private function methodFrom(Request $request): LoginMethod
    {
        return $request->attributes->get('login_method', LoginMethod::Password);
    }

    private function record(Request $request, LoginStatus $status, LoginMethod $method, int|string|null $userId = null): void
    {
        LoginAttempt::create([
            'user_id' => $userId,
            'method' => $method,
            'status' => $status,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit(mb_scrub($request->userAgent() ?? '', 'UTF-8'), 512, ''),
        ]);
    }
}
