<?php

namespace App\Filament\Resources\BatchRepresentatives\Tables;

use App\Models\BatchRepresentative;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BatchRepresentativesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('passing_year', 'desc')
            ->columns([
                TextColumn::make('passing_year')
                    ->label('Passing year')
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('Mobile no.')
                    ->searchable()
                    ->copyable(),
            ])
            ->filters([
                SelectFilter::make('passing_year')
                    ->label('Passing year')
                    ->options(fn (): array => BatchRepresentative::query()
                        ->distinct()
                        ->orderByDesc('passing_year')
                        ->pluck('passing_year', 'passing_year')
                        ->all()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
