<?php

namespace App\Service\Auth;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecaptchaVerifier
{
    /**
     * Google's public test secret, which accepts every token.
     */
    public const TEST_SECRET = '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe';

    /**
     * Ask Google whether the token is valid. Any problem counts as a failed check.
     */
    public function verify(#[\SensitiveParameter] string $token): bool
    {
        $secret = config('services.recaptcha.secret_key');

        if (blank($secret) || (app()->isProduction() && $secret === self::TEST_SECRET)) {
            Log::critical('reCAPTCHA has no usable secret key, so every login and registration is rejected.');

            return false;
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(2)
                ->timeout(5)
                ->post(config('services.recaptcha.url').'/api/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }
}
