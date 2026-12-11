<?php

namespace App\Filament\Resources\Members\Pages;

use App\Enums\MembershipStatus;
use App\Filament\Resources\Members\MemberResource;
use App\Models\MembershipPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateMember extends CreateRecord
{
    protected static string $resource = MemberResource::class;

    /**
     * Members entered by the committee are already known to it, so their email counts as verified.
     * Without a password, one is generated and sent with the member ID when the membership is activated.
     *
     * @param  array{name: string, email?: string|null, password?: string|null}  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => filled($data['email'] ?? null) ? $data['email'] : null,
            'password' => filled($data['password'] ?? null) ? $data['password'] : null,
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    /**
     * The chosen membership is activated straight away, once the profile is saved, so the
     * member ID can use the passing year and the login details can go to the mobile number.
     */
    protected function afterCreate(): void
    {
        /** @var User $user */
        $user = $this->record;
        $user->load('profile');

        $data = $this->data ?? [];
        $planId = $data['membership_plan_id'] ?? null;

        if ($planId !== null && $planId !== '') {
            $plan = MembershipPlan::query()->whereKey($planId)->firstOrFail();

            $membership = $user->memberships()->create([
                'membership_plan_id' => $plan->id,
                'amount' => $plan->price,
                'status' => MembershipStatus::PendingVerification,
            ]);

            /** @var User $admin */
            $admin = Auth::user();
            $startsAt = filled($data['membership_starts_at'] ?? null)
                ? CarbonImmutable::parse($data['membership_starts_at'])
                : now();

            $membership->approve($admin, $startsAt);
        }
    }
}
