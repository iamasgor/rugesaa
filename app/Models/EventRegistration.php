<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\EventRegistrationStatus;
use App\Enums\EventType;
use App\Notifications\EventRegistrationConfirmed;
use Database\Factories\EventRegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $event_id
 * @property int $user_id
 * @property int|null $membership_id
 * @property int $guests
 * @property int $amount
 * @property EventRegistrationStatus $status
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['guests', 'amount', 'status'])]
class EventRegistration extends Model implements Payable
{
    /** @use HasFactory<EventRegistrationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'guests' => 'integer',
            'amount' => 'integer',
            'status' => EventRegistrationStatus::class,
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The new or renewing membership this registration was booked alongside. Its fee is
     * paid together with the event fee, and the seat is confirmed once it is active.
     *
     * @return BelongsTo<Membership, $this>
     */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    /**
     * @return MorphMany<Payment, $this>
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function isConfirmed(): bool
    {
        return $this->status === EventRegistrationStatus::Confirmed;
    }

    public function isAwaitingVerification(): bool
    {
        return $this->status === EventRegistrationStatus::AwaitingVerification;
    }

    /**
     * Confirmed, or paid and waiting only for the committee to verify the membership.
     */
    public function isSettled(): bool
    {
        return $this->isConfirmed() || $this->isAwaitingVerification();
    }

    public function needsPayment(): bool
    {
        return $this->status === EventRegistrationStatus::PendingPayment && $this->paymentAmount() > 0;
    }

    /**
     * The unpaid fee of the membership booked alongside, or 0 once it has been paid.
     */
    public function membershipFeeDue(): int
    {
        return $this->membership?->needsPayment() ? $this->membership->amount : 0;
    }

    /**
     * Unpaid and free registrations can be cancelled online; paid ones need a refund from the committee.
     */
    public function canBeCancelledByMember(): bool
    {
        return $this->status === EventRegistrationStatus::PendingPayment
            || ($this->isSettled() && $this->amount === 0);
    }

    public function confirm(): void
    {
        $this->forceFill([
            'status' => EventRegistrationStatus::Confirmed,
            'confirmed_at' => now(),
            'cancelled_at' => null,
        ])->save();

        $this->user->notify(new EventRegistrationConfirmed($this));
    }

    /**
     * Confirm the seat, unless the membership booked alongside still waits for the committee.
     */
    public function settle(): void
    {
        if ($this->membership !== null && ! $this->membership->isCurrent()) {
            $this->forceFill([
                'status' => EventRegistrationStatus::AwaitingVerification,
                'cancelled_at' => null,
            ])->save();

            return;
        }

        $this->confirm();
    }

    public function cancel(): void
    {
        $this->forceFill([
            'status' => EventRegistrationStatus::Cancelled,
            'cancelled_at' => now(),
        ])->save();
    }

    public function paymentAmount(): int
    {
        return $this->amount + $this->membershipFeeDue();
    }

    public function paymentDescription(): string
    {
        return $this->membershipFeeDue() > 0
            ? 'RUGESAA '.$this->membership?->plan->name.' membership + event: '.$this->event->title
            : 'RUGESAA event: '.$this->event->title;
    }

    public function paymentCategory(): string
    {
        return 'Event';
    }

    /**
     * REU for a reunion, EVT for any other event.
     */
    public function paymentInvoicePrefix(): string
    {
        return $this->event->type === EventType::Reunion ? 'REU' : 'EVT';
    }

    /**
     * New members booked alongside their membership cannot log in yet, so they return to
     * the signed status page of their membership application instead of the event page.
     */
    public function paymentReturnUrl(): string
    {
        return $this->membership !== null
            ? $this->membership->paymentReturnUrl()
            : route('events.show', $this->event);
    }

    public function paymentSuccessMessage(): string
    {
        return $this->isAwaitingVerification()
            ? 'Payment received. Your seat is held, and your registration will be confirmed once your membership is active.'
            : "Payment received. You're registered — we've emailed your confirmation.";
    }

    /**
     * Money was taken, so settle the seat even if the member cancelled while paying.
     * A membership paid for in the same payment activates first, so the seat is confirmed straight away.
     */
    public function markAsPaid(Payment $payment): void
    {
        if ($this->membership?->needsPayment()) {
            $this->membership->markAsPaid($payment);
            $this->membership->refresh();
        }

        if (! $this->isSettled()) {
            $this->settle();
        }
    }
}
