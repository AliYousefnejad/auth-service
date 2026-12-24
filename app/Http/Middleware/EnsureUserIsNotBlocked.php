<?php

namespace App\Http\Middleware;

use App\Service\Auth\LoginService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBlocked
{
    public function __construct(private LoginService $loginService) {}

    /**
     * Log out users who were blocked while they had an open session.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isBlocked()) {
            return $next($request);
        }

        if ($request->hasSession()) {
            $this->loginService->logout($request);
        }

        abort_if($request->is('api/*') || $request->expectsJson(), Response::HTTP_FORBIDDEN, __('auth.blocked'));

        return redirect()->route('login')->withErrors(['login' => __('auth.blocked')]);
    }
}
