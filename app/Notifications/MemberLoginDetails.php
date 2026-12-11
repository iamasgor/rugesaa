<?php

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sends a verified member their member number (the login ID) and a password, by email and SMS.
 * The queued job is encrypted because it carries the plain password.
 */
class MemberLoginDetails extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $memberNumber, public string $password) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', SmsChannel::class];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your RUGESAA member ID and password')
            ->greeting('Welcome to RUGESAA')
            ->line('The committee has verified your membership. Use these details to log in to the members portal:')
            ->line('Member ID: **'.$this->memberNumber.'**')
            ->line('Password: **'.$this->password.'**')
            ->action('Log in', route('login'))
            ->line('You can change your password from the portal after logging in.');
    }

    public function toSms(object $notifiable): string
    {
        return $this->smsText($this->password);
    }

    /**
     * The SMS as stored in the SMS log, with the password masked.
     */
    public function smsLogMessage(object $notifiable): string
    {
        return $this->smsText('********');
    }

    private function smsText(string $password): string
    {
        return 'RUGESAA: Your membership is verified. Member ID: '.$this->memberNumber.' Password: '.$password.' Log in: '.route('login');
    }
}
