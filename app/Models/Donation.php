<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\Degree;
use App\Enums\DonationPaymentMethod;
use App\Enums\DonationStatus;
use App\Notifications\DonationReceived;
use Database\Factories\DonationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * A one-off gift to one of the association's funds (campaigns), from a member or a visitor,
 * paid online or by bank. It counts towards the fund once an admin verifies it.
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $donation_campaign_id
 * @property int $amount
 * @property string $name
 * @property string|null $email
 * @property string $phone
 * @property Degree|null $degree
 * @property int|null $passing_year
 * @property DonationPaymentMethod $payment_method
 * @property string|null $bank_name
 * @property string|null $bank_account_number
 * @property string|null $bank_branch_name
 * @property Carbon|null $payment_date
 * @property string|null $payment_slip_path
 * @property string|null $transaction_id
 * @property string|null $notes
 * @property DonationStatus $status
 * @property Carbon|null $verified_at
 * @property int|null $verified_by
 * @property string|null $rejection_reason
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'donation_campaign_id', 'amount', 'name', 'email', 'phone', 'degree', 'passing_year', 'payment_method',
    'bank_name', 'bank_account_number', 'bank_branch_name', 'payment_date', 'payment_slip_path', 'transaction_id', 'notes', 'status',
])]
class Donation extends Model implements Payable
{
    /** @use HasFactory<DonationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'degree' => Degree::class,
            'passing_year' => 'integer',
            'payment_method' => DonationPaymentMethod::class,
            'payment_date' => 'date',
            'status' => DonationStatus::class,
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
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
     * @return BelongsTo<DonationCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(DonationCampaign::class, 'donation_campaign_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return MorphMany<Payment, $this>
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /**
     * @param  Builder<Donation>  $query
     */
    public function scopePaid(Builder $query): void
    {
        $query->whereNotNull('paid_at');
    }

    /**
     * @param  Builder<Donation>  $query
     */
    public function scopeVerified(Builder $query): void
    {
        $query->where('status', DonationStatus::Verified);
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    /**
     * The reference shown to the donor, e.g. DON-000123.
     */
    public function reference(): string
    {
        return 'DON-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function paymentSlipUrl(): ?string
    {
        return $this->payment_slip_path ? Storage::disk('public')->url($this->payment_slip_path) : null;
    }

    /**
     * Add the donation to the fund and send the donor a receipt, if they gave an email.
     */
    public function verify(User $admin): void
    {
        $this->forceFill([
            'status' => DonationStatus::Verified,
            'verified_at' => now(),
            'verified_by' => $admin->id,
            'paid_at' => $this->paid_at ?? now(),
            'rejection_reason' => null,
        ])->save();

        if (filled($this->email)) {
            Notification::route('mail', [$this->email => $this->name])->notify(new DonationReceived($this));
        }
    }

    public function reject(User $admin, string $reason): void
    {
        $this->forceFill([
            'status' => DonationStatus::Rejected,
            'verified_at' => now(),
            'verified_by' => $admin->id,
            'rejection_reason' => $reason,
        ])->save();
    }

    public function paymentAmount(): int
    {
        return $this->amount;
    }

    public function paymentDescription(): string
    {
        return 'RUGESAA donation: '.($this->campaign->name ?? 'General fund');
    }

    public function paymentCategory(): string
    {
        return 'Donation';
    }

    public function paymentInvoicePrefix(): string
    {
        return 'DON';
    }

    public function paymentReturnUrl(): string
    {
        return route('donate');
    }

    public function paymentSuccessMessage(): string
    {
        return 'Payment successful. Your donation of BDT '.number_format($this->amount).' ('.$this->reference().') has been received and will be added to the fund once the admin verifies it. Thank you for your generous contribution!';
    }

    public function markAsPaid(Payment $payment): void
    {
        if ($this->isPaid()) {
            return;
        }

        $this->forceFill([
            'paid_at' => now(),
            'status' => DonationStatus::PendingVerification,
            'transaction_id' => $this->transaction_id ?? $payment->val_id ?? $payment->tran_id,
        ])->save();
    }
}
