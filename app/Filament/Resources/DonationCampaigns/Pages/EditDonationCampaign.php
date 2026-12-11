<?php

namespace App\Filament\Resources\DonationCampaigns\Pages;

use App\Filament\Resources\DonationCampaigns\DonationCampaignResource;
use App\Models\DonationCampaign;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDonationCampaign extends EditRecord
{
    protected static string $resource = DonationCampaignResource::class;

    /**
     * A campaign with donations can only be closed, not deleted.
     */
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (DonationCampaign $record): bool => $record->donations()->exists()),
        ];
    }
}
