<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Services\PayStationGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where PayStation sends the customer back after paying. The query's status is only a hint:
 * the payment is confirmed with PayStation's transaction-status API. This can be a cross-site
 * request without the session cookie, so nothing here relies on auth.
 */
class PayStationCallbackController extends Controller
{
    public function __invoke(Request $request, PayStationGateway $gateway): RedirectResponse
    {
        $invoiceNumber = (string) $request->input('invoice_number');

        $payment = in_array(strtolower((string) $request->input('status')), ['canceled', 'cancelled'], true)
            ? $gateway->close($invoiceNumber, PaymentStatus::Cancelled)
            : $gateway->confirm($invoiceNumber);

        $returnUrl = $payment?->payable?->paymentReturnUrl() ?? route('home');

        return match ($payment?->status) {
            PaymentStatus::Paid => redirect($returnUrl)->with('status', $payment->payable->paymentSuccessMessage()),
            PaymentStatus::Cancelled => redirect($returnUrl)->with('error', 'The payment was cancelled. You can pay again any time.'),
            PaymentStatus::Failed => redirect($returnUrl)->with('error', 'The payment failed. No money was taken. You can try again.'),
            default => redirect($returnUrl)->with('error', 'We could not confirm your payment yet. If money was deducted, it will be confirmed automatically shortly.'),
        };
    }
}
