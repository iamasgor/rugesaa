@php
    $user = $profile->user;
@endphp

<x-layouts.site :title="$user->name" active="home">
    <div class="mx-auto flex max-w-3xl flex-col gap-6 px-4 pt-14 pb-28 sm:px-8">
        <nav aria-label="Breadcrumb" class="flex flex-wrap gap-2 font-mono text-[13px] tracking-wider text-muted">
            <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
            <a href="{{ route('home') }}#alumni-network">Alumni Directory</a><span aria-hidden="true">/</span>
            <span>{{ $user->name }}</span>
        </nav>

        <x-alumni.profile-card :profile="$profile" :viewer-is-member="$viewerIsMember" heading-tag="h1" class="rounded-xl border border-line bg-white p-6 sm:p-10" />
    </div>
</x-layouts.site>
