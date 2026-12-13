<?php

namespace App\Notifications;

use App\Models\EventRegistration;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventRegistrationConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public EventRegistration $registration) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', SmsChannel::class];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $event = $this->registration->event;

        $mail = (new MailMessage)
            ->subject("You're registered: ".$event->title)
            ->greeting("You're going to {$event->title}")
            ->line('When: '.$event->whenLabel())
            ->line('Where: '.$event->venue);

        if ($this->registration->guests > 0) {
            $mail->line('Guests: '.$this->registration->guests);
        }

        if ($this->registration->amount > 0) {
            $mail->line('Paid: BDT '.number_format($this->registration->amount));
        }

        if ($event->online_url) {
            $mail->line('Joining link: '.$event->online_url);
        }

        return $mail
            ->action('View event', route('events.show', $event))
            ->line('Add it to your calendar from the event page.');
    }

    /**
     * The sender name already reads RUGESAA, so the text does not repeat it. Guests and the
     * amount paid are left out when there are none.
     */
    public function toSms(object $notifiable): string
    {
        $event = $this->registration->event;

        $parts = [
            "You're registered for {$event->title}.",
            'Date: '.$event->starts_at->format('j M Y').'.',
        ];

        if ($this->registration->guests > 0) {
            $parts[] = 'Guests: '.$this->registration->guests.'.';
        }

        if ($this->registration->amount > 0) {
            $parts[] = 'Paid: BDT '.number_format($this->registration->amount).'.';
        }

        return implode(' ', $parts);
    }
}
