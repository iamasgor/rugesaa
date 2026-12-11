<?php

namespace App\Contracts;

use App\Services\Sms\SmsResult;

/**
 * Sends a text message to a Bangladeshi mobile number. Implementations report failures
 * in the result instead of throwing, so every attempt can be logged.
 */
interface SmsSender
{
    /**
     * A short name for the gateway, stored with each SMS log.
     */
    public function name(): string;

    public function send(string $phone, string $message): SmsResult;
}
