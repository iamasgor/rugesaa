<?php

namespace App\Actions;

use App\Enums\Degree;
use App\Enums\MembershipStatus;
use App\Models\MemberProfile;
use App\Models\MembershipPlan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Registers a new alumni member from the public membership form. No password is chosen here: once
 * the membership is paid (or straight away, for a free plan), the member ID and password are sent by SMS.
 */
class RegisterMember
{
    public const int FIRST_PASSING_YEAR = 1955;

    /**
     * The degrees a member can register with, in form order.
     *
     * @return array<string, string>
     */
    public static function degreeOptions(): array
    {
        return [
            Degree::BscHons->value => 'BSc (Bachelor of Science)',
            Degree::Ms->value => 'MSc (Master of Science)',
            Degree::MPhil->value => 'MPhil (Master of Philosophy)',
            Degree::Phd->value => 'PhD (Doctor of Philosophy)',
        ];
    }

    /**
     * @return list<int>
     */
    public static function passingYears(): array
    {
        return range(self::FIRST_PASSING_YEAR, (int) now()->year);
    }

    /**
     * Passing years as select options, year => label.
     *
     * @return array<int, string>
     */
    public static function passingYearOptions(): array
    {
        return collect(self::passingYears())->mapWithKeys(fn (int $year): array => [$year => (string) $year])->all();
    }

    /**
     * Keep a saved value selectable even when it is not one of the registration choices,
     * such as an older "1999-00" batch or the current-student degree.
     *
     * @param  array<int|string, string>  $options
     * @param  (callable(string): string)|null  $label
     * @return array<int|string, string>
     */
    public static function withSavedOption(array $options, ?string $current, ?callable $label = null): array
    {
        if (blank($current) || array_key_exists($current, $options)) {
            return $options;
        }

        return [$current => $label ? $label($current) : $current] + $options;
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(array $input): User
    {
        $validated = Validator::make($input, [
            'membership_plan_id' => ['required', Rule::exists(MembershipPlan::class, 'id')->where('is_active', true)->where('is_renewal', false)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9\s\-]{8,20}$/', Rule::unique(MemberProfile::class)],
            'address' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'degree' => ['required', Rule::in(array_keys(self::degreeOptions()))],
            'passing_year' => ['required', 'integer', 'between:'.self::FIRST_PASSING_YEAR.','.now()->year],
            'position' => ['nullable', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
        ], [
            'membership_plan_id.required' => 'Please select a membership category.',
            'phone.regex' => 'Enter a valid mobile number, for example 01712345678.',
            'phone.unique' => 'This mobile number is already registered. Log in with your member ID instead.',
            'email.unique' => 'This email is already registered. Log in with your member ID instead.',
        ])->validate();

        $plan = MembershipPlan::query()->whereKey($validated['membership_plan_id'])->firstOrFail();

        $photo = $validated['photo'] ?? null;
        $photoPath = $photo instanceof UploadedFile ? $photo->store('profile-photos', 'public') : null;

        $user = DB::transaction(function () use ($validated, $plan, $photoPath): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => filled($validated['email'] ?? null) ? Str::lower($validated['email']) : null,
            ]);

            $user->profile()->create([
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?? null,
                'photo_path' => $photoPath,
                'degree' => $validated['degree'],
                'batch' => (string) $validated['passing_year'],
                'position' => $validated['position'] ?? null,
                'organization' => $validated['organization'] ?? null,
                'show_in_directory' => true,
                'newsletter_opt_in' => true,
            ]);

            $user->memberships()->create([
                'membership_plan_id' => $plan->id,
                'amount' => $plan->price,
                'status' => MembershipStatus::PendingPayment,
            ]);

            return $user;
        });

        // A free plan has nothing to pay, so it is active at once.
        if ($plan->isFree()) {
            $user->memberships()->sole()->activateNew();
        }

        return $user;
    }
}
