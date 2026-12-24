<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Service\Sms\SmsSender;
use Illuminate\Notifications\Notification;

class SmsChannel
{
    public function __construct(private SmsSender $smsSender) {}

    public function send(User $notifiable, Notification $notification): void
    {
        if ($notifiable->phone !== null) {
            $this->smsSender->send($notifiable->phone, $notification->toSms($notifiable));
        }
    }
}
