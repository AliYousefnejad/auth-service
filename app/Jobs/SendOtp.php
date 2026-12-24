<?php

namespace App\Jobs;

use App\Enums\OtpPurpose;
use App\Service\Sms\SmsSender;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendOtp implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $backoff = 5;

    public int $maxExceptions = 3;

    public function __construct(
        public string $phone,
        #[\SensitiveParameter] public string $code,
        public OtpPurpose $purpose,
    ) {}

    /**
     * A late code is useless, because the user has asked for a new one by then.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addMinutes(2);
    }

    public function handle(SmsSender $smsSender): void
    {
        $smsSender->sendOtp($this->phone, $this->code, $this->purpose);
    }
}
