<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Enums\SmsStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sends SMS through the ApiNet gateway (sms.apinet.club) the association already uses.
 */
class ApiNetSmsSender implements SmsSender
{
    /**
     * @param  array{url: string, user_id: string, user_password: string, campaign_type?: string|null, route_id?: string|null, sender?: string|null, ca_bundle?: string|null}  $config
     */
    public function __construct(private readonly array $config) {}

    public function name(): string
    {
        return 'apinet';
    }

    public function send(string $phone, string $message): SmsResult
    {
        $receiver = self::normalizePhone($phone);

        if ($receiver === null) {
            return new SmsResult(SmsStatus::Skipped, 'Invalid Bangladeshi mobile number.');
        }

        $caBundle = $this->config['ca_bundle'] ?? null;

        try {
            $response = Http::withOptions(['verify' => filled($caBundle) ? $caBundle : true])
                ->asForm()
                ->connectTimeout(10)
                ->timeout(30)
                ->post($this->config['url'], array_filter([
                    'sms_receiver' => $receiver,
                    'sms_text' => $message,
                    'campaignType' => $this->config['campaign_type'] ?? 'T',
                    'user_id' => $this->config['user_id'],
                    'user_password' => $this->config['user_password'],
                    'route_id' => $this->config['route_id'] ?? null,
                    'sms_sender' => $this->config['sender'] ?? null,
                ], fn (?string $value): bool => filled($value)));
        } catch (ConnectionException $exception) {
            return new SmsResult(SmsStatus::Failed, 'Could not reach the SMS gateway: '.$exception->getMessage(), receiver: $receiver);
        }

        return new SmsResult(
            status: $response->successful() ? SmsStatus::Sent : SmsStatus::Failed,
            response: Str::limit(trim($response->body()), 1000),
            responseCode: $response->status(),
            receiver: $receiver,
        );
    }

    /**
     * Turn 01712345678, +880 1712-345678 or 0088017... into 8801712345678; null if it is not a Bangladeshi mobile.
     */
    public static function normalizePhone(string $phone): ?string
    {
        $number = (string) preg_replace('/\D+/', '', $phone);

        if (str_starts_with($number, '00880')) {
            $number = substr($number, 2);
        }

        if (preg_match('/^01[3-9]\d{8}$/', $number) === 1) {
            $number = '88'.$number;
        }

        return preg_match('/^8801[3-9]\d{8}$/', $number) === 1 ? $number : null;
    }
}
