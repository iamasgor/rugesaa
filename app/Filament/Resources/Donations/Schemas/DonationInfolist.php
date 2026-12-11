<?php

namespace App\Filament\Resources\Donations\Schemas;

use App\Http\Requests\StoreDonationRequest;
use App\Models\Donation;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DonationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextEntry::make('reference')->state(fn (Donation $record): string => $record->reference())->copyable(),
                TextEntry::make('status')->badge(),
                TextEntry::make('amount')->formatStateUsing(fn (int $state): string => 'BDT '.number_format($state))->weight('bold'),
                TextEntry::make('campaign.name')->label('Campaign')->placeholder('—'),
                TextEntry::make('name')->label('Donor'),
                TextEntry::make('phone'),
                TextEntry::make('email')->placeholder('—'),
                TextEntry::make('degree')
                    ->formatStateUsing(fn (Donation $record): string => StoreDonationRequest::degreeOptions()[$record->degree->value ?? ''] ?? '—')
                    ->placeholder('—'),
                TextEntry::make('passing_year')->placeholder('—'),

                Section::make('Payment')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('payment_method'),
                        TextEntry::make('transaction_id')->label('Transaction ID')->placeholder('—')->copyable(),
                        TextEntry::make('payment_date')->date()->placeholder('—'),
                        TextEntry::make('bank_name')->placeholder('—'),
                        TextEntry::make('bank_account_number')->label('Account number')->placeholder('—'),
                        TextEntry::make('bank_branch_name')->label('Branch')->placeholder('—'),
                        TextEntry::make('payment_slip_path')
                            ->label('Payment slip')
                            ->formatStateUsing(fn (): string => 'Open slip')
                            ->url(fn (Donation $record): ?string => $record->paymentSlipUrl(), shouldOpenInNewTab: true)
                            ->placeholder('Not uploaded'),
                        TextEntry::make('paid_at')->label('Paid online')->dateTime()->placeholder('—'),
                        TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                    ]),

                Section::make('Verification')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('verifier.name')->label('By')->placeholder('—'),
                        TextEntry::make('verified_at')->label('On')->dateTime()->placeholder('—'),
                        TextEntry::make('rejection_reason')->placeholder('—'),
                    ]),
            ]);
    }
}
