<?php

namespace App\Service\Auth;

use App\Enums\LoginMethod;
use App\Enums\SocialProvider;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Two\User as ProviderUser;

class SocialLoginService
{
    public function __construct(private LoginService $loginService) {}

    /**
     * Log in with a connected account, or create a new user.
     *
     * @return bool Whether the user is logged in now, or false when the second step is needed
     *
     * @throws ValidationException
     */
    public function login(Request $request, SocialProvider $provider, ProviderUser $providerUser): bool
    {
        $user = $this->findAccount($provider, $providerUser)?->user ?? $this->register($provider, $providerUser);

        return $this->loginService->complete($request, $user, LoginMethod::from($provider->value));
    }

    /**
     * Connect the provider to a user who is already logged in.
     *
     * @throws ValidationException
     */
    public function connect(User $user, SocialProvider $provider, ProviderUser $providerUser): void
    {
        $account = $this->findAccount($provider, $providerUser);

        if ($account !== null && $account->user_id !== $user->id) {
            throw ValidationException::withMessages(['social' => "This {$provider->label()} account belongs to another user."]);
        }

        $user->socialAccounts()->updateOrCreate(['provider' => $provider], ['provider_id' => $providerUser->getId()]);
    }

    /**
     * @throws ValidationException
     */
    public function disconnect(User $user, SocialProvider $provider): void
    {
        if ($user->password === null && ! $user->hasPasskeysEnabled()) {
            throw ValidationException::withMessages(['social' => 'Set a password first, or you could not log in anymore.']);
        }

        $user->socialAccounts()->where('provider', $provider)->delete();
    }

    /**
     * An existing user is never connected by email alone. Otherwise, someone could register
     * with an address they do not own and wait for its real owner to log in.
     *
     * @throws ValidationException
     */
    private function register(SocialProvider $provider, ProviderUser $providerUser): User
    {
        $email = Str::lower($providerUser->getEmail() ?? '');

        if ($email === '' || ! $this->hasVerifiedEmail($provider, $providerUser)) {
            throw ValidationException::withMessages(['login' => "Your {$provider->label()} account has no verified email address."]);
        }

        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'login' => "An account with this email already exists. Log in with your password, then connect {$provider->label()} on your account page.",
            ]);
        }

        $user = DB::transaction(function () use ($provider, $providerUser, $email): User {
            $user = new User([
                'name' => $providerUser->getName() ?? $providerUser->getNickname() ?? $email,
                'email' => $email,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->socialAccounts()->create(['provider' => $provider, 'provider_id' => $providerUser->getId()]);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }

    /**
     * Socialite only returns verified email addresses from GitHub. Google reports it separately.
     */
    private function hasVerifiedEmail(SocialProvider $provider, ProviderUser $providerUser): bool
    {
        return match ($provider) {
            SocialProvider::Google => ($providerUser->getRaw()['email_verified'] ?? false) === true,
            SocialProvider::GitHub => true,
        };
    }

    private function findAccount(SocialProvider $provider, ProviderUser $providerUser): ?SocialAccount
    {
        return SocialAccount::with('user')->firstWhere(['provider' => $provider, 'provider_id' => $providerUser->getId()]);
    }
}
