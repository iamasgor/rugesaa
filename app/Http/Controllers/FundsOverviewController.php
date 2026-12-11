<?php

namespace App\Http\Controllers;

use App\Enums\DonationStatus;
use App\Models\Advertisement;
use App\Models\Donation;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class FundsOverviewController extends Controller
{
    /**
     * Totals of verified and pending donations and advertisements, with the latest verified ones.
     * Only names, campaigns and amounts are shown: never contact details or transaction IDs.
     */
    public function __invoke(): View
    {
        $donations = $this->totals(Donation::class);
        $advertisements = $this->totals(Advertisement::class);

        return view('pages.funds-overview', [
            'donations' => $donations,
            'advertisements' => $advertisements,
            'combined' => [
                'verified_amount' => $donations['verified_amount'] + $advertisements['verified_amount'],
                'pending_amount' => $donations['pending_amount'] + $advertisements['pending_amount'],
                'verified_count' => $donations['verified_count'] + $advertisements['verified_count'],
                'pending_count' => $donations['pending_count'] + $advertisements['pending_count'],
            ],
            'recentDonations' => Donation::query()->verified()->latest('verified_at')->limit(10)->with('campaign:id,name')->get(['id', 'donation_campaign_id', 'name', 'amount', 'verified_at']),
            'recentAdvertisements' => Advertisement::query()->verified()->latest('verified_at')->limit(10)->get(['id', 'business_name', 'size', 'amount', 'verified_at']),
        ]);
    }

    /**
     * @param  class-string<Donation|Advertisement>  $model
     * @return array{verified_amount: int, verified_count: int, pending_amount: int, pending_count: int}
     */
    private function totals(string $model): array
    {
        /** @var Collection<string, object{aggregate_count: int|string, aggregate_amount: int|string|null}> $byStatus */
        $byStatus = $model::query()
            ->toBase()
            ->whereIn('status', [DonationStatus::Verified, DonationStatus::PendingVerification])
            ->selectRaw('status, count(*) as aggregate_count, sum(amount) as aggregate_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $verified = $byStatus->get(DonationStatus::Verified->value);
        $pending = $byStatus->get(DonationStatus::PendingVerification->value);

        return [
            'verified_amount' => (int) ($verified->aggregate_amount ?? 0),
            'verified_count' => (int) ($verified->aggregate_count ?? 0),
            'pending_amount' => (int) ($pending->aggregate_amount ?? 0),
            'pending_count' => (int) ($pending->aggregate_count ?? 0),
        ];
    }
}
