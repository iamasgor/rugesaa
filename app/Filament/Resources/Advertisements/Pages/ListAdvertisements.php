<?php

namespace App\Filament\Resources\Advertisements\Pages;

use App\Enums\DonationStatus;
use App\Filament\Resources\Advertisements\AdvertisementResource;
use App\Models\Advertisement;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAdvertisements extends ListRecords
{
    protected static string $resource = AdvertisementResource::class;

    /**
     * Applications to verify come first.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $countsByStatus = Advertisement::query()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $tabs = [];

        foreach ([DonationStatus::PendingVerification, DonationStatus::Verified, DonationStatus::Rejected, DonationStatus::AwaitingPayment] as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->badge($countsByStatus->get($status->value, 0))
                ->badgeColor($status->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status));
        }

        return $tabs + ['all' => Tab::make('All')];
    }
}
