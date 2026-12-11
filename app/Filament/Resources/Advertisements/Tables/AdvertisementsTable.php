<?php

namespace App\Filament\Resources\Advertisements\Tables;

use App\Enums\AdvertisementSize;
use App\Enums\DonationPaymentMethod;
use App\Filament\Resources\Advertisements\Actions\AdvertisementReviewActions;
use App\Models\Advertisement;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AdvertisementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('Reference')
                    ->formatStateUsing(fn (Advertisement $record): string => $record->reference())
                    ->searchable(),
                TextColumn::make('business_name')
                    ->label('Business')
                    ->description(fn (Advertisement $record): string => $record->contact_person.' · '.$record->phone)
                    ->searchable(['business_name', 'contact_person', 'email', 'phone']),
                TextColumn::make('size')
                    ->label('Type')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('amount')
                    ->formatStateUsing(fn (int $state): string => 'BDT '.number_format($state))
                    ->weight('semibold')
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->label('Method')
                    ->description(fn (Advertisement $record): ?string => $record->transaction_id),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('size')
                    ->label('Type')
                    ->options(AdvertisementSize::class),
                SelectFilter::make('payment_method')
                    ->label('Method')
                    ->options(DonationPaymentMethod::class),
            ])
            ->recordActions([
                ViewAction::make(),
                AdvertisementReviewActions::verify(),
                AdvertisementReviewActions::reject(),
            ]);
    }
}
