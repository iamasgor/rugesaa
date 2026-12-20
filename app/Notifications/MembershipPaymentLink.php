<?php

namespace App\Notifications;

use App\Models\Membership;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent by an admin when a member's payment did not go through, with a link to try again.
 */
class MembershipPaymentLink extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Membership $membership) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Complete your RUGESAA membership payment')
            ->line('Your payment for the '.$this->membership->plan->name.' membership did not go through.')
            ->line('Amount due: BDT '.number_format($this->membership->amount))
            ->line('Use the button below to try the payment again.')
            ->action('Pay now', $this->membership->paymentLinkUrl())
            ->line('If you have already paid, please reply to this email and we will check it for you.');
    }
}
