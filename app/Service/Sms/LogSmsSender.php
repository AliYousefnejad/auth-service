<?php

namespace App\Service\Sms;

use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Writes messages to the log during development.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, #[\SensitiveParameter] string $message): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Configure a real SMS provider. The log driver would expose reset codes.');
        }

        Log::info("SMS to {$phone}: {$message}");
    }
}
