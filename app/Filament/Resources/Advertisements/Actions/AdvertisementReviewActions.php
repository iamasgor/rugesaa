<?php

namespace App\Filament\Resources\Advertisements\Actions;

use App\Enums\DonationStatus;
use App\Models\Advertisement;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class AdvertisementReviewActions
{
    /**
     * Accept the application after checking the payment; its amount then counts towards the funds.
     */
    public static function verify(): Action
    {
        return Action::make('verify')
            ->label('Verify')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (Advertisement $record): bool => $record->status === DonationStatus::PendingVerification)
            ->requiresConfirmation()
            ->modalHeading(fn (Advertisement $record): string => 'Verify '.$record->reference())
            ->modalDescription(fn (Advertisement $record): string => 'Confirm that BDT '.number_format($record->amount).' was received from '.$record->business_name.' ('.$record->payment_method->getLabel().($record->transaction_id ? ', '.$record->transaction_id : '').').')
            ->action(function (Advertisement $record): void {
                /** @var User $admin */
                $admin = Auth::user();
                $record->verify($admin);

                Notification::make()->title('Advertisement verified')->success()->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Reject')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Advertisement $record): bool => $record->status === DonationStatus::PendingVerification)
            ->schema([
                Textarea::make('reason')
                    ->label('Reason')
                    ->placeholder('e.g. No payment with this transaction ID was found.')
                    ->required()
                    ->maxLength(500),
            ])
            ->action(function (Advertisement $record, array $data): void {
                /** @var User $admin */
                $admin = Auth::user();
                $record->reject($admin, $data['reason']);

                Notification::make()->title('Advertisement rejected')->send();
            });
    }
}
