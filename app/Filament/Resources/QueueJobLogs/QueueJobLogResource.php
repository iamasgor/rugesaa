<?php

namespace App\Filament\Resources\QueueJobLogs;

use App\Filament\Resources\QueueJobLogs\Pages\ListQueueJobLogs;
use App\Filament\Resources\QueueJobLogs\Schemas\QueueJobLogInfolist;
use App\Filament\Resources\QueueJobLogs\Tables\QueueJobLogsTable;
use App\Models\QueueJobLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class QueueJobLogResource extends Resource
{
    protected static ?string $model = QueueJobLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Support';

    protected static ?string $navigationLabel = 'Queue log';

    protected static ?string $modelLabel = 'queued job';

    protected static ?string $pluralModelLabel = 'Queue log';

    protected static ?int $navigationSort = 3;

    public static function infolist(Schema $schema): Schema
    {
        return QueueJobLogInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QueueJobLogsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQueueJobLogs::route('/'),
        ];
    }
}
