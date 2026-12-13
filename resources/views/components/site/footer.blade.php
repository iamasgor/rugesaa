<footer class="relative overflow-hidden bg-forest-deep text-mist">
    <svg viewBox="0 0 600 400" preserveAspectRatio="xMaxYMax slice" aria-hidden="true" class="pointer-events-none absolute right-0 bottom-0 h-[420px] w-[640px] max-w-full">
        <g transform="translate(520 360)" fill="none" stroke="#F2F3EC" stroke-opacity="0.08" stroke-width="1">
            @foreach ([[0.5, 0], [1, 8], [1.5, 16], [2, 24], [2.5, 32], [3, 40], [3.5, 48]] as [$scale, $rotate])
                <path transform="scale({{ $scale }}) rotate({{ $rotate }})" vector-effect="non-scaling-stroke" d="M0,-100C60,-105,110,-60,105,0C100,55,70,95,10,100C-50,105,-105,70,-100,10C-95,-50,-60,-95,0,-100Z"></path>
            @endforeach
        </g>
    </svg>
    <div class="relative mx-auto flex max-w-7xl flex-col gap-14 px-4 pt-18 pb-8 sm:px-8">
        <div class="grid grid-cols-1 gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-5">
            <div class="flex max-w-md flex-col gap-4 sm:col-span-2">
                <span class="text-[28px] font-extrabold tracking-tight text-paper">RUGESAA</span>
                <p class="text-[15px] leading-relaxed text-mist-dim">Rajshahi University Geography &amp; Environmental Studies Alumni Association, Department of Geography &amp; Environmental Studies, University of Rajshahi.</p>
            </div>
            <nav aria-label="Association" class="flex flex-col gap-2.5 text-[15px]">
                <span class="font-mono text-xs tracking-widest text-amber uppercase">Association</span>
                <a href="{{ route('about') }}" class="text-mist no-underline hover:text-amber">About us</a>
                <a href="{{ route('news.index') }}" class="text-mist no-underline hover:text-amber">Latest news</a>
                <a href="{{ route('contact') }}" class="text-mist no-underline hover:text-amber">Contact us</a>
            </nav>
            <nav aria-label="Engage" class="flex flex-col gap-2.5 text-[15px]">
                <span class="font-mono text-xs tracking-widest text-amber uppercase">Engage</span>
                <a href="{{ route('events.index') }}" class="text-mist no-underline hover:text-amber">Reunion</a>
                <a href="{{ route('gallery.index') }}" class="text-mist no-underline hover:text-amber">Memories</a>
                <a href="{{ route('directory') }}" class="text-mist no-underline hover:text-amber">Alumni directory</a>
                <a href="{{ route('donate') }}" class="text-mist no-underline hover:text-amber">Donation</a>
            </nav>
            <nav aria-label="Members" class="flex flex-col gap-2.5 text-[15px]">
                <span class="font-mono text-xs tracking-widest text-amber uppercase">Members</span>
                <a href="{{ route('register') }}" class="text-mist no-underline hover:text-amber">Membership</a>
                <a href="{{ route('portal') }}" class="text-mist no-underline hover:text-amber">Members portal</a>
            </nav>
        </div>
        <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-5 border-t border-forest-line pt-6 text-[13px] text-mist-dim">
            <p class="max-w-xl">© {{ now()->year }} Rajshahi University Geography &amp; Environmental Studies Alumni Association.<br>All rights reserved.</p>
            <div class="flex flex-col gap-1 sm:text-right">
                <p>Designed &amp; Developed with <span role="img" aria-label="love">❤️</span> by <a href="tel:+8801723995588" title="Call +8801723995588" class="font-semibold text-mist no-underline hover:text-amber">Ali Asgor</a></p>
                <p>MS-2012 | Proud Alumnus of the Department</p>
            </div>
        </div>
    </div>
</footer>
