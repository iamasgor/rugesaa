<?php

namespace App\Notifications;

use App\Models\Donation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The emailed receipt for a confirmed donation.
 */
class DonationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Donation $donation) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $donation = $this->donation;
        $transaction = $donation->transaction_id ?? $donation->payments()->latest('id')->value('tran_id');

        return (new MailMessage)
            ->subject('Thank you for your gift to RUGESAA')
            ->greeting('Thank you, '.$donation->name)
            ->line('Your donation has been verified and added to the fund. This email is your receipt.')
            ->line('Reference: '.$donation->reference())
            ->line('Amount: BDT '.number_format($donation->amount))
            ->line('Fund: '.($donation->campaign->name ?? 'General fund'))
            ->line('Payment: '.$donation->payment_method->getLabel())
            ->line('Date: '.($donation->payment_date ?? $donation->paid_at)?->format('j M Y'))
            ->line('Transaction: '.($transaction ?? '—'))
            ->line('Your support goes straight to students and the department.');
    }
}
