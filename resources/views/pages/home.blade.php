@php
    $sectionTitle = 'text-[clamp(34px,4vw,52px)] leading-[1.02] font-extrabold tracking-tight';
    $defaultSlideImages = ['images/department.jpg', 'images/reunion.jpg', 'images/hero.jpg'];
    $heroSlides = collect($content['carousel']['slides'] ?? [])
        ->values()
        ->map(fn (array $slide, int $index): array => [
            ...$slide,
            'image' => App\Enums\SitePage::imageUrl($slide['image'] ?? null, $defaultSlideImages[$index % count($defaultSlideImages)]),
        ])
        ->all();
    ['hero' => $hero, 'engage' => $engage, 'events' => $eventsCopy, 'news' => $newsCopy, 'join' => $join, 'contact' => $contactCopy] = $content;
@endphp

<x-layouts.site active="home">
    @if (($content['announcement']['enabled'] ?? false) && filled($content['announcement']['message'] ?? null))
        <div role="status" class="bg-amber text-ink">
            <p class="mx-auto flex max-w-7xl items-center justify-center gap-2.5 px-4 py-2.5 text-center text-[15px] font-semibold sm:px-8">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="M12 9v4M12 17h.01"></path><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"></path></svg>
                {{ $content['announcement']['message'] }}
            </p>
        </div>
    @endif

    <section aria-labelledby="hero-title" class="relative flex min-h-[660px] items-end overflow-hidden bg-forest text-paper">
        <img src="{{ App\Enums\SitePage::imageUrl($hero['image'], 'images/hero.jpg') }}" alt=""" class="absolute inset-0 size-full object-cover object-[center_58%]">
        <div aria-hidden="true" class="absolute inset-0 bg-[linear-gradient(90deg,rgba(16,41,31,0.9)_0%,rgba(16,41,31,0.72)_42%,rgba(16,41,31,0.12)_78%)] lg:bg-[linear-gradient(110deg,rgba(16,41,31,0.94)_0%,rgba(16,41,31,0.86)_50%,rgba(29,67,55,0.8)_100%)]"></div>
        <x-site.contours viewBox="0 0 900 640" aspect="xMinYMax slice" origin="120 600" :rings="[[0.6, 0], [1.1, 8], [1.6, 16], [2.1, 24], [2.6, 32], [3.1, 40], [3.6, 48]]" />
        <div class="relative mx-auto grid w-full max-w-7xl grid-cols-1 items-center gap-14 px-4 pt-34 pb-24 sm:px-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,500px)]">
            <div class="flex max-w-2xl flex-col gap-6">
                @if (filled($hero['eyebrow']))
                    <x-site.eyebrow tone="text-amber">{{ $hero['eyebrow'] }}</x-site.eyebrow>
                @endif
                <h1 id="hero-title" class="text-[clamp(52px,7vw,104px)] leading-[0.95] font-extrabold tracking-tighter text-balance">{{ $hero['title'] }}</h1>
                <p class="text-xl leading-relaxed text-pretty text-[#E6EDE7]">{{ $hero['intro'] }}</p>
                <div class="flex flex-wrap gap-3 pt-1">
                    <a href="{{ $featuredEvent?->isOpenForRegistration() ? route('events.signup.login', $featuredEvent) : ($featuredEvent ? route('events.show', $featuredEvent) : route('events.index')) }}" class="flex min-h-13 items-center gap-2.5 rounded-xs bg-amber px-6.5 text-[17px] font-bold text-ink no-underline hover:text-ink">
                        Reunion Register
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                    </a>
                    <a href="{{ route('register') }}" class="flex min-h-13 items-center rounded-xs border-[1.5px] border-mist px-6.5 text-[17px] font-semibold text-paper no-underline hover:text-amber">Get Membership</a>
                </div>
            </div>
            @if (count($heroSlides) > 0)
                <x-site.hero-carousel :slides="$heroSlides" class="hidden w-full lg:block" />
            @endif
        </div>
    </section>

    <section id="alumni-network" aria-labelledby="network-title" class="mx-auto flex max-w-7xl scroll-mt-6 flex-col gap-10 px-4 py-18 sm:px-8">
        <div class="flex flex-col items-center gap-4 text-center">
            <x-site.eyebrow>Find your batchmates</x-site.eyebrow>
            <h2 id="network-title" class="{{ $sectionTitle }}">Alumni Directory</h2>
            <p class="max-w-xl text-[17px] leading-relaxed text-body">Search verified members by name, passing year or membership type.</p>
        </div>
        <livewire:alumni-network />
    </section>

    @php
        $statCategories = ['general' => 'Total General Member', 'life' => 'Total Life Member', 'youth' => 'Total Youth Member'];
        $chartSeries = ['life' => ['label' => 'Life Member', 'color' => '#D08A10'], 'general' => ['label' => 'General Member', 'color' => '#2F855F']];
        $chartYears = collect($alumniStatistics['years'])
            ->filter(fn (array $row): bool => $row['life'] + $row['general'] > 0)
            ->sortBy('year')
            ->values()
            ->all();
        $chartMax = max([1, ...array_column($chartYears, 'life'), ...array_column($chartYears, 'general')]);
        $chartStep = (int) max(1, ceil($chartMax / 4));
        $chartTop = (int) (ceil($chartMax / $chartStep) * $chartStep);
        $chartTicks = range(0, $chartTop, $chartStep);
    @endphp
    <section aria-labelledby="statistics-title" class="bg-[#ECEEE6]">
        <div class="mx-auto flex max-w-7xl flex-col gap-10 px-4 py-18 sm:px-8">
            <div class="flex flex-col items-center gap-3 text-center">
                <x-site.eyebrow>Alumni Statistics</x-site.eyebrow>
                <h2 id="statistics-title" class="{{ $sectionTitle }} max-w-3xl text-balance">Membership Overview</h2>
            </div>

            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                @foreach ($statCategories as $key => $label)
                    <div class="flex flex-col gap-2 border-b-4 border-forest bg-white px-7 py-8 text-center">
                        <dt class="font-mono text-[13px] tracking-[0.12em] text-muted uppercase">{{ $label }}</dt>
                        <dd class="text-[56px] leading-none font-extrabold text-forest">{{ number_format($alumniStatistics['totals'][$key]) }}</dd>
                    </div>
                @endforeach
            </dl>

            @if ($chartYears !== [])
                <figure class="flex flex-col gap-5 rounded-sm border border-line bg-white p-5 sm:p-7">
                    <figcaption class="flex flex-wrap items-center justify-between gap-3">
                        <span class="text-lg font-bold">Life and General members by passing year</span>
                        <span class="flex gap-5 text-sm text-body">
                            @foreach ($chartSeries as $series)
                                <span class="flex items-center gap-2"><span aria-hidden="true" class="size-3 rounded-[3px]" style="background-color: {{ $series['color'] }}"></span>{{ $series['label'] }}</span>
                            @endforeach
                        </span>
                    </figcaption>

                    <div class="flex gap-2" aria-hidden="true">
                        <div class="relative mt-7 h-64 w-7 shrink-0 text-right font-mono text-xs text-muted">
                            @foreach ($chartTicks as $tick)
                                <span class="absolute right-0 translate-y-1/2" style="bottom: {{ $tick / $chartTop * 100 }}%">{{ $tick }}</span>
                            @endforeach
                        </div>
                        <div class="min-w-0 flex-1 overflow-x-auto pt-7 pb-1">
                            <div class="relative h-64" style="min-width: {{ count($chartYears) * 64 }}px">
                                @foreach ($chartTicks as $tick)
                                    <span class="absolute inset-x-0 h-px {{ $tick === 0 ? 'bg-line-strong' : 'bg-line' }}" style="bottom: {{ $tick / $chartTop * 100 }}%"></span>
                                @endforeach
                                <div class="absolute inset-0 flex">
                                    @foreach ($chartYears as $row)
                                        <div class="group relative flex flex-1 items-end justify-center gap-0.5">
                                            @foreach ($chartSeries as $key => $series)
                                                <div class="relative flex h-full w-6 items-end">
                                                    <div class="relative w-full rounded-t-[4px]" style="height: {{ $row[$key] / $chartTop * 100 }}%; background-color: {{ $series['color'] }}">
                                                        @if ($row[$key] > 0)
                                                            <span class="absolute inset-x-0 -top-5 text-center text-xs font-semibold text-body tabular-nums">{{ $row[$key] }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                            <div class="pointer-events-none absolute top-0 left-1/2 z-10 hidden -translate-x-1/2 rounded-xs bg-ink px-3 py-2 text-xs whitespace-nowrap text-paper shadow-lg group-hover:block">
                                                <span class="block font-mono font-semibold">{{ $row['year'] }}</span>
                                                @foreach ($chartSeries as $key => $series)
                                                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-[2px]" style="background-color: {{ $series['color'] }}"></span>{{ $series['label'] }}: {{ $row[$key] }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="flex pt-2 font-mono text-xs text-muted" style="min-width: {{ count($chartYears) * 64 }}px">
                                @foreach ($chartYears as $row)
                                    <span class="flex-1 text-center">{{ $row['year'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <table class="sr-only">
                        <caption>Life and General members by passing year</caption>
                        <thead><tr><th scope="col">Passing year</th>@foreach ($chartSeries as $series)<th scope="col">{{ $series['label'] }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($chartYears as $row)
                                <tr><th scope="row">{{ $row['year'] }}</th>@foreach ($chartSeries as $key => $series)<td>{{ $row[$key] }}</td>@endforeach</tr>
                            @endforeach
                        </tbody>
                    </table>
                </figure>
            @endif
        </div>
    </section>

    <section aria-labelledby="reunion-title" class="bg-forest text-paper">
        <div class="grid grid-cols-1 lg:grid-cols-2">
            <img src="{{ $featuredEvent?->coverImageUrl() ?? App\Enums\SitePage::imageUrl($eventsCopy['image'], 'images/reunion.jpg') }}" alt="" class="block size-full min-h-[460px] object-cover object-[center_85%]">
            <div class="flex flex-col justify-center gap-5 px-6 py-18 sm:px-16 lg:pr-[clamp(32px,6vw,96px)]">
                @if ($featuredEvent)
                    <x-site.eyebrow tone="text-amber">Next {{ strtolower($featuredEvent->type->getLabel()) }} · {{ $featuredEvent->starts_at->format('D j M Y') }}</x-site.eyebrow>
                    <h2 id="reunion-title" class="text-[clamp(36px,4.4vw,60px)] leading-none font-extrabold tracking-tight">{{ $featuredEvent->title }}</h2>
                    <p class="max-w-lg text-lg leading-relaxed text-mist">{{ $featuredEvent->summary }} {{ $featuredEvent->venue }}.</p>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('events.show', $featuredEvent) }}" class="flex min-h-13 items-center rounded-xs bg-amber px-6.5 text-[17px] font-bold text-ink no-underline hover:text-ink">Register now</a>
                        <a href="{{ route('events.index') }}" class="flex min-h-13 items-center rounded-xs border-[1.5px] border-mist-dim px-6.5 text-[17px] font-semibold text-paper no-underline hover:text-amber">All events</a>
                    </div>
                    @if ($moreEvents->isNotEmpty())
                        <div class="mt-3 flex flex-col">
                            <span class="pb-2.5 font-mono text-xs tracking-widest text-mist-dim uppercase">Also coming up</span>
                            @foreach ($moreEvents as $event)
                                <a href="{{ route('events.show', $event) }}" @class(['flex items-center gap-5 border-t border-[#3C5F53] py-3.5 text-paper no-underline hover:text-amber', 'border-b' => $loop->last])>
                                    <span class="flex-[0_0_64px] font-mono text-sm text-amber uppercase">{{ $event->starts_at->format('d M') }}</span>
                                    <span class="flex flex-col gap-0.5"><span class="text-[17px] font-semibold">{{ $event->title }}</span><span class="text-sm text-mist-dim">{{ $event->type->getLabel() }} · {{ $event->venue }}</span></span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                @else
                    <x-site.eyebrow tone="text-amber">{{ $eventsCopy['eyebrow'] }}</x-site.eyebrow>
                    <h2 id="reunion-title" class="text-[clamp(36px,4.4vw,60px)] leading-none font-extrabold tracking-tight">{{ $eventsCopy['title'] }}</h2>
                    <p class="max-w-lg text-lg leading-relaxed text-mist">{{ $eventsCopy['body'] }}</p>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('events.index') }}" class="flex min-h-13 items-center rounded-xs bg-amber px-6.5 text-[17px] font-bold text-ink no-underline hover:text-ink">See events</a>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section aria-labelledby="engage-title" class="bg-[#ECEEE6]">
        <div class="mx-auto flex max-w-7xl flex-col gap-12 px-4 py-18 sm:px-8">
            <div class="flex flex-col items-center gap-3 text-center">
                <x-site.eyebrow>{{ $engage['eyebrow'] }}</x-site.eyebrow>
                <h2 id="engage-title" class="text-[clamp(32px,3.6vw,46px)] leading-[1.05] font-extrabold tracking-tight">{{ $engage['title'] }}</h2>
            </div>
            @php
                $wayLinks = [
                    ['href' => route('directory'),
                        'icon' => '<circle cx="20" cy="20" r="13"></circle><path d="M29.5 29.5L42 42"></path><circle cx="20" cy="16.5" r="4"></circle><path d="M12.5 27a8.5 8.5 0 0 1 15 0"></path>'],
                    ['href' => route('events.index'),
                        'icon' => '<rect x="5" y="9" width="34" height="31" rx="3"></rect><path d="M5 18h34M14 5v8M30 5v8"></path><path d="M11 24h4M19 24h4M27 24h4M11 31h4M19 31h4"></path><circle cx="36" cy="36" r="7" fill="#FFFFFF"></circle><path d="M32.8 36l2.2 2.2 4-4.2"></path>'],
                    ['href' => route('register'),
                        'icon' => '<rect x="6" y="10" width="36" height="28" rx="3"></rect><circle cx="17" cy="22" r="5"></circle><path d="M10 33a7.5 7.5 0 0 1 14 0"></path><path d="M28 19h9M28 25h9M28 31h6"></path>'],
                ];
                $ways = collect(array_values($engage['items']))->take(count($wayLinks))->map(fn (array $item, int $index): array => $item + $wayLinks[$index]);
            @endphp
            <div class="grid grid-cols-1 gap-8 md:grid-cols-3">
                @foreach ($ways as $way)
                    <div class="flex flex-col items-center gap-5 border-b-4 border-forest bg-white px-7 pt-12 pb-11 text-center">
                        <svg width="68" height="68" viewBox="0 0 48 48" fill="none" stroke="#1D4337" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $way['icon'] !!}</svg>
                        <h3 class="mt-1 text-[23px] font-bold text-forest">{{ $way['title'] }}</h3>
                        <p class="text-base leading-normal text-body">{{ $way['body'] }}</p>
                        <a href="{{ $way['href'] }}" class="mt-auto flex min-h-13 items-center justify-center bg-forest px-6.5 text-sm font-bold tracking-[0.08em] text-white uppercase no-underline hover:bg-ink hover:text-white">{{ $way['cta'] }}</a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($latestPosts->isNotEmpty())
        <section aria-labelledby="news-title" class="mx-auto flex max-w-7xl flex-col gap-10 px-4 pt-18 sm:px-8">
            <div class="flex flex-col items-center gap-3 text-center">
                <x-site.eyebrow>{{ $newsCopy['eyebrow'] }}</x-site.eyebrow>
                <h2 id="news-title" class="{{ $sectionTitle }}">{{ $newsCopy['title'] }}</h2>
                <p class="max-w-xl text-[17px] leading-relaxed text-body">{{ $newsCopy['intro'] }}</p>
            </div>
            <ul class="flex flex-col border-t-2 border-ink">
                @foreach ($latestPosts as $post)
                    <li class="flex flex-wrap items-start gap-x-10 gap-y-5 border-b border-line py-8">
                        <div class="flex flex-[0_0_96px] flex-col font-mono text-muted"><span class="text-[26px] font-semibold text-ink uppercase">{{ $post->published_at->format('M') }}</span><span class="text-sm">{{ $post->published_at->format('Y') }}</span></div>
                        <div class="flex min-w-0 flex-[999_1_420px] flex-col items-start gap-3">
                            <x-site.eyebrow class="text-xs!">{{ $post->category->getLabel() }}</x-site.eyebrow>
                            <h3 class="text-[28px] leading-tight font-bold tracking-tight text-balance"><a href="{{ route('news.show', $post) }}" class="text-ink no-underline hover:underline">{{ $post->title }}</a></h3>
                            <p class="text-base leading-relaxed text-muted">{{ $post->excerpt }}</p>
                            <a href="{{ route('news.show', $post) }}" class="mt-1 flex min-h-11 items-center rounded-xs border-[1.5px] border-forest px-4.5 text-[15px] font-semibold text-forest no-underline" aria-label="Read article: {{ $post->title }}">Read article</a>
                        </div>
                        @if ($post->coverImageUrl())
                            <img src="{{ $post->coverImageUrl() }}" alt="{{ $post->cover_image_alt }}" class="block aspect-[3/2] w-full max-w-[360px] flex-[1_1_260px] rounded-sm bg-[#CBD6CC] object-cover">
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="flex justify-end">
                <a href="{{ route('news.index') }}" class="flex min-h-12 items-center rounded-xs bg-forest px-6 text-base font-bold text-paper no-underline hover:bg-ink hover:text-paper">All stories</a>
            </div>
        </section>
    @endif

    <section aria-labelledby="join-title" class="mx-auto max-w-7xl px-4 pt-18 sm:px-8">
        <div class="grid grid-cols-1 items-center gap-10 rounded-sm bg-ink p-8 text-paper sm:p-12 lg:grid-cols-2">
            <div class="flex flex-col gap-4">
                <x-site.eyebrow tone="text-amber">{{ $join['eyebrow'] }}</x-site.eyebrow>
                <h2 id="join-title" class="text-[clamp(32px,3.6vw,48px)] leading-[1.04] font-extrabold tracking-tight">{{ $join['title'] }}</h2>
                <p class="max-w-lg text-[17px] leading-relaxed text-mist">{{ $join['body'] }}</p>
                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="{{ route('register') }}" class="flex min-h-13 items-center rounded-xs bg-amber px-6.5 text-[17px] font-bold text-ink no-underline hover:text-ink">Register now</a>
                </div>
            </div>
            @if ($plans->isNotEmpty())
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($plans as $plan)
                        <div @class(['flex flex-col gap-2 rounded-sm p-6', 'border-2 border-amber' => $plan->isLifetime(), 'border border-[#3C5F53]' => ! $plan->isLifetime()])>
                            <x-site.eyebrow class="text-xs!" :tone="$plan->isLifetime() ? 'text-amber' : 'text-mist-dim'">{{ $plan->name }}</x-site.eyebrow>
                            <span class="text-[26px] font-extrabold">BDT {{ number_format($plan->price) }}<span class="text-[15px] font-medium text-mist-dim"> {{ $plan->isLifetime() ? 'once' : '/ year' }}</span></span>
                            @if ($plan->description)
                                <span class="text-[15px] leading-normal text-mist">{{ $plan->description }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section aria-labelledby="social-title" class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 py-18 text-center sm:px-8">
        <x-site.eyebrow>{{ $contactCopy['eyebrow'] }}</x-site.eyebrow>
        <h2 id="social-title" class="text-[clamp(30px,3.4vw,44px)] leading-[1.05] font-extrabold tracking-tight">{{ $contactCopy['title'] }}</h2>
        <p class="max-w-lg text-[17px] leading-relaxed text-body">{{ $contactCopy['body'] }}</p>
        <a href="{{ route('contact') }}" class="mt-2 flex min-h-12 items-center rounded-xs bg-forest px-6 text-base font-bold text-paper no-underline hover:bg-ink hover:text-paper">Contact the association</a>
        <x-site.social-links class="justify-center pt-2" />
    </section>

    <x-site.developer-card />
</x-layouts.site>
