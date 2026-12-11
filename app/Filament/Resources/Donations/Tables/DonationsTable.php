<?php

namespace App\Filament\Resources\Donations\Tables;

use App\Enums\DonationFund;
use App\Enums\DonationPaymentMethod;
use App\Filament\Resources\Donations\Actions\DonationReviewActions;
use App\Models\Donation;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DonationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('Reference')
                    ->formatStateUsing(fn (Donation $record): string => $record->reference())
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Donor')
                    ->description(fn (Donation $record): string => $record->phone)
                    ->searchable(['name', 'email', 'phone']),
                TextColumn::make('fund')
                    ->label('Campaign')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('amount')
                    ->formatStateUsing(fn (int $state): string => 'BDT '.number_format($state))
                    ->weight('semibold')
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->label('Method')
                    ->description(fn (Donation $record): ?string => $record->transaction_id),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('passing_year')
                    ->label('Passing year')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('fund')
                    ->label('Campaign')
                    ->options(DonationFund::class),
                SelectFilter::make('payment_method')
                    ->label('Method')
                    ->options(DonationPaymentMethod::class),
            ])
            ->recordActions([
                ViewAction::make(),
                DonationReviewActions::verify(),
                DonationReviewActions::reject(),
            ]);
    }
}
