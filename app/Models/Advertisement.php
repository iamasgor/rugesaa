<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\AdvertisementSize;
use App\Enums\DonationPaymentMethod;
use App\Enums\DonationStatus;
use Database\Factories\AdvertisementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A business's application to advertise in the reunion souvenir, paid online or by bank.
 * Like a donation, its amount counts towards the funds once an admin verifies it, so it
 * shares the donation payment methods and statuses.
 *
 * @property int $id
 * @property string $business_name
 * @property string $contact_person
 * @property string $email
 * @property string $phone
 * @property string|null $address
 * @property string|null $website
 * @property AdvertisementSize $size
 * @property int $amount
 * @property string|null $ad_text
 * @property string|null $artwork_path
 * @property DonationPaymentMethod $payment_method
 * @property string|null $bank_name
 * @property string|null $bank_account_number
 * @property string|null $bank_branch_name
 * @property Carbon|null $payment_date
 * @property string|null $payment_slip_path
 * @property string|null $transaction_id
 * @property string|null $notes
 * @property DonationStatus $status
 * @property Carbon|null $paid_at
 * @property Carbon|null $verified_at
 * @property int|null $verified_by
 * @property string|null $rejection_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'business_name', 'contact_person', 'email', 'phone', 'address', 'website', 'size', 'amount', 'ad_text', 'artwork_path',
    'payment_method', 'bank_name', 'bank_account_number', 'bank_branch_name', 'payment_date', 'payment_slip_path', 'transaction_id', 'notes', 'status',
])]
class Advertisement extends Model implements Payable
{
    /** @use HasFactory<AdvertisementFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => AdvertisementSize::class,
            'amount' => 'integer',
            'payment_method' => DonationPaymentMethod::class,
            'payment_date' => 'date',
            'status' => DonationStatus::class,
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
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
     * @param  Builder<Advertisement>  $query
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
     * The reference shown to the advertiser, e.g. ADV-000123.
     */
    public function reference(): string
    {
        return 'ADV-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function artworkUrl(): ?string
    {
        return $this->artwork_path ? Storage::disk('public')->url($this->artwork_path) : null;
    }

    public function paymentSlipUrl(): ?string
    {
        return $this->payment_slip_path ? Storage::disk('public')->url($this->payment_slip_path) : null;
    }

    public function verify(User $admin): void
    {
        $this->forceFill([
            'status' => DonationStatus::Verified,
            'verified_at' => now(),
            'verified_by' => $admin->id,
            'paid_at' => $this->paid_at ?? now(),
            'rejection_reason' => null,
        ])->save();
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
        return 'RUGESAA advertisement: '.$this->business_name.' ('.$this->size->getLabel().')';
    }

    public function paymentCategory(): string
    {
        return 'Advertisement';
    }

    public function paymentInvoicePrefix(): string
    {
        return 'ADV';
    }

    public function paymentReturnUrl(): string
    {
        return route('advertise');
    }

    public function paymentSuccessMessage(): string
    {
        return 'Payment successful. Your advertisement application ('.$this->reference().') has been submitted. The administration will review it and let you know the decision. Thank you!';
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
