<?php

namespace App\Filament\Resources\BatchRepresentatives\Schemas;

use App\Actions\RegisterMember;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BatchRepresentativeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Select::make('passing_year')
                    ->label('Passing year')
                    ->options(fn (): array => collect(RegisterMember::passingYears())->reverse()->mapWithKeys(fn (int $year): array => [$year => (string) $year])->all())
                    ->searchable()
                    ->required(),
                TextInput::make('phone')
                    ->label('Mobile no.')
                    ->tel()
                    ->placeholder('01XXXXXXXXX')
                    ->required()
                    ->maxLength(32)
                    ->regex('/^\+?[0-9\s\-]{8,20}$/'),
            ]);
    }
}
