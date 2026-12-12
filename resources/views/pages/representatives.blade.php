<x-layouts.site title="Batch Representatives" active="representatives">
    <x-site.page-hero
        title="Batch Representatives"
        breadcrumb="Representatives"
        intro="Contact your batch representative for reunions, membership and alumni news." />

    <section aria-label="Batch representatives" class="mx-auto flex max-w-7xl flex-col gap-8 px-4 pt-14 pb-28 sm:px-8">
        <form id="search" method="GET" action="{{ route('representatives') }}#search" role="search" aria-label="Search representatives" class="scroll-mt-4 grid grid-cols-1 items-end gap-4 rounded-sm border border-line bg-card p-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
            <div class="flex flex-col gap-1.5">
                <label for="rep-phone" class="text-sm font-semibold">Mobile no.</label>
                <input id="rep-phone" name="phone" type="search" inputmode="tel" value="{{ $phone }}" placeholder="01XXXXXXXXX" class="min-h-12 rounded-xs border border-line-strong bg-white px-3.5 text-base focus:outline-2 focus:outline-offset-1 focus:outline-forest">
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="rep-year" class="text-sm font-semibold">Batch (passing year)</label>
                <select id="rep-year" name="year" class="min-h-12 rounded-xs border border-line-strong bg-white px-2.5 text-base focus:outline-2 focus:outline-offset-1 focus:outline-forest">
                    <option value="">All batches</option>
                    @foreach ($years as $year)
                        <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-3">
                <button type="submit" class="flex min-h-12 cursor-pointer items-center gap-2 rounded-xs bg-forest px-6 text-base font-bold text-paper hover:bg-ink">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg>
                    Search
                </button>
                @if ($selectedYear || $phone !== '')
                    <a href="{{ route('representatives') }}" class="flex min-h-12 items-center px-2 text-[15px] font-semibold">Clear</a>
                @endif
            </div>
        </form>

        @if ($representatives->isEmpty())
            <p class="rounded-sm bg-paper-dim p-6 text-base text-body">
                {{ $selectedYear || $phone !== '' ? 'No representative matches your search.' : 'Representatives will be listed here soon.' }}
            </p>
        @else
            <div class="overflow-x-auto rounded-sm border border-line bg-card">
                <table class="w-full text-left text-[15px]">
                    <thead class="bg-paper-dim font-mono text-xs tracking-widest text-muted uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Batch</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Name</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Mobile no.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($representatives as $representative)
                            <tr class="border-t border-line">
                                <td class="px-5 py-3.5 font-mono font-semibold text-amber-deep">{{ $representative->passing_year }}</td>
                                <td class="px-5 py-3.5 font-semibold">{{ $representative->name }}</td>
                                <td class="px-5 py-3.5"><a href="{{ $representative->telHref() }}" class="font-semibold">{{ $representative->phone }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div>{{ $representatives->links() }}</div>
        @endif
    </section>
</x-layouts.site>
