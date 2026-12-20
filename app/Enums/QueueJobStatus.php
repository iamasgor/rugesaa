<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum QueueJobStatus: string implements HasColor, HasLabel
{
    case Processing = 'processing';
    case Processed = 'processed';
    case Retrying = 'retrying';
    case Failed = 'failed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Processing => 'Processing',
            self::Processed => 'Done',
            self::Retrying => 'Failed, will retry',
            self::Failed => 'Failed',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Processing => 'info',
            self::Processed => 'success',
            self::Retrying => 'warning',
            self::Failed => 'danger',
        };
    }
}
