<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Enums\SmsStatus;
use Illuminate\Support\Facades\Log;

/**
 * Writes text messages to the log instead of sending them; used until the SMS gateway is configured.
 */
class LogSmsSender implements SmsSender
{
    public function name(): string
    {
        return 'log';
    }

    public function send(string $phone, string $message): SmsResult
    {
        Log::info('SMS not sent: the SMS gateway is not enabled', ['phone_last_four' => substr($phone, -4)]);

        return new SmsResult(SmsStatus::Skipped, 'The SMS gateway is not enabled (SMS_ENABLED and credentials in .env).');
    }
}
