<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DonationPaymentMethod: string implements HasLabel
{
    case Online = 'online';
    case BankTransfer = 'bank_transfer';
    case Beftn = 'beftn';
    case Rtgs = 'rtgs';
    case Npsb = 'npsb';
    case BankDeposit = 'bank_deposit';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Online => 'Online Payment',
            self::BankTransfer => 'Bank Transfer',
            self::Beftn => 'BEFTN',
            self::Rtgs => 'RTGS',
            self::Npsb => 'NPSB',
            self::BankDeposit => 'Bank Deposit',
            self::Other => 'Other',
        };
    }

    public function isOnline(): bool
    {
        return $this === self::Online;
    }
}
