@props(['profile', 'viewerIsMember' => false, 'headingId' => 'alumni-profile-name', 'headingTag' => 'h2'])

@php
    $user = $profile->user;
    $membership = $user->currentMembership;
@endphp

{{-- A listed member's profile, shown on the profile page and in the home page directory modal. Contact details are for members only. --}}
<article {{ $attributes->class(['flex flex-col gap-8']) }}>
    <header class="flex flex-wrap items-center gap-6">
        @if ($profile->photoUrl())
            <img src="{{ $profile->photoUrl() }}" alt="" class="size-28 rounded-full bg-paper-dim object-cover">
        @else
            <span aria-hidden="true" class="flex size-28 items-center justify-center rounded-full bg-linear-to-br from-forest to-[#3E9B78] text-4xl font-extrabold text-paper">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
        @endif
        <div class="flex flex-col gap-2">
            <{{ $headingTag }} id="{{ $headingId }}" class="text-[clamp(30px,4vw,42px)] leading-tight font-extrabold tracking-tight">{{ $user->name }}</{{ $headingTag }}>
            <p class="text-lg text-body">{{ $profile->workSummary() ?? 'Alumnus of the department' }}</p>
            @if ($membership)
                <span class="w-fit rounded-full bg-paper-dim px-3.5 py-1 text-sm font-bold text-forest">{{ $membership->plan->name }}</span>
            @endif
        </div>
    </header>

    <dl class="grid grid-cols-1 gap-x-8 gap-y-5 border-t border-line pt-8 text-[15px] sm:grid-cols-2">
        <div class="flex flex-col gap-1"><dt class="text-muted">Membership ID</dt><dd class="font-mono font-semibold">{{ $user->memberNumber() }}</dd></div>
        <div class="flex flex-col gap-1"><dt class="text-muted">Passing year</dt><dd class="font-semibold">{{ $profile->batch }}</dd></div>
        <div class="flex flex-col gap-1"><dt class="text-muted">Degree</dt><dd class="font-semibold">{{ $profile->degree->getLabel() }}</dd></div>
        <div class="flex flex-col gap-1"><dt class="text-muted">Designation</dt><dd class="font-semibold">{{ $profile->position ?: 'Not Specified' }}</dd></div>
        <div class="flex flex-col gap-1"><dt class="text-muted">Organization</dt><dd class="font-semibold">{{ $profile->organization ?: 'Not Specified' }}</dd></div>
        @if (filled($profile->location))
            <div class="flex flex-col gap-1"><dt class="text-muted">City</dt><dd class="font-semibold">{{ $profile->location }}</dd></div>
        @endif
        @if ($viewerIsMember)
            @if (filled($user->email))
                <div class="flex flex-col gap-1"><dt class="text-muted">Email</dt><dd class="font-semibold"><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></dd></div>
            @endif
            @if (filled($profile->address))
                <div class="flex flex-col gap-1 sm:col-span-2"><dt class="text-muted">Address</dt><dd class="font-semibold">{{ $profile->address }}</dd></div>
            @endif
        @endif
    </dl>

    @unless ($viewerIsMember)
        <p class="rounded-sm bg-paper-dim p-4 text-[15px] text-body">Contact details are visible to members. <a href="{{ route('login') }}" class="font-semibold">Log in</a> to see them.</p>
    @endunless
</article>
