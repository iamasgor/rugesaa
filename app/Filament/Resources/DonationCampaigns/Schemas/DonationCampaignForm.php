<?php

namespace App\Filament\Resources\DonationCampaigns\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DonationCampaignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->helperText('Shown in the "Select Donation Campaign" list on the donation form.')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('sort_order')
                    ->helperText('Lower numbers come first in the list.')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
                TextInput::make('description')
                    ->helperText('For admins; not shown on the form.')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Open for donations')
                    ->helperText('Turn off to remove it from the donation form. Past donations keep their campaign.')
                    ->default(true),
            ]);
    }
}
