@php
    $bdt = fn (int $amount): string => 'BDT '.number_format($amount);
    $stats = [
        ['label' => 'Verified amount', 'value' => $bdt($combined['verified_amount']), 'note' => 'Total verified contributions'],
        ['label' => 'Pending amount', 'value' => $bdt($combined['pending_amount']), 'note' => 'Awaiting verification'],
        ['label' => 'Verified records', 'value' => number_format($combined['verified_count']), 'note' => 'Verified contributions'],
        ['label' => 'Pending records', 'value' => number_format($combined['pending_count']), 'note' => 'Pending contributions'],
    ];
    $ways = [
        [
            'title' => 'Personal Donation',
            'text' => 'Make a personal contribution to support our department, students, alumni activities and community development. Every contribution matters.',
            'totals' => $donations,
            'noun' => 'Donations',
            'href' => route('donate'),
            'action' => 'Make a Donation',
        ],
        [
            'title' => 'Advertisement',
            'text' => 'Promote your business or organization in our Reunion Souvenir and support the Geography & Environmental Studies alumni community.',
            'totals' => $advertisements,
            'noun' => 'Applications',
            'href' => route('advertise'),
            'action' => 'Advertise With Us',
        ],
    ];
@endphp

<x-layouts.site title="Funds Overview" active="donate">
    <x-site.page-hero title="Together We Can Make a Difference" breadcrumb="Funds Overview" intro="Every contribution creates an opportunity. Support the Geography & Environmental Studies community and help us build a stronger future together.">
        <div class="flex flex-wrap gap-3 pt-2">
            <a href="{{ route('donate') }}" class="flex min-h-12 items-center rounded-xs bg-amber px-6 text-base font-bold text-ink no-underline hover:bg-[#d0952c] hover:text-ink">Make a Donation</a>
            <a href="{{ route('advertise') }}" class="flex min-h-12 items-center rounded-xs border border-paper px-6 text-base font-bold text-paper no-underline hover:bg-paper hover:text-forest">Advertise With Us</a>
        </div>
    </x-site.page-hero>

    <div class="mx-auto flex max-w-7xl flex-col gap-16 px-4 pt-16 pb-28 sm:px-8">
        <section aria-labelledby="totals-title" class="flex flex-col gap-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-1.5">
                    <x-site.eyebrow>Fund overview</x-site.eyebrow>
                    <h2 id="totals-title" class="text-3xl font-extrabold">Donation Dashboard</h2>
                </div>
                <p class="font-mono text-[13px] text-muted">As of {{ now()->format('j M Y') }}</p>
            </div>
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($stats as $stat)
                    <div class="flex flex-col gap-1.5 rounded-xl border border-line bg-white p-6">
                        <dt class="font-mono text-xs tracking-wider text-muted uppercase">{{ $stat['label'] }}</dt>
                        <dd class="text-[28px] leading-tight font-extrabold tabular-nums">{{ $stat['value'] }}</dd>
                        <dd class="text-sm text-body">{{ $stat['note'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section aria-labelledby="ways-title" class="flex flex-col gap-6">
            <div class="flex flex-col gap-1.5">
                <x-site.eyebrow>Support our community</x-site.eyebrow>
                <h2 id="ways-title" class="text-3xl font-extrabold">Ways to Contribute</h2>
            </div>
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                @foreach ($ways as $way)
                    <article class="flex flex-col gap-5 rounded-xl border border-line bg-white p-6 sm:p-8">
                        <h3 class="text-2xl font-bold">{{ $way['title'] }}</h3>
                        <p class="text-[15px] leading-relaxed text-body">{{ $way['text'] }}</p>
                        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-sm bg-line">
                            @foreach ([
                                'Verified '.strtolower($way['noun']) => number_format($way['totals']['verified_count']),
                                'Verified amount' => $bdt($way['totals']['verified_amount']),
                                'Pending '.strtolower($way['noun']) => number_format($way['totals']['pending_count']),
                                'Pending amount' => $bdt($way['totals']['pending_amount']),
                            ] as $label => $value)
                                <div class="flex flex-col gap-0.5 bg-paper-dim px-4 py-3">
                                    <dt class="text-sm text-muted">{{ ucfirst($label) }}</dt>
                                    <dd class="font-bold tabular-nums">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <a href="{{ $way['href'] }}" class="self-start text-[15px] font-semibold">{{ $way['action'] }} →</a>
                    </article>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="recent-donations-title" class="flex flex-col gap-5">
            <div class="flex flex-col gap-1.5">
                <x-site.eyebrow>Personal contributions</x-site.eyebrow>
                <h2 id="recent-donations-title" class="text-2xl font-extrabold">Recent Verified Donations</h2>
            </div>
            @if ($recentDonations->isEmpty())
                <p class="rounded-xl border border-line bg-white p-6 text-base text-muted">Verified donations will appear here.</p>
            @else
                <div class="overflow-x-auto rounded-xl border border-line bg-white">
                    <table class="w-full text-left text-[15px]">
                        <thead class="border-b border-line bg-paper-dim text-sm text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Donor</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Campaign</th>
                                <th scope="col" class="px-5 py-3 text-right font-semibold">Amount</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Verified</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($recentDonations as $donation)
                                <tr>
                                    <td class="px-5 py-3 font-semibold">{{ $donation->name }}</td>
                                    <td class="px-5 py-3">{{ $donation->campaign->name ?? 'General fund' }}</td>
                                    <td class="px-5 py-3 text-right font-semibold tabular-nums">{{ $bdt($donation->amount) }}</td>
                                    <td class="px-5 py-3 font-mono text-[13px] whitespace-nowrap text-muted">{{ $donation->verified_at?->format('j M Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section aria-labelledby="recent-ads-title" class="flex flex-col gap-5">
            <div class="flex flex-col gap-1.5">
                <x-site.eyebrow>Advertisement contributions</x-site.eyebrow>
                <h2 id="recent-ads-title" class="text-2xl font-extrabold">Recent Verified Advertisements</h2>
            </div>
            @if ($recentAdvertisements->isEmpty())
                <p class="rounded-xl border border-line bg-white p-6 text-base text-muted">Verified advertisements will appear here.</p>
            @else
                <div class="overflow-x-auto rounded-xl border border-line bg-white">
                    <table class="w-full text-left text-[15px]">
                        <thead class="border-b border-line bg-paper-dim text-sm text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Business</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Advertisement</th>
                                <th scope="col" class="px-5 py-3 text-right font-semibold">Amount</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Verified</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($recentAdvertisements as $advertisement)
                                <tr>
                                    <td class="px-5 py-3 font-semibold">{{ $advertisement->business_name }}</td>
                                    <td class="px-5 py-3">{{ $advertisement->size->getLabel() }}</td>
                                    <td class="px-5 py-3 text-right font-semibold tabular-nums">{{ $bdt($advertisement->amount) }}</td>
                                    <td class="px-5 py-3 font-mono text-[13px] whitespace-nowrap text-muted">{{ $advertisement->verified_at?->format('j M Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section aria-labelledby="matters-title" class="flex flex-col gap-3 rounded-xl bg-forest p-8 text-paper">
            <h2 id="matters-title" class="text-2xl font-bold">Your Contribution Matters</h2>
            <p class="text-[17px] leading-relaxed text-mist">All personal donations and advertisement applications are subject to administrative verification. Only verified contributions are included in the official received fund amount. Your support helps us build a stronger RUGESAA community.</p>
        </section>
    </div>
</x-layouts.site>
