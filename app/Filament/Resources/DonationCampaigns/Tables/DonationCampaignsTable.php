<?php

namespace App\Filament\Resources\DonationCampaigns\Tables;

use App\Models\DonationCampaign;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DonationCampaignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->description(fn (DonationCampaign $record): ?string => $record->description)
                    ->searchable(),
                TextColumn::make('donations_count')
                    ->label('Donations')
                    ->counts('donations'),
                IconColumn::make('is_active')
                    ->label('Open')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (DonationCampaign $record): bool => $record->donations()->exists()),
            ]);
    }
}
