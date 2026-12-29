<?php

namespace App\Actions;

use App\Enums\Degree;
use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Models\MemberProfile;
use App\Models\MembershipPlan;
use App\Models\User;
use App\Services\PayStationGateway;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Registers a new alumni member from the public membership form. No password is chosen here: once
 * the membership is paid (or straight away, for a free plan), the member ID and password are sent by SMS.
 * Someone who left without paying can submit the form again: their unpaid registration is updated.
 */
class RegisterMember
{
    public const int FIRST_PASSING_YEAR = 1955;

    public function __construct(private readonly PayStationGateway $gateway) {}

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
        $unpaidUser = $this->findUnpaidRegistration($input);

        $validated = Validator::make($input, [
            'membership_plan_id' => ['required', Rule::exists(MembershipPlan::class, 'id')->where('is_active', true)->where('is_renewal', false)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($unpaidUser?->id)],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9\s\-]{8,20}$/', Rule::unique(MemberProfile::class)->ignore($unpaidUser?->id, 'user_id')],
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

        if ($unpaidUser !== null) {
            $this->ensureNothingWasPaid($unpaidUser);
        }

        $plan = MembershipPlan::query()->whereKey($validated['membership_plan_id'])->firstOrFail();

        $photo = $validated['photo'] ?? null;
        $photoPath = $photo instanceof UploadedFile ? $photo->store('profile-photos', 'public') : null;

        $oldPhotoPath = $unpaidUser?->profile?->photo_path;

        $user = DB::transaction(function () use ($validated, $plan, $photoPath, $oldPhotoPath, $unpaidUser): User {
            $user = $unpaidUser ?? new User;

            // A payment can be confirmed at this very moment, so check again under a lock.
            $membership = $unpaidUser?->memberships()->lockForUpdate()->latest('id')->first();

            if ($membership !== null && $membership->status !== MembershipStatus::PendingPayment) {
                $this->failAsAlreadyPaid();
            }

            $user->fill([
                'name' => $validated['name'],
                'email' => filled($validated['email'] ?? null) ? Str::lower($validated['email']) : null,
            ])->save();

            $user->profile()->updateOrCreate([], [
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?? null,
                'photo_path' => $photoPath ?? $oldPhotoPath,
                'degree' => $validated['degree'],
                'batch' => (string) $validated['passing_year'],
                'position' => $validated['position'] ?? null,
                'organization' => $validated['organization'] ?? null,
                'show_in_directory' => true,
                'newsletter_opt_in' => true,
            ]);

            ($membership ?? $user->memberships()->make())->fill([
                'membership_plan_id' => $plan->id,
                'amount' => $plan->price,
                'status' => MembershipStatus::PendingPayment,
            ])->save();

            return $user;
        });

        if ($photoPath !== null && $oldPhotoPath !== null) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        // A free plan has nothing to pay, so it is active at once.
        if ($plan->isFree()) {
            $user->latestMembership()->firstOrFail()->activateNew();
        }

        return $user;
    }

    /**
     * A registration made with this mobile number or email that was never paid. Anyone who was ever
     * a member, was rejected, waits for the committee or can log in is not included.
     *
     * @param  array<string, mixed>  $input
     */
    private function findUnpaidRegistration(array $input): ?User
    {
        $phone = $input['phone'] ?? null;
        $email = $input['email'] ?? null;

        $unpaid = fn (): Builder => User::query()
            ->whereNull('password')
            ->whereNull('member_no')
            ->where('is_admin', false)
            ->whereHas('memberships', fn (Builder $query) => $query->whereNull('renewal_of_id'))
            ->whereDoesntHave('memberships', fn (Builder $query) => $query->where('status', '!=', MembershipStatus::PendingPayment));

        $user = is_string($phone) && filled($phone)
            ? $unpaid()->whereHas('profile', fn (Builder $query) => $query->where('phone', trim($phone)))->first()
            : null;

        return $user ?? (is_string($email) && filled($email)
            ? $unpaid()->where('email', Str::lower(trim($email)))->first()
            : null);
    }

    /**
     * Someone may have paid without coming back to the site, so ask PayStation about their
     * open payments before letting them register, and pay, again.
     *
     * @throws ValidationException
     */
    private function ensureNothingWasPaid(User $user): void
    {
        $user->payments()
            ->where('status', PaymentStatus::Pending)
            ->pluck('tran_id')
            ->each(fn (string $invoiceNumber) => $this->gateway->confirm($invoiceNumber));

        if ($user->memberships()->where('status', '!=', MembershipStatus::PendingPayment)->exists()) {
            $this->failAsAlreadyPaid();
        }

        if ($user->payments()->where('status', PaymentStatus::Paid)->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'We have already received a payment for this registration. Please contact the committee to complete it.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function failAsAlreadyPaid(): never
    {
        throw ValidationException::withMessages([
            'phone' => 'Your earlier payment was received and your membership is active. Log in with the member ID and password we sent you by SMS.',
        ]);
    }
}
