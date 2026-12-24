<?php

namespace App\Service\Sms;

use App\Enums\OtpPurpose;
use App\Support\PhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Sends codes with the "verify/lookup" method.
 *
 * @see https://kavenegar.com/rest.html
 */
class KavenegarSmsSender implements SmsSender
{
    /**
     * @param  array<string, string|null>  $templates
     */
    public function __construct(
        #[\SensitiveParameter] private ?string $apiKey,
        private array $templates,
    ) {}

    public function sendOtp(string $phone, #[\SensitiveParameter] string $code, OtpPurpose $purpose): void
    {
        $template = $this->templates[$purpose->value] ?? null;

        if (blank($this->apiKey) || blank($template)) {
            throw new SmsException("Kavenegar needs an API key and a template for \"{$purpose->value}\".");
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(10)
                ->post("https://api.kavenegar.com/v1/{$this->apiKey}/verify/lookup.json", [
                    'receptor' => PhoneNumber::toIranianMobile($phone) ?? '00'.ltrim($phone, '+'),
                    'token' => $code,
                    'template' => $template,
                    'type' => 'sms',
                ]);
        } catch (ConnectionException) {
            // The original message contains the URL, and with it the API key.
            throw new SmsException('Kavenegar could not be reached.');
        }

        $status = $response->json('return.status', $response->status());

        if ($status !== 200) {
            throw new SmsException("Kavenegar refused the message with status {$status}.");
        }
    }
}
