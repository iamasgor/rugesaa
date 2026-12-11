<?php

namespace App\Services\Sms;

use App\Enums\SmsStatus;

/**
 * What a gateway said about one SMS.
 */
final readonly class SmsResult
{
    public function __construct(
        public SmsStatus $status,
        public string $response,
        public ?int $responseCode = null,
        public ?string $receiver = null,
    ) {}
}
