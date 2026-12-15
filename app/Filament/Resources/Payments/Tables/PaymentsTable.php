<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\SpreadsheetExport;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Actions;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('tran_id')
                    ->label('Invoice')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('user.name')
                    ->label('Member')
                    ->placeholder('Guest')
                    ->searchable(),
                TextColumn::make('payable_type')
                    ->label('For')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('amount')
                    ->formatStateUsing(fn (int $state): string => 'BDT '.number_format($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('card_type')
                    ->label('Method')
                    ->placeholder('—'),
                TextColumn::make('paid_at')
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(PaymentStatus::class),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersResetAction(fn (Action $action): Action => $action->extraAttributes(['style' => 'display: none']))
            ->filtersFormSchema(fn (array $filters): array => [
                ...$filters,
                Actions::make([
                    Action::make('resetTableFilters')
                        ->label('Reset')
                        ->button()
                        ->color('gray')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->action(function (ListRecords $livewire): void {
                            $livewire->getTableFiltersForm()->fill();
                            $livewire->resetPage();
                        }),
                    SpreadsheetExport::actions('transactions', [
                        'Invoice' => fn (Payment $payment): string => $payment->tran_id,
                        'Member' => fn (Payment $payment): string => $payment->user->name ?? 'Guest',
                        'Member ID' => fn (Payment $payment): ?string => $payment->user?->member_no,
                        'For' => fn (Payment $payment): string => ucfirst($payment->payable_type),
                        'Amount' => fn (Payment $payment): int => $payment->amount,
                        'Currency' => fn (Payment $payment): string => $payment->currency,
                        'Status' => fn (Payment $payment): string => $payment->status->getLabel(),
                        'Method' => fn (Payment $payment): ?string => $payment->card_type,
                        'Paid At' => fn (Payment $payment): ?string => $payment->paid_at?->format('Y-m-d H:i'),
                        'Created At' => fn (Payment $payment): ?string => $payment->created_at?->format('Y-m-d H:i'),
                    ]),
                ])
                    ->key('filterActions')
                    ->columnSpanFull(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalHeading(fn (Payment $record): string => 'Transaction '.$record->tran_id),
            ]);
    }
}
