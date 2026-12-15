<?php

namespace App\Filament\Resources\Members\Pages;

use App\Enums\MembershipStatus;
use App\Filament\Resources\Members\MemberResource;
use App\Models\MembershipPlan;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateMember extends CreateRecord
{
    protected static string $resource = MemberResource::class;

    /**
     * Mirrors the public registration form, but the committee already knows the member: the email
     * counts as verified and the membership is activated at once, which issues the member ID and,
     * when the admin ticks "Send login details", sends it with a generated password by SMS and email.
     *
     * @param  array{membership_plan_id: int|string, name: string, email?: string|null, phone: string, address?: string|null, photo_path?: string|null, degree: string, passing_year: int|string, position?: string|null, organization?: string|null, send_login_details?: bool}  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $plan = MembershipPlan::query()->forJoining()->whereKey($data['membership_plan_id'])->firstOrFail();

        $user = DB::transaction(function () use ($data, $plan): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => filled($data['email'] ?? null) ? Str::lower($data['email']) : null,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            $user->profile()->create([
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'photo_path' => $data['photo_path'] ?? null,
                'degree' => $data['degree'],
                'batch' => (string) $data['passing_year'],
                'position' => $data['position'] ?? null,
                'organization' => $data['organization'] ?? null,
                'show_in_directory' => true,
                'newsletter_opt_in' => true,
            ]);

            $user->memberships()->create([
                'membership_plan_id' => $plan->id,
                'amount' => $plan->price,
                'status' => MembershipStatus::PendingVerification,
            ]);

            return $user;
        });

        /** @var User $admin */
        $admin = Auth::user();

        $user->memberships()->sole()->approve($admin, sendLoginDetails: (bool) ($data['send_login_details'] ?? false));

        return $user;
    }
}
