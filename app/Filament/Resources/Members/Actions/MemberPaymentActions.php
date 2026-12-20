<?php

namespace App\Filament\Resources\Members\Actions;

use App\Models\User;
use App\Notifications\MembershipPaymentLink;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class MemberPaymentActions
{
    /**
     * Email a fresh payment link to a member whose payment did not go through: their membership is
     * still awaiting its fee and at least one payment attempt failed, was cancelled or was left unfinished.
     * The members table loads `awaits_membership_payment` and `has_unsuccessful_payment` for this.
     */
    public static function sendPaymentLink(): Action
    {
        return Action::make('sendPaymentLink')
            ->label('Email payment link')
            ->icon(Heroicon::OutlinedCreditCard)
            ->color('gray')
            ->visible(fn (User $record): bool => filled($record->email)
                && (bool) $record->getAttribute('awaits_membership_payment')
                && (bool) $record->getAttribute('has_unsuccessful_payment'))
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => 'A link to pay the membership fee will be emailed to '.$record->email.'.')
            ->action(function (User $record): void {
                $membership = $record->membershipAwaitingPayment();

                if ($membership === null) {
                    Notification::make()->title('This member has nothing left to pay')->warning()->send();

                    return;
                }

                $record->notify(new MembershipPaymentLink($membership->load('plan')));

                Notification::make()->title('Payment link sent')->success()->send();
            });
    }
}
