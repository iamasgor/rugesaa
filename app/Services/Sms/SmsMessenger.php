<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Enums\SmsStatus;
use App\Exceptions\SmsException;
use App\Models\SmsLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Sends an SMS through the configured gateway and records the attempt in sms_logs.
 */
class SmsMessenger
{
    public function __construct(private readonly SmsSender $sender) {}

    /**
     * @param  string  $type  What the SMS is for, e.g. "login_details" or "test".
     * @param  string|null  $logMessage  The text to store instead of $message, e.g. with the password masked.
     *
     * @throws SmsException When the gateway fails, so a queued SMS is retried.
     */
    public function send(string $phone, string $message, string $type, ?User $recipient = null, ?string $logMessage = null): SmsLog
    {
        $result = $this->sender->send($phone, $message);

        $log = new SmsLog([
            'mobile' => substr($result->receiver ?? trim($phone), 0, 20),
            'recipient_name' => $recipient?->name,
            'sms_type' => $type,
            'message' => $logMessage ?? $message,
            'gateway' => $this->sender->name(),
            'status' => $result->status,
            'response_code' => $result->responseCode,
            'response' => $result->response,
            'sent_at' => $result->status === SmsStatus::Sent ? now() : null,
        ]);
        $log->user()->associate($recipient);
        $log->creator()->associate(Auth::user());
        $log->save();

        if ($result->status === SmsStatus::Failed) {
            throw new SmsException('SMS to '.$log->mobile.' failed: '.$result->response);
        }

        return $log;
    }
}
