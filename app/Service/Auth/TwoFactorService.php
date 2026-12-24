<?php

namespace App\Service\Auth;

use App\Enums\LoginMethod;
use App\Models\User;
use App\Notifications\TwoFactorReset;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 900;

    private const RECOVERY_CODE_COUNT = 8;

    public function __construct(private Google2FA $google2fa) {}

    /**
     * Create a secret. It protects the login only after the user has confirmed a first code.
     */
    public function start(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => $this->google2fa->generateSecretKey(32),
            'two_factor_recovery_codes' => null,
            'two_factor_last_step' => 0,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    /**
     * @return list<string> The recovery codes, which are shown only this once
     *
     * @throws ValidationException
     */
    public function confirm(User $user, #[\SensitiveParameter] string $code): array
    {
        $this->countAttempt($user);

        if ($user->two_factor_secret === null || ! $this->isValidAppCode($user, $code)) {
            throw ValidationException::withMessages(['code' => __('auth.two_factor')]);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        RateLimiter::clear($this->limiterKey($user));

        return $this->replaceRecoveryCodes($user);
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_step' => 0,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    /**
     * Turn off two-factor login for a user who lost their phone and recovery codes.
     */
    public function reset(User $actor, User $user): void
    {
        $this->disable($user);

        Log::info('Two-factor login reset.', ['actor_id' => $actor->id, 'user_id' => $user->id]);

        $user->notify(new TwoFactorReset);
    }

    /**
     * @return list<string>
     */
    public function replaceRecoveryCodes(User $user): array
    {
        $codes = Collection::times(self::RECOVERY_CODE_COUNT, fn (): string => Str::lower(Str::random(5).'-'.Str::random(5)))->all();

        $user->forceFill(['two_factor_recovery_codes' => array_map($this->hashRecoveryCode(...), $codes)])->save();

        return $codes;
    }

    /**
     * Check the second step of a login with an app code or a recovery code.
     *
     * @throws ValidationException
     */
    public function verifyLogin(User $user, #[\SensitiveParameter] string $code): void
    {
        $this->countAttempt($user);

        if ($this->isValidAppCode($user, $code) || $this->useRecoveryCode($user, $code)) {
            RateLimiter::clear($this->limiterKey($user));

            return;
        }

        request()->attributes->set('login_method', LoginMethod::TwoFactor);
        event(new Failed('web', $user, []));

        throw ValidationException::withMessages(['code' => __('auth.two_factor')]);
    }

    /**
     * Draw the QR code that authenticator apps scan.
     */
    public function qrCode(User $user): string
    {
        $url = $this->google2fa->getQRCodeUrl(config('app.name'), $user->email, $user->two_factor_secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 2), new SvgImageBackEnd)))->writeString($url);

        return Str::after($svg, "?>\n");
    }

    /**
     * Each code works once. The conditional update also stops two requests with the same code.
     */
    private function isValidAppCode(User $user, #[\SensitiveParameter] string $code): bool
    {
        if (preg_match('/^\d{6}$/D', $code) !== 1) {
            return false;
        }

        $step = $this->google2fa->verifyKeyNewer($user->two_factor_secret, $code, $user->two_factor_last_step);

        return is_int($step) && User::whereKey($user->id)
            ->where('two_factor_last_step', '<', $step)
            ->update(['two_factor_last_step' => $step]) === 1;
    }

    private function useRecoveryCode(User $user, #[\SensitiveParameter] string $code): bool
    {
        return DB::transaction(function () use ($user, $code): bool {
            $lockedUser = User::lockForUpdate()->findOrFail($user->id);
            $hashes = $lockedUser->two_factor_recovery_codes ?? [];
            $remaining = array_values(array_diff($hashes, [$this->hashRecoveryCode($code)]));

            if (count($remaining) === count($hashes)) {
                return false;
            }

            return $lockedUser->forceFill(['two_factor_recovery_codes' => $remaining])->save();
        });
    }

    /**
     * Count per user, so a thief who knows the password cannot restart the login to get more tries.
     *
     * @throws ValidationException
     */
    private function countAttempt(User $user): void
    {
        if (RateLimiter::hit($this->limiterKey($user), self::DECAY_SECONDS) > self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages(['code' => __('auth.throttle', [
                'seconds' => RateLimiter::availableIn($this->limiterKey($user)),
            ])]);
        }
    }

    private function limiterKey(User $user): string
    {
        return "two-factor:{$user->id}";
    }

    private function hashRecoveryCode(#[\SensitiveParameter] string $code): string
    {
        return hash('sha256', Str::lower(trim($code)));
    }
}
