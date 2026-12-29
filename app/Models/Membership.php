<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\EventRegistrationStatus;
use App\Enums\MembershipStatus;
use App\Notifications\MembershipActivated;
use App\Notifications\MembershipRejected;
use App\Services\MemberAccounts;
use Carbon\CarbonInterface;
use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/**
 * @property int $id
 * @property int $user_id
 * @property int $membership_plan_id
 * @property int|null $renewal_of_id
 * @property int $amount
 * @property MembershipStatus $status
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $expiry_reminder_sent_at
 * @property Carbon|null $verified_at
 * @property int|null $verified_by
 * @property string|null $rejection_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['membership_plan_id', 'renewal_of_id', 'amount', 'status', 'starts_at', 'expires_at', 'rejection_reason'])]
class Membership extends Model implements Payable
{
    /** @use HasFactory<MembershipFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'status' => MembershipStatus::class,
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'expiry_reminder_sent_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<MembershipPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * The earlier, already verified membership this one renews.
     *
     * @return BelongsTo<Membership, $this>
     */
    public function renewalOf(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'renewal_of_id');
    }

    /**
     * Active memberships that have not run out yet (the daily expiry job may not have run).
     *
     * @param  Builder<Membership>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->where('status', MembershipStatus::Active)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * Event registrations booked and paid alongside this membership.
     *
     * @return HasMany<EventRegistration, $this>
     */
    public function eventRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /**
     * @return MorphMany<Payment, $this>
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function isRenewal(): bool
    {
        return $this->renewal_of_id !== null;
    }

    public function isCurrent(): bool
    {
        return $this->status === MembershipStatus::Active
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function needsPayment(): bool
    {
        return $this->status === MembershipStatus::PendingPayment && $this->amount > 0;
    }

    public function paymentAmount(): int
    {
        return $this->amount;
    }

    public function paymentDescription(): string
    {
        return 'RUGESAA '.$this->plan->name.' membership';
    }

    public function paymentCategory(): string
    {
        return 'Membership';
    }

    public function paymentInvoicePrefix(): string
    {
        return 'MEM';
    }

    /**
     * Renewing members return to the portal; new members, who registered without logging in,
     * return to the signed status page of their application, which shows their member ID.
     */
    public function paymentReturnUrl(): string
    {
        return $this->isRenewal()
            ? route('portal')
            : URL::signedRoute('memberships.status', $this);
    }

    /**
     * Where the member pays: renewing members pay from their checkout after logging in; new members,
     * who cannot log in until they have paid, pay from the signed status page of their application.
     */
    public function paymentLinkUrl(): string
    {
        return $this->isRenewal()
            ? route('memberships.checkout', $this)
            : URL::signedRoute('memberships.status', $this);
    }

    public function paymentSuccessMessage(): string
    {
        if ($this->needsPayment()) {
            return 'Payment received, but it is less than the fee of the membership you chose. Please contact the committee to complete your registration.';
        }

        return $this->isRenewal()
            ? 'Payment received. Your membership has been renewed.'
            : 'Payment received. Your membership is active, and your member ID and password have been sent by SMS.';
    }

    /**
     * A paid membership activates at once, with no committee check: new members get their
     * member ID and password by SMS, and renewals start when the previous period ends.
     * A payment opened before the applicant switched to a dearer plan does not cover the new fee,
     * so the membership stays unpaid for the committee to sort out.
     */
    public function markAsPaid(Payment $payment): void
    {
        if ($this->status !== MembershipStatus::PendingPayment) {
            return;
        }

        if ($payment->amount < $this->amount) {
            Log::warning('Membership payment is lower than the fee due', ['invoice_number' => $payment->tran_id, 'paid' => $payment->amount, 'due' => $this->amount]);

            return;
        }

        if ($this->isRenewal()) {
            $this->activateRenewal();

            return;
        }

        $this->activateNew();
    }

    /**
     * Start a new member's membership today and send their login details; no committee check is needed.
     */
    public function activateNew(): void
    {
        $this->activate(startsAt: now(), verifiedBy: null);
    }

    /**
     * Activate a verified membership; the committee may backdate it when entering an existing member,
     * and may hold back the login details of a member who has no password yet.
     */
    public function approve(User $admin, ?CarbonInterface $startsAt = null, bool $sendLoginDetails = true): void
    {
        $this->activate(startsAt: $startsAt ?? now(), verifiedBy: $admin, sendLoginDetails: $sendLoginDetails);
    }

    /**
     * A renewal starts when the membership it renews runs out, so paying early loses no time.
     * Upgrading to a lifetime plan starts at once.
     */
    public function activateRenewal(): void
    {
        $previousExpiry = $this->renewalOf?->expires_at;

        $startsAt = ! $this->plan->isLifetime() && $previousExpiry !== null && $previousExpiry->isFuture()
            ? $previousExpiry
            : now();

        $this->activate(startsAt: $startsAt, verifiedBy: null);
    }

    private function activate(CarbonInterface $startsAt, ?User $verifiedBy, bool $sendLoginDetails = true): void
    {
        $this->forceFill([
            'status' => MembershipStatus::Active,
            'starts_at' => $startsAt,
            'expires_at' => $this->plan->isLifetime() ? null : $startsAt->copy()->addMonths($this->plan->duration_months),
            'verified_at' => now(),
            'verified_by' => $verifiedBy?->id,
            'rejection_reason' => null,
        ])->save();

        $accounts = app(MemberAccounts::class);
        $accounts->issueNumber($this->user, $this->plan);

        // Members who registered without a password get their login details now.
        if ($sendLoginDetails && $this->user->password === null) {
            $accounts->sendLoginDetails($this->user);
        }

        $this->user->notify(new MembershipActivated($this));

        $this->eventRegistrations()
            ->where('status', EventRegistrationStatus::AwaitingVerification)
            ->get()
            ->each(fn (EventRegistration $registration) => $registration->confirm());
    }

    public function reject(User $admin, string $reason): void
    {
        $this->forceFill([
            'status' => MembershipStatus::Rejected,
            'verified_at' => now(),
            'verified_by' => $admin->id,
            'rejection_reason' => $reason,
        ])->save();

        $this->user->notify(new MembershipRejected($this));

        // Seats booked with this membership are released; the committee refunds what was paid.
        $this->eventRegistrations()
            ->where('status', EventRegistrationStatus::AwaitingVerification)
            ->get()
            ->each(fn (EventRegistration $registration) => $registration->cancel());
    }
}
