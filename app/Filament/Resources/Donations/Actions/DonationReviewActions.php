<?php

namespace App\Filament\Resources\Donations\Actions;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class DonationReviewActions
{
    /**
     * Add the donation to its fund after checking the payment; emails a receipt when there is an email.
     */
    public static function verify(): Action
    {
        return Action::make('verify')
            ->label('Verify')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (Donation $record): bool => $record->status === DonationStatus::PendingVerification)
            ->requiresConfirmation()
            ->modalHeading(fn (Donation $record): string => 'Verify '.$record->reference())
            ->modalDescription(fn (Donation $record): string => 'Confirm that BDT '.number_format($record->amount).' was received ('.$record->payment_method->getLabel().($record->transaction_id ? ', '.$record->transaction_id : '').'). The donation is then added to the fund.')
            ->action(function (Donation $record): void {
                /** @var User $admin */
                $admin = Auth::user();
                $record->verify($admin);

                Notification::make()->title('Donation verified')->success()->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Reject')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Donation $record): bool => $record->status === DonationStatus::PendingVerification)
            ->schema([
                Textarea::make('reason')
                    ->label('Reason')
                    ->placeholder('e.g. No payment with this transaction ID was found.')
                    ->required()
                    ->maxLength(500),
            ])
            ->action(function (Donation $record, array $data): void {
                /** @var User $admin */
                $admin = Auth::user();
                $record->reject($admin, $data['reason']);

                Notification::make()->title('Donation rejected')->send();
            });
    }
}
