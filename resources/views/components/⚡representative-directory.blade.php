<?php

use App\Models\BatchRepresentative;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The public list of batch representatives, searchable by mobile number and passing year
 * without reloading the page. The filters stay in the query string so a search can be shared.
 */
new class extends Component {
    use WithPagination;

    #[Url(except: '')]
    public string $phone = '';

    #[Url(except: '')]
    public string $year = '';

    public function applyFilters(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('phone', 'year');
        $this->resetPage();
    }

    /**
     * Passing years that have representatives, newest first.
     *
     * @return list<int>
     */
    #[Computed]
    public function years(): array
    {
        return BatchRepresentative::query()
            ->distinct()
            ->orderByDesc('passing_year')
            ->pluck('passing_year')
            ->all();
    }

    /**
     * The typed passing year, or null when the box is empty or does not hold a four-digit year.
     * A year without representatives still filters, so the search says nothing matched.
     */
    #[Computed]
    public function selectedYear(): ?int
    {
        $year = trim($this->year);

        return preg_match('/^\d{4}$/', $year) === 1 ? (int) $year : null;
    }

    #[Computed]
    public function isFiltered(): bool
    {
        return $this->selectedYear !== null || trim($this->phone) !== '';
    }

    /**
     * @return LengthAwarePaginator<int, BatchRepresentative>
     */
    #[Computed]
    public function representatives(): LengthAwarePaginator
    {
        $phone = trim($this->phone);

        return BatchRepresentative::query()
            ->when($this->selectedYear, fn ($query, int $year) => $query->where('passing_year', $year))
            ->when($phone !== '', fn ($query) => $query->wherePhoneMatches($phone))
            ->ordered()
            ->paginate(50);
    }
};
?>

<div id="search" class="flex scroll-mt-4 flex-col gap-8">
    <form wire:submit="applyFilters" role="search" aria-label="Search representatives" class="grid grid-cols-1 items-end gap-4 rounded-sm border border-line bg-card p-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
        <div class="flex flex-col gap-1.5">
            <label for="rep-phone" class="text-sm font-semibold">Mobile no.</label>
            <input id="rep-phone" type="search" inputmode="tel" wire:model="phone" placeholder="01XXXXXXXXX" class="min-h-12 rounded-xs border border-line-strong bg-white px-3.5 text-base focus:outline-2 focus:outline-offset-1 focus:outline-forest">
        </div>
        <div class="flex flex-col gap-1.5">
            <label for="rep-year" class="text-sm font-semibold">Batch (passing year)</label>
            <input id="rep-year" type="text" wire:model="year" list="rep-years" inputmode="numeric" maxlength="4" autocomplete="off" placeholder="All batches" class="min-h-12 rounded-xs border border-line-strong bg-white px-3.5 text-base focus:outline-2 focus:outline-offset-1 focus:outline-forest">
            <datalist id="rep-years">
                @foreach ($this->years as $passingYear)
                    <option value="{{ $passingYear }}" wire:key="rep-year-{{ $passingYear }}"></option>
                @endforeach
            </datalist>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="flex min-h-12 cursor-pointer items-center gap-2 rounded-xs bg-forest px-6 text-base font-bold text-paper hover:bg-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg>
                Search
            </button>
            @if ($this->isFiltered)
                <button type="button" wire:click="resetFilters" class="flex min-h-12 cursor-pointer items-center px-2 text-[15px] font-semibold text-forest hover:text-ink">Clear</button>
            @endif
        </div>
    </form>

    @if ($this->representatives->isEmpty())
        <p class="rounded-sm bg-paper-dim p-6 text-base text-body">
            {{ $this->isFiltered ? 'No representative matches your search.' : 'Representatives will be listed here soon.' }}
        </p>
    @else
        <div wire:loading.class="opacity-60" class="overflow-x-auto rounded-sm border border-line bg-card transition-opacity">
            <table class="w-full text-left text-[15px]">
                <thead class="bg-paper-dim font-mono text-xs tracking-widest text-muted uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Batch</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Name</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Mobile no.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->representatives as $representative)
                        <tr wire:key="representative-{{ $representative->id }}" class="border-t border-line">
                            <td class="px-5 py-3.5 font-mono font-semibold text-amber-deep">{{ $representative->passing_year }}</td>
                            <td class="px-5 py-3.5 font-semibold">{{ $representative->name }}</td>
                            <td class="px-5 py-3.5"><a href="{{ $representative->telHref() }}" class="font-semibold">{{ $representative->phone }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($this->representatives->hasPages())
            <div>{{ $this->representatives->links(data: ['scrollTo' => '#search']) }}</div>
        @endif
    @endif
</div>
