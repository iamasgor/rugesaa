<?php

namespace App\Services;

use App\Contracts\Payable;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * PayStation payment gateway (https://paystation.com.bd/documentation), the same account the
 * association's DMS uses. The payment's tran_id is PayStation's invoice number. A callback is
 * never trusted on its own: the result is always checked with the transaction-status API.
 */
class PayStationGateway
{
    public function __construct(
        private readonly ?string $merchantId,
        private readonly ?string $password,
        private readonly bool $sandbox,
        private readonly bool $payWithCharge = false,
        private readonly string $sandboxUrl = 'https://sandbox.paystation.com.bd',
        private readonly string $liveUrl = 'https://api.paystation.com.bd',
    ) {}

    /**
     * Create a pending payment and open a PayStation checkout for it.
     * Visitors without an account (donors) pass their details as $customer instead of a user.
     *
     * @param  array{name?: string, email?: string, phone?: string}  $customer  Overrides the user's own details.
     * @return string The PayStation page the customer is sent to.
     *
     * @throws PaymentGatewayException
     */
    public function initiate(Payable&Model $payable, ?User $user, array $customer = []): string
    {
        $payment = new Payment([
            'amount' => $payable->paymentAmount(),
            'currency' => 'BDT',
            'tran_id' => $payable->paymentInvoicePrefix().now()->format('ymdHis').Str::upper(Str::random(5)),
            'status' => PaymentStatus::Pending,
        ]);
        $payment->user()->associate($user);
        $payment->payable()->associate($payable);
        $payment->save();

        $this->ensureConfigured($payment);

        $user?->loadMissing('profile');

        try {
            $response = Http::asForm()->timeout(30)->post($this->baseUrl().'/initiate-payment', [
                'merchantId' => $this->merchantId,
                'password' => $this->password,
                'invoice_number' => $payment->tran_id,
                'currency' => $payment->currency,
                'payment_amount' => $payment->amount,
                'pay_with_charge' => $this->payWithCharge ? 1 : 0,
                'reference' => Str::limit($payable->paymentCategory().' #'.$payable->getKey(), 50, ''),
                'cust_name' => $customer['name'] ?? $user->name ?? 'Donor',
                'cust_phone' => $customer['phone'] ?? $user?->profile->phone ?? 'N/A',
                'cust_email' => $customer['email'] ?? $user->email ?? config('mail.from.address'),
                'cust_address' => $user?->profile->address ?? $user?->profile->location ?? 'N/A',
                'callback_url' => route('payments.paystation.callback'),
                'checkout_items' => Str::limit($payable->paymentDescription(), 100, ''),
            ]);
        } catch (ConnectionException $exception) {
            $payment->update(['status' => PaymentStatus::Failed]);

            throw new PaymentGatewayException('Could not reach the payment gateway.', previous: $exception);
        }

        $paymentUrl = $response->json('payment_url');

        if (! $response->successful() || (string) $response->json('status_code') !== '200' || ! is_string($paymentUrl) || $paymentUrl === '') {
            $payment->forceFill([
                'status' => PaymentStatus::Failed,
                'gateway_response' => $response->json() ?? ['body' => Str::limit($response->body(), 500)],
            ])->save();

            Log::warning('PayStation initiate-payment failed', ['invoice_number' => $payment->tran_id, 'reason' => $response->json('message')]);

            throw new PaymentGatewayException('The payment gateway did not accept the request.');
        }

        return $paymentUrl;
    }

    /**
     * Check the invoice with PayStation and mark the payment paid (or failed) accordingly.
     * Safe to call more than once for the same invoice (callback + reconciliation).
     */
    public function confirm(string $invoiceNumber): ?Payment
    {
        $payment = Payment::query()->where('tran_id', $invoiceNumber)->first();

        if ($payment === null || ! $payment->isPending()) {
            return $payment;
        }

        $status = $this->transactionStatus($invoiceNumber);

        if ($status === null) {
            return $payment;
        }

        $trxStatus = Str::lower((string) ($status['trx_status'] ?? ''));
        $paidAmount = (float) ($status['payment_amount'] ?? $status['request_amount'] ?? 0);

        if (! in_array($trxStatus, ['success', 'successful'], true)) {
            if (in_array($trxStatus, ['failed', 'failure', 'cancelled', 'canceled'], true)) {
                $this->close($invoiceNumber, str_starts_with($trxStatus, 'cancel') ? PaymentStatus::Cancelled : PaymentStatus::Failed, $status);
            }

            return $payment->fresh();
        }

        if ($paidAmount + 0.01 < $payment->amount) {
            Log::warning('PayStation paid amount is lower than the invoice', ['invoice_number' => $invoiceNumber, 'paid' => $paidAmount, 'due' => $payment->amount]);

            return $payment;
        }

        return DB::transaction(function () use ($payment, $status): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if (! $locked->isPending()) {
                return $locked;
            }

            $locked->forceFill([
                'status' => PaymentStatus::Paid,
                'val_id' => isset($status['trx_id']) ? (string) $status['trx_id'] : null,
                'card_type' => isset($status['payment_method']) ? (string) $status['payment_method'] : null,
                'paid_at' => now(),
                'gateway_response' => $status,
            ])->save();

            $locked->payable->markAsPaid($locked);

            return $locked;
        });
    }

    /**
     * Record a failed or cancelled payment, unless it was already paid.
     *
     * @param  array<string, mixed>|null  $gatewayResponse
     */
    public function close(string $invoiceNumber, PaymentStatus $status, ?array $gatewayResponse = null): ?Payment
    {
        $payment = Payment::query()->where('tran_id', $invoiceNumber)->first();

        if ($payment?->isPending()) {
            $payment->forceFill([
                'status' => $status,
                'gateway_response' => $gatewayResponse ?? $payment->gateway_response,
            ])->save();
        }

        return $payment;
    }

    /**
     * The "data" section of PayStation's transaction-status answer, or null when it cannot be read.
     *
     * @return array<string, mixed>|null
     */
    private function transactionStatus(string $invoiceNumber): ?array
    {
        if (blank($this->merchantId)) {
            return null;
        }

        try {
            $response = Http::asForm()
                ->withHeaders(['merchantId' => $this->merchantId])
                ->timeout(30)
                ->post($this->baseUrl().'/transaction-status', ['invoice_number' => $invoiceNumber]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful() || (string) $response->json('status_code') !== '200' || ! is_array($response->json('data'))) {
            Log::warning('PayStation transaction-status failed', ['invoice_number' => $invoiceNumber, 'http_status' => $response->status()]);

            return null;
        }

        return $response->json('data');
    }

    /**
     * @throws PaymentGatewayException
     */
    private function ensureConfigured(Payment $payment): void
    {
        if (blank($this->merchantId) || blank($this->password)) {
            $payment->update(['status' => PaymentStatus::Failed]);

            throw new PaymentGatewayException('PayStation is not configured. Set PAYSTATION_MERCHANT_ID and PAYSTATION_PASSWORD in .env.');
        }
    }

    private function baseUrl(): string
    {
        return rtrim($this->sandbox ? $this->sandboxUrl : $this->liveUrl, '/');
    }
}
