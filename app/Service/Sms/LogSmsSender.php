<?php

namespace App\Service\Sms;

use App\Enums\OtpPurpose;
use Illuminate\Support\Facades\Log;

/**
 * Writes codes to the log during development.
 */
class LogSmsSender implements SmsSender
{
    public function sendOtp(string $phone, #[\SensitiveParameter] string $code, OtpPurpose $purpose): void
    {
        if (app()->isProduction()) {
            throw new SmsException('Set SMS_DRIVER to a real provider. The log driver would expose the codes.');
        }

        Log::info("SMS to {$phone} ({$purpose->value}): your code is {$code}");
    }
}
