<?php

use App\Models\MemberProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The public alumni list on the home page. Everyone sees name, passing year, member ID, work,
 * city and membership; email and full address are shown to logged-in members only.
 * Only members with a current membership who chose to appear in the directory are listed.
 */
new class extends Component {
    use WithPagination;

    /**
     * Membership type filter values and the plan codes they cover.
     */
    public const array MEMBERSHIP_TYPES = [
        'life' => ['label' => 'Life Member', 'badge' => 'Lifetime', 'codes' => ['LM']],
        'general' => ['label' => 'General Member', 'badge' => 'General', 'codes' => ['GM']],
        'youth' => ['label' => 'Youth Member', 'badge' => 'Youth', 'codes' => ['YM']],
    ];

    public string $search = '';

    public string $year = '';

    public string $type = '';

    /**
     * The member whose profile is open in the modal.
     */
    public ?int $selectedProfileId = null;

    public function showProfile(int $profileId): void
    {
        $this->selectedProfileId = $profileId;
    }

    public function closeProfile(): void
    {
        $this->selectedProfileId = null;
    }

    /**
     * The open profile, if it is still listed in the directory.
     */
    #[Computed]
    public function selectedProfile(): ?MemberProfile
    {
        if ($this->selectedProfileId === null) {
            return null;
        }

        return MemberProfile::query()
            ->listedInDirectory()
            ->with(['user', 'user.currentMembership.plan'])
            ->find($this->selectedProfileId);
    }

    public function applyFilters(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'year', 'type');
        $this->resetPage();
    }

    #[Computed]
    public function viewerIsMember(): bool
    {
        return (bool) Auth::user()?->hasMemberAccess();
    }

    /**
     * Passing years that have listed members, newest first.
     *
     * @return list<string>
     */
    #[Computed]
    public function years(): array
    {
        return MemberProfile::query()
            ->listedInDirectory()
            ->pluck('batch')
            ->map(fn (string $batch): string => substr($batch, 0, 4))
            ->filter(fn (string $year): bool => preg_match('/^\d{4}$/', $year) === 1)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * @return LengthAwarePaginator<int, MemberProfile>
     */
    #[Computed]
    public function profiles(): LengthAwarePaginator
    {
        $search = trim($this->search);
        $codes = self::MEMBERSHIP_TYPES[$this->type]['codes'] ?? null;

        return MemberProfile::query()
            ->listedInDirectory()
            ->with(['user:id,name,email,member_no', 'user.currentMembership.plan:id,code'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

                $query->where(function (Builder $query) use ($like): void {
                    $query->whereHas('user', function (Builder $user) use ($like): void {
                        $user->where('name', 'like', $like)
                            ->when($this->viewerIsMember, fn (Builder $user) => $user->orWhere('email', 'like', $like));
                    })
                        ->orWhere('position', 'like', $like)
                        ->orWhere('organization', 'like', $like);
                });
            })
            ->when(preg_match('/^\d{4}$/', $this->year) === 1, fn (Builder $query) => $query->where('batch', 'like', $this->year.'%'))
            ->when($codes, fn (Builder $query, array $codes) => $query->whereHas(
                'user.memberships',
                fn (Builder $membership) => $membership->current()->whereHas('plan', fn (Builder $plan) => $plan->whereIn('code', $codes)),
            ))
            ->orderByDesc('batch')
            ->orderBy('id')
            ->paginate(10, pageName: 'alumni');
    }

    /**
     * @return array{label: string, badge: string, codes: list<string>}|null
     */
    public function membershipType(MemberProfile $profile): ?array
    {
        $code = $profile->user->currentMembership?->plan->code;

        return collect(self::MEMBERSHIP_TYPES)->first(fn (array $type): bool => in_array($code, $type['codes'], true));
    }
};
?>

<div class="overflow-hidden rounded-xl border border-line bg-white shadow-[0_1px_3px_rgba(20,35,30,0.06)]">
    <form wire:submit="applyFilters" role="search" aria-label="Filter alumni" class="grid grid-cols-1 gap-3 border-b border-line bg-[#F7F8F4] p-4 sm:p-5 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
        <div class="relative">
            <label for="alumni-search" class="sr-only">Search alumni</label>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-muted"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg>
            <input id="alumni-search" type="search" wire:model="search" placeholder="{{ $this->viewerIsMember ? 'Search name, email, company...' : 'Search name, designation, company...' }}" class="min-h-12 w-full rounded-lg border border-line bg-white pr-4 pl-12 text-base focus:outline-2 focus:outline-offset-1 focus:outline-forest">
        </div>
        <div>
            <label for="alumni-year" class="sr-only">Passing year</label>
            <select id="alumni-year" wire:model="year" class="min-h-12 w-full rounded-lg border border-line bg-white px-4 text-base focus:outline-2 focus:outline-offset-1 focus:outline-forest">
                <option value="">Select Passing Year</option>
                @foreach ($this->years as $passingYear)
                    <option value="{{ $passingYear }}">{{ $passingYear }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="alumni-type" class="sr-only">Membership type</label>
            <select id="alumni-type" wire:model="type" class="min-h-12 w-full rounded-lg border border-line bg-white px-4 text-base focus:outline-2 focus:outline-offset-1 focus:outline-forest">
                <option value="">All Membership Types</option>
                @foreach ($this::MEMBERSHIP_TYPES as $value => $membershipType)
                    <option value="{{ $value }}">{{ $membershipType['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="flex min-h-12 flex-1 cursor-pointer items-center justify-center gap-2 rounded-lg bg-forest px-7 text-base font-bold text-paper hover:bg-ink md:flex-none">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 4h18l-7 8.5V19l-4 2v-8.5z"></path></svg>
                Filter
            </button>
            <button type="button" wire:click="resetFilters" aria-label="Reset filters" class="flex size-12 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-line-strong bg-white text-body hover:text-forest">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.3 5.7"></path><path d="M20 4v7h-7"></path></svg>
            </button>
        </div>
    </form>

    @if ($this->profiles->isEmpty())
        <p class="px-6 py-12 text-center text-base text-muted">No alumni match your filters.</p>
    @else
        <div wire:loading.class="opacity-60" class="overflow-x-auto transition-opacity">
            <table class="w-full min-w-[960px] text-left">
                <thead class="border-b border-line bg-[#F7F8F4] text-xs font-bold tracking-[0.08em] whitespace-nowrap text-muted uppercase">
                    <tr>
                        <th scope="col" class="px-6 py-4">Alumni Member</th>
                        <th scope="col" class="px-4 py-4">Passing Year</th>
                        <th scope="col" class="px-4 py-4">Membership ID</th>
                        <th scope="col" class="px-4 py-4">Professional Details</th>
                        <th scope="col" class="px-4 py-4">Location</th>
                        <th scope="col" class="px-4 py-4">Membership</th>
                        <th scope="col" class="px-6 py-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->profiles as $profile)
                        @php
                            $user = $profile->user;
                            $membershipType = $this->membershipType($profile);
                            $location = $this->viewerIsMember ? ($profile->address ?: $profile->location) : $profile->location;
                        @endphp
                        <tr wire:key="alumni-{{ $profile->id }}" class="border-b border-line last:border-b-0">
                            <td class="px-6 py-5">
                                <div class="flex items-center gap-4">
                                    @if ($profile->photoUrl())
                                        <img src="{{ $profile->photoUrl() }}" alt="" loading="lazy" class="size-14 shrink-0 rounded-full bg-paper-dim object-cover">
                                    @else
                                        <span aria-hidden="true" class="flex size-14 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-forest to-[#3E9B78] text-xl font-extrabold text-paper">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
                                    @endif
                                    <div class="flex min-w-0 flex-col gap-0.5">
                                        <span class="text-[17px] leading-snug font-bold">{{ $user->name }}</span>
                                        @if ($this->viewerIsMember && $user->email)
                                            <span class="truncate text-sm text-muted">{{ $user->email }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-5">
                                <span class="inline-flex items-center gap-1.5 rounded-md border border-line bg-[#F7F8F4] px-3 py-1.5 text-[15px] font-bold whitespace-nowrap">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="5" width="16" height="16" rx="2"></rect><path d="M4 10h16M9 3v4M15 3v4"></path></svg>
                                    {{ substr($profile->batch, 0, 4) }}
                                </span>
                            </td>
                            <td class="px-4 py-5">
                                <span class="inline-flex items-center gap-1.5 rounded-md border border-line bg-[#F7F8F4] px-3 py-1.5 font-mono text-[14px] font-bold whitespace-nowrap">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><circle cx="9" cy="12" r="2"></circle><path d="M14 10h4M14 14h3"></path></svg>
                                    {{ $user->memberNumber() }}
                                </span>
                            </td>
                            <td class="px-4 py-5">
                                <div class="flex flex-col gap-1">
                                    <span class="text-[16px] font-bold">{{ $profile->position ?: 'Not Specified' }}</span>
                                    <span class="flex items-start gap-1.5 text-sm text-muted">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="mt-0.5 shrink-0"><path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v4h2a2 2 0 0 1 2 2v10h-6v-4h-4v4zm4-14v2h2V7zm4 0v2h2V7zm-4 4v2h2v-2zm4 0v2h2v-2z"></path></svg>
                                        {{ $profile->organization ?: 'Not Specified' }}
                                    </span>
                                </div>
                            </td>
                            <td class="max-w-[260px] px-4 py-5">
                                @if (filled($location))
                                    <span class="flex items-start gap-1.5 text-[15px] leading-relaxed text-body">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="#C0392B" aria-hidden="true" class="mt-1 shrink-0"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7m0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5"></path></svg>
                                        {{ $location }}
                                    </span>
                                @else
                                    <span class="text-sm text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-5">
                                @if ($membershipType)
                                    <span @class([
                                        'inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-sm font-bold whitespace-nowrap',
                                        'border-[#F2D58A] bg-[#FDF3D7] text-[#8C4A0B]' => $membershipType['badge'] === 'Lifetime',
                                        'border-[#B9DCCB] bg-[#E6F4EC] text-forest' => $membershipType['badge'] === 'General',
                                        'border-[#C9D6F0] bg-[#EAF0FB] text-[#2C4A85]' => $membershipType['badge'] === 'Youth',
                                    ])>
                                        @if ($membershipType['badge'] === 'Lifetime')
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 7l4.5 4L12 4l4.5 7L21 7l-2 12H5z"></path></svg>
                                        @endif
                                        {{ $membershipType['badge'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-5 text-right">
                                <a href="{{ route('alumni.show', $profile) }}" wire:click.prevent="showProfile({{ $profile->id }})" wire:loading.class="opacity-60" wire:target="showProfile({{ $profile->id }})" class="inline-flex items-center gap-2 rounded-lg border border-[#B9DCCB] bg-[#EEF8F2] px-4 py-2.5 text-[15px] font-bold whitespace-nowrap text-forest no-underline hover:bg-[#DDF0E5] hover:text-forest">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><circle cx="9" cy="12" r="2"></circle><path d="M14 10h4M14 14h3"></path></svg>
                                    View Profile
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($this->profiles->hasPages())
            <div class="border-t border-line px-6 py-4">{{ $this->profiles->links(data: ['scrollTo' => '#alumni-network']) }}</div>
        @endif
    @endif
    @if ($this->selectedProfile)
        <div
            x-data="{
                closing: false,
                init() {
                    document.body.classList.add('overflow-hidden');
                    this.$nextTick(() => this.$refs.close.focus());
                },
                destroy() {
                    document.body.classList.remove('overflow-hidden');
                },
                close() {
                    if (this.closing) return;
                    this.closing = true;
                    setTimeout(() => $wire.closeProfile(), window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 170);
                },
            }"
            x-on:keydown.escape.window="close()"
            wire:key="alumni-modal-{{ $this->selectedProfile->id }}"
            role="dialog"
            aria-modal="true"
            aria-labelledby="alumni-modal-name"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div x-on:click="close()" aria-hidden="true" :class="closing ? 'animate-backdrop-out' : 'animate-backdrop-in'" class="absolute inset-0 animate-backdrop-in bg-ink/60 backdrop-blur-[2px] motion-reduce:animate-none"></div>
            <div :class="closing ? 'animate-modal-out' : 'animate-modal-in'" class="relative max-h-[90vh] w-full max-w-2xl animate-modal-in overflow-y-auto rounded-xl bg-white p-6 shadow-2xl sm:p-9 motion-reduce:animate-none">
                <span aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden rounded-xl motion-reduce:hidden">
                    <span class="absolute inset-y-0 left-0 w-1/3 animate-sheen bg-linear-to-r from-transparent via-white/70 to-transparent"></span>
                </span>
                <button type="button" x-ref="close" x-on:click="close()" aria-label="Close profile" class="absolute top-4 right-4 z-10 flex size-10 cursor-pointer items-center justify-center rounded-full text-muted hover:bg-paper-dim hover:text-ink">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
                </button>
                <x-alumni.profile-card :profile="$this->selectedProfile" :viewer-is-member="$this->viewerIsMember" heading-id="alumni-modal-name" />
            </div>
        </div>
    @endif
</div>
