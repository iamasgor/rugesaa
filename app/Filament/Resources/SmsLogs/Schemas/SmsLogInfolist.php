<?php

namespace App\Filament\Resources\SmsLogs\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SmsLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextEntry::make('mobile')->copyable(),
                TextEntry::make('recipient_name')->label('Recipient')->placeholder('—'),
                TextEntry::make('status')->badge(),
                TextEntry::make('sms_type')->label('Type')->formatStateUsing(fn (string $state): string => Str::headline($state)),
                TextEntry::make('gateway'),
                TextEntry::make('creator.name')->label('Sent by')->placeholder('System'),
                TextEntry::make('created_at')->label('Attempted at')->dateTime(),
                TextEntry::make('sent_at')->dateTime()->placeholder('—'),
                TextEntry::make('response_code')->label('HTTP status')->placeholder('—'),
                TextEntry::make('message')->columnSpanFull(),
                TextEntry::make('response')->label('Gateway response')->placeholder('—')->columnSpanFull(),
            ]);
    }
}
