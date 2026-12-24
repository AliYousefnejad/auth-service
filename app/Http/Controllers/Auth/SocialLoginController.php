<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SocialProvider;
use App\Http\Controllers\Controller;
use App\Service\Auth\SocialLoginService;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class SocialLoginController extends Controller
{
    private const CONNECT_KEY = 'social_connect_user_id';

    public function __construct(private SocialLoginService $socialLoginService) {}

    public function redirect(Request $request, SocialProvider $provider): SymfonyRedirectResponse
    {
        abort_unless($provider->isConfigured(), 404);

        $request->session()->forget(self::CONNECT_KEY);

        return Socialite::driver($provider->value)->redirect();
    }

    public function connect(Request $request, SocialProvider $provider): SymfonyRedirectResponse
    {
        abort_unless($provider->isConfigured(), 404);

        $request->session()->put(self::CONNECT_KEY, $request->user()->id);

        return Socialite::driver($provider->value)->redirect();
    }

    public function callback(Request $request, SocialProvider $provider): RedirectResponse
    {
        abort_unless($provider->isConfigured(), 404);

        $connectUserId = $request->session()->pull(self::CONNECT_KEY);
        $user = $request->user();

        if ($user !== null && $connectUserId !== $user->id) {
            return redirect()->route('dashboard');
        }

        $errorRoute = $user === null ? 'login' : 'dashboard';
        $errorField = $user === null ? 'login' : 'social';

        if ($request->has('error')) {
            return redirect()->route($errorRoute)->withErrors([$errorField => "{$provider->label()} login was cancelled."]);
        }

        try {
            $providerUser = Socialite::driver($provider->value)->user();

            if ($user === null) {
                return $this->socialLoginService->login($request, $provider, $providerUser)
                    ? redirect()->intended(route('dashboard'))
                    : redirect()->route('login.two-factor');
            }

            $this->socialLoginService->connect($user, $provider, $providerUser);

            return redirect()->route('dashboard')->with('status', "{$provider->label()} connected.");
        } catch (InvalidStateException|GuzzleException $exception) {
            if ($exception instanceof GuzzleException) {
                report($exception);
            }

            return redirect()->route($errorRoute)->withErrors([$errorField => "{$provider->label()} login failed. Please try again."]);
        } catch (ValidationException $exception) {
            return redirect()->route($errorRoute)->withErrors($exception->errors());
        }
    }

    public function destroy(Request $request, SocialProvider $provider): RedirectResponse
    {
        $this->socialLoginService->disconnect($request->user(), $provider);

        return redirect()->route('dashboard')->with('status', "{$provider->label()} disconnected.");
    }
}
