<?php

namespace App\Service\Sms;

use App\Enums\OtpPurpose;

interface SmsSender
{
    /**
     * @throws SmsException
     */
    public function sendOtp(string $phone, #[\SensitiveParameter] string $code, OtpPurpose $purpose): void;
}
