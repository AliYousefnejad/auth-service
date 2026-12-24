<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PasswordResetCode extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(#[\SensitiveParameter] public string $code) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return [SmsChannel::class];
    }

    public function toSms(User $notifiable): string
    {
        return config('app.name').": your password reset code is {$this->code}. It expires in 10 minutes. Never share it.";
    }
}
