<?php

namespace App\Filament\Resources\SmsLogs\Tables;

use App\Enums\SmsStatus;
use App\Models\SmsLog;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class SmsLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('mobile')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('recipient_name')
                    ->label('Recipient')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('sms_type')
                    ->label('Type')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => Str::headline($state)),
                TextColumn::make('message')
                    ->limit(60)
                    ->tooltip(fn (SmsLog $record): string => $record->message)
                    ->searchable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('gateway')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(SmsStatus::class),
                SelectFilter::make('sms_type')
                    ->label('Type')
                    ->options(fn (): array => SmsLog::query()
                        ->distinct()
                        ->orderBy('sms_type')
                        ->pluck('sms_type')
                        ->mapWithKeys(fn (string $type): array => [$type => Str::headline($type)])
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalHeading(fn (SmsLog $record): string => 'SMS to '.$record->mobile),
            ]);
    }
}
