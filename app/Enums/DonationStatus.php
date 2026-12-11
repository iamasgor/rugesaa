<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DonationStatus: string implements HasColor, HasLabel
{
    /**
     * An online donation the donor has not finished paying.
     */
    case AwaitingPayment = 'awaiting_payment';

    /**
     * Paid online, or a bank payment reported by the donor: waiting for an admin.
     */
    case PendingVerification = 'pending_verification';

    case Verified = 'verified';

    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Awaiting payment',
            self::PendingVerification => 'Awaiting verification',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'gray',
            self::PendingVerification => 'warning',
            self::Verified => 'success',
            self::Rejected => 'danger',
        };
    }
}
