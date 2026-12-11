<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\Sms\SmsMessenger;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Delivers notifications that define toSms() to the notifiable's mobile number. A notification may
 * also define smsLogMessage() to hide secrets in the SMS log.
 */
class SmsChannel
{
    public function __construct(private readonly SmsMessenger $messenger) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $phone = method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('sms', $notification) : null;

        if (! is_string($phone) || blank($phone) || ! method_exists($notification, 'toSms')) {
            return;
        }

        $this->messenger->send(
            phone: $phone,
            message: $notification->toSms($notifiable),
            type: Str::snake(class_basename($notification)),
            recipient: $notifiable instanceof User ? $notifiable : null,
            logMessage: method_exists($notification, 'smsLogMessage') ? $notification->smsLogMessage($notifiable) : null,
        );
    }
}
