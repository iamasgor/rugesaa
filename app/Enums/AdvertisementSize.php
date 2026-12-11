<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Where and how large an advertisement appears in the reunion souvenir.
 */
enum AdvertisementSize: string implements HasLabel
{
    case FullPage = 'full_page';
    case HalfPage = 'half_page';
    case QuarterPage = 'quarter_page';
    case BackCover = 'back_cover';
    case InsideFrontCover = 'inside_front_cover';
    case InsideBackCover = 'inside_back_cover';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::FullPage => 'Full Page',
            self::HalfPage => 'Half Page',
            self::QuarterPage => 'Quarter Page',
            self::BackCover => 'Back Cover',
            self::InsideFrontCover => 'Inside Front Cover',
            self::InsideBackCover => 'Inside Back Cover',
            self::Other => 'Other / Custom',
        };
    }
}
