<?php

namespace App\Filament\Resources\QueueJobLogs\Tables;

use App\Enums\QueueJobStatus;
use App\Models\QueueJobLog;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Artisan;

class QueueJobLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Job')
                    ->formatStateUsing(fn (QueueJobLog $record): string => $record->shortName())
                    ->tooltip(fn (QueueJobLog $record): string => $record->name)
                    ->searchable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('attempt')
                    ->alignCenter(),
                TextColumn::make('duration_ms')
                    ->label('Duration')
                    ->placeholder('—')
                    ->suffix(' ms')
                    ->sortable(),
                TextColumn::make('exception')
                    ->label('Error')
                    ->placeholder('—')
                    ->limit(60)
                    ->tooltip(fn (QueueJobLog $record): ?string => $record->exception)
                    ->searchable(),
                TextColumn::make('queue')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(QueueJobStatus::class),
                SelectFilter::make('name')
                    ->label('Job')
                    ->options(fn (): array => QueueJobLog::query()
                        ->distinct()
                        ->orderBy('name')
                        ->pluck('name')
                        ->mapWithKeys(fn (string $name): array => [$name => class_basename($name)])
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalHeading(fn (QueueJobLog $record): string => $record->shortName()),
                Action::make('retry')
                    ->label('Retry')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(fn (QueueJobLog $record): bool => $record->canBeRetried())
                    ->requiresConfirmation()
                    ->modalDescription('The job goes back on the queue and runs again within a minute.')
                    ->action(function (QueueJobLog $record): void {
                        Artisan::call('queue:retry', ['id' => [$record->job_uuid]]);

                        Notification::make()->title('Job queued again')->success()->send();
                    }),
            ]);
    }
}
