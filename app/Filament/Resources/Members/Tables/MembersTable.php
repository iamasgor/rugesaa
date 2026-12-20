<?php

namespace App\Filament\Resources\Members\Tables;

use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Members\Actions\MemberPasswordActions;
use App\Filament\Resources\Members\Actions\MemberPaymentActions;
use App\Models\MemberProfile;
use App\Models\User;
use App\Services\SpreadsheetExport;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['profile', 'currentMembership.plan'])
                ->withExists([
                    'memberships as awaits_membership_payment' => fn ($membership) => $membership
                        ->where('status', MembershipStatus::PendingPayment)
                        ->where('amount', '>', 0),
                    'payments as has_unsuccessful_payment' => fn ($payment) => $payment
                        ->where('status', '!=', PaymentStatus::Paid),
                ]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('member_no')
                    ->label('Member ID')
                    ->placeholder('—')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->description(fn (User $record): ?string => $record->email)
                    ->searchable(['name', 'email'])
                    ->sortable(),
                TextColumn::make('profile.phone')
                    ->label('Phone')
                    ->searchable(),
                TextColumn::make('profile.batch')
                    ->label('Passing year')
                    ->searchable(),
                TextColumn::make('currentMembership.plan.name')
                    ->label('Membership')
                    ->placeholder('Not active')
                    ->badge()
                    ->color('success'),
                TextColumn::make('created_at')
                    ->label('Joined')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('passing_year')
                    ->label('Passing year')
                    ->placeholder('All passing years')
                    ->searchable()
                    ->options(fn (): array => self::passingYears())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        preg_match('/^\d{4}$/', (string) ($data['value'] ?? '')) === 1,
                        fn (Builder $query): Builder => $query->whereHas('profile', fn (Builder $profile) => $profile->where('batch', 'like', $data['value'].'%')),
                    )),
            ])
            ->toolbarActions([
                SpreadsheetExport::actions('members', [
                    'Member ID' => fn (User $user): ?string => $user->member_no,
                    'Name' => fn (User $user): string => $user->name,
                    'Email' => fn (User $user): ?string => $user->email,
                    'Mobile Number' => fn (User $user): ?string => $user->profile?->phone,
                    'Degree' => fn (User $user): ?string => $user->profile?->degree->getLabel(),
                    'Passing Year' => fn (User $user): ?string => $user->profile?->batch,
                    'Hall' => fn (User $user): ?string => $user->profile?->hall,
                    'Designation' => fn (User $user): ?string => $user->profile?->position,
                    'Organization' => fn (User $user): ?string => $user->profile?->organization,
                    'Address' => fn (User $user): ?string => $user->profile?->address,
                    'Membership' => fn (User $user): string => $user->currentMembership?->plan->name ?? 'Not active',
                    'Membership Expires' => fn (User $user): ?string => $user->currentMembership?->expires_at?->format('Y-m-d') ?? ($user->currentMembership ? 'Lifetime' : null),
                    'Joined' => fn (User $user): ?string => $user->created_at?->format('Y-m-d'),
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    MemberPasswordActions::setPassword(),
                    MemberPasswordActions::sendLoginDetails(),
                    MemberPasswordActions::sendResetLink(),
                    MemberPaymentActions::sendPaymentLink(),
                ]),
            ]);
    }

    /**
     * Passing years that members have on their profiles, newest first, e.g. 2012 for batch 2012-13.
     *
     * @return array<string, string>
     */
    private static function passingYears(): array
    {
        return MemberProfile::query()
            ->distinct()
            ->pluck('batch')
            ->map(fn (string $batch): string => substr($batch, 0, 4))
            ->filter(fn (string $year): bool => preg_match('/^\d{4}$/', $year) === 1)
            ->unique()
            ->sortDesc()
            ->mapWithKeys(fn (string $year): array => [$year => $year])
            ->all();
    }
}
