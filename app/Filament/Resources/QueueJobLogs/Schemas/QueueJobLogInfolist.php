<?php

namespace App\Filament\Resources\QueueJobLogs\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class QueueJobLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextEntry::make('name')->label('Job')->columnSpan(2),
                TextEntry::make('status')->badge(),
                TextEntry::make('queue'),
                TextEntry::make('attempt'),
                TextEntry::make('duration_ms')->label('Duration')->placeholder('—')->suffix(' ms'),
                TextEntry::make('started_at')->dateTime()->placeholder('—'),
                TextEntry::make('finished_at')->dateTime()->placeholder('—'),
                TextEntry::make('job_uuid')->label('Job ID')->placeholder('—')->copyable(),
                TextEntry::make('exception')->label('Error')->placeholder('—')->columnSpanFull(),
            ]);
    }
}
