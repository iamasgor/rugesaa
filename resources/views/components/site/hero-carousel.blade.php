@props(['slides'])

{{-- $slides: list of ['image' => URL, 'eyebrow' => ?string, 'title' => string, 'body' => ?string]; edited in the admin's Home page editor. --}}

<div {{ $attributes->class(['relative']) }} data-hero-carousel aria-roledescription="carousel" aria-label="Highlights">
    <div class="relative aspect-[1.08] overflow-hidden rounded-2xl border-[5px] border-white/12 bg-forest-deep shadow-[0_30px_60px_-20px_rgba(0,0,0,0.6)]">
        @foreach ($slides as $slide)
            <div
                data-hero-slide
                role="group"
                aria-roledescription="slide"
                aria-label="{{ $loop->iteration }} of {{ count($slides) }}"
                class="group absolute inset-0 z-0 opacity-0 transition-opacity duration-[1200ms] ease-in-out data-active:z-20 data-active:opacity-100 data-leaving:z-10 data-leaving:opacity-100 motion-reduce:duration-300"
                @if ($loop->first) data-active @else aria-hidden="true" @endif
            >
                <img src="{{ $slide['image'] }}" alt="" data-hero-image class="absolute inset-0 size-full scale-100 object-cover transition-transform duration-[7000ms] ease-out will-change-transform data-zoom:scale-110">
                <div aria-hidden="true" class="absolute inset-0 bg-[linear-gradient(180deg,rgba(16,41,31,0)_35%,rgba(16,41,31,0.55)_62%,rgba(16,41,31,0.92)_100%)]"></div>
                <div class="absolute inset-x-0 bottom-0 flex translate-y-4 flex-col items-start gap-3.5 px-8 pb-16 opacity-0 transition duration-700 ease-out group-data-active:translate-y-0 group-data-active:opacity-100 group-data-active:delay-300 motion-reduce:translate-y-0">
                    @if (filled($slide['eyebrow'] ?? null))
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/15 px-3.5 py-1.5 font-mono text-[11px] font-semibold tracking-[0.14em] text-amber uppercase backdrop-blur-sm">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M15.5 8.5l-2 5-5 2 2-5z" fill="#10291F"></path></svg>
                        {{ $slide['eyebrow'] }}
                    </span>
                    @endif
                    <p class="text-[clamp(26px,2.6vw,34px)] leading-[1.1] font-extrabold tracking-tight text-white text-balance">{{ $slide['title'] }}</p>
                    @if (filled($slide['body'] ?? null))
                        <p class="text-base leading-normal text-mist">{{ $slide['body'] }}</p>
                    @endif
                </div>
            </div>
        @endforeach

        @if (count($slides) > 1)
            <button type="button" data-hero-prev aria-label="Previous slide" class="absolute top-1/2 left-3 flex size-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-ink/45 text-white backdrop-blur-sm hover:bg-ink/70 focus-visible:outline-2 focus-visible:outline-amber">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"></path></svg>
            </button>
            <button type="button" data-hero-next aria-label="Next slide" class="absolute top-1/2 right-3 flex size-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-ink/45 text-white backdrop-blur-sm hover:bg-ink/70 focus-visible:outline-2 focus-visible:outline-amber">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"></path></svg>
            </button>
            <div class="absolute bottom-6 left-8 flex gap-2">
                @foreach ($slides as $slide)
                    <button type="button" data-hero-dot aria-label="Go to slide {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif @class(['h-1 cursor-pointer rounded-full transition-all duration-300', 'w-9 bg-amber' => $loop->first, 'w-6 bg-white/55 hover:bg-white' => ! $loop->first])></button>
                @endforeach
            </div>
        @endif
    </div>
</div>
