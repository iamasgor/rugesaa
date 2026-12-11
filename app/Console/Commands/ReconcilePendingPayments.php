<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\PayStationGateway;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:reconcile')]
#[Description('Ask PayStation about recent pending payments, for customers who paid but never came back to the site')]
class ReconcilePendingPayments extends Command
{
    public function handle(PayStationGateway $gateway): int
    {
        $confirmed = 0;

        Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->whereBetween('created_at', [now()->subDays(2), now()->subMinutes(5)])
            ->eachById(function (Payment $payment) use ($gateway, &$confirmed): void {
                if ($gateway->confirm($payment->tran_id)?->status === PaymentStatus::Paid) {
                    $confirmed++;
                }
            });

        $this->info("Confirmed {$confirmed} pending ".str('payment')->plural($confirmed).'.');

        return self::SUCCESS;
    }
}
