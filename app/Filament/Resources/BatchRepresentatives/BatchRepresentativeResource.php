<?php

namespace App\Filament\Resources\BatchRepresentatives;

use App\Filament\Resources\BatchRepresentatives\Pages\CreateBatchRepresentative;
use App\Filament\Resources\BatchRepresentatives\Pages\EditBatchRepresentative;
use App\Filament\Resources\BatchRepresentatives\Pages\ListBatchRepresentatives;
use App\Filament\Resources\BatchRepresentatives\Schemas\BatchRepresentativeForm;
use App\Filament\Resources\BatchRepresentatives\Tables\BatchRepresentativesTable;
use App\Models\BatchRepresentative;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BatchRepresentativeResource extends Resource
{
    protected static ?string $model = BatchRepresentative::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Representatives';

    protected static ?string $modelLabel = 'batch representative';

    public static function form(Schema $schema): Schema
    {
        return BatchRepresentativeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BatchRepresentativesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBatchRepresentatives::route('/'),
            'create' => CreateBatchRepresentative::route('/create'),
            'edit' => EditBatchRepresentative::route('/{record}/edit'),
        ];
    }
}
