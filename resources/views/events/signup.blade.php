@php
    $user = auth()->user();
    $guestOptions = collect(range(0, $event->max_guests))
        ->mapWithKeys(fn (int $count): array => [$count => $count === 0 ? 'Just me' : 'Me + '.$count.' '.Str::plural('guest', $count)])
        ->all();
    $arrow = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>';
@endphp

<x-layouts.site :title="'Register — '.$event->title" active="events">
    <div class="mx-auto flex max-w-7xl flex-wrap items-start gap-x-16 gap-y-12 px-4 pt-14 pb-28 sm:px-8">
        <aside class="flex flex-[1_1_320px] flex-col gap-7 lg:sticky lg:top-30">
            <nav aria-label="Breadcrumb" class="flex flex-wrap gap-2 font-mono text-[13px] tracking-wider text-muted">
                <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
                <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a><span aria-hidden="true">/</span>
                <span>Register</span>
            </nav>
            <h1 class="text-[clamp(40px,4.4vw,60px)] leading-[0.98] font-extrabold tracking-tight">{{ $event->type->getLabel() }} registration</h1>
            <dl class="flex flex-col gap-3 rounded-sm border border-line bg-card p-5 text-[15px]">
                <div class="flex flex-col gap-0.5"><dt class="text-muted">Event</dt><dd class="font-semibold">{{ $event->title }}</dd></div>
                <div class="flex flex-col gap-0.5"><dt class="text-muted">When</dt><dd class="font-semibold">{{ $event->starts_at->format('l j F Y, g:i A') }}</dd></div>
                <div class="flex flex-col gap-0.5"><dt class="text-muted">Where</dt><dd class="font-semibold">{{ $event->venue }}</dd></div>
                <div class="flex flex-col gap-0.5"><dt class="text-muted">Fee</dt><dd class="font-semibold">{{ $event->feeLabel() }}</dd></div>
            </dl>
            <ol class="flex flex-col border-l-2 border-line">
                @foreach ([['Become a member', 'Registration is for members only. Not a member yet? Join first; your membership is active as soon as you pay, and your member ID and password arrive by SMS.'], ['Log in and register', 'Log in with your member ID and pay the registration fee. Your seat is confirmed as soon as you pay.']] as [$step, $detail])
                    <li class="relative flex flex-col gap-1 pl-6 {{ $loop->last ? '' : 'pb-5.5' }}">
                        <span aria-hidden="true" class="absolute top-0.5 -left-[9px] size-4 rounded-full border-2 border-forest bg-paper"></span>
                        <span class="text-base font-bold">{{ $step }}</span>
                        <span class="text-[15px] text-muted">{{ $detail }}</span>
                    </li>
                @endforeach
            </ol>
        </aside>

        <div class="min-w-0 flex-[999_1_560px]">
            @if ($user === null)
                <div class="flex flex-col gap-6 rounded-sm border border-line bg-card p-6 sm:p-10">
                    <div class="flex flex-col gap-2">
                        <h2 class="text-[22px] font-bold">Registration is for members only</h2>
                        <p class="text-[15px] leading-normal text-body">Log in with your member ID and password. You'll come straight back here to choose guests and pay the registration fee.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('events.signup.login', $event) }}" class="inline-flex min-h-14 items-center gap-2.5 rounded-xs bg-forest px-7 text-[17px] font-extrabold text-paper no-underline hover:bg-ink hover:text-paper">Log in to continue {!! $arrow !!}</a>
                        <a href="{{ route('password.request') }}" class="text-[15px] font-semibold">Forgot your password?</a>
                    </div>
                    <div class="flex flex-col gap-2 border-t border-line pt-6">
                        <h3 class="text-lg font-bold">Not a member yet?</h3>
                        <p class="text-[15px] leading-normal text-body">Become a member first, then log in and come back to register.</p>
                        <a href="{{ route('register') }}" class="text-[15px] font-semibold">Become a member →</a>
                    </div>
                </div>
            @elseif ($user->canRegisterForEvents())
                <form method="POST" action="{{ route('events.register', $event) }}" aria-label="Event registration" class="flex flex-col gap-8 rounded-sm border border-line bg-card p-6 sm:p-10">
                    @csrf
                    <div class="flex flex-col gap-2">
                        <h2 class="text-[22px] font-bold">Registering as {{ $user->name }}</h2>
                        <p class="text-[15px] leading-normal text-body">Your membership is active, so you pay only the registration fee.</p>
                    </div>

                    @php
                        $profile = $user->profile;
                        $membership = $user->currentMembership;
                        $memberDetails = array_filter([
                            'Name' => $user->name,
                            'Member ID' => $user->memberNumber(),
                            'Mobile' => $profile?->phone,
                            'Email' => $user->email,
                            'Degree' => $profile?->degree->getLabel(),
                            'Passing year' => $profile?->batch,
                            'Membership' => $membership ? $membership->plan->name.' · '.($membership->expires_at ? 'valid until '.$membership->expires_at->format('j M Y') : 'lifetime') : null,
                        ], fn (?string $value): bool => filled($value));
                    @endphp
                    <section aria-labelledby="member-details-title" class="flex flex-col gap-4 rounded-sm border border-line bg-white p-5">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h3 id="member-details-title" class="text-lg font-bold">Your details</h3>
                            <a href="{{ route('profile.edit') }}" class="text-sm font-semibold">Something wrong? Edit your profile →</a>
                        </div>
                        <dl class="grid grid-cols-1 gap-x-8 gap-y-3.5 text-[15px] sm:grid-cols-2">
                            @foreach ($memberDetails as $label => $value)
                                <div class="flex flex-col gap-0.5">
                                    <dt class="text-muted">{{ $label }}</dt>
                                    <dd class="font-semibold break-words">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>

                    @if ($event->max_guests > 0)
                        <x-form.select name="guests" label="Spouse / accompanying persons" :options="$guestOptions" />
                    @endif

                    <x-event.fee-summary :event="$event" />

                    <div class="flex justify-end">
                        <x-form.button>{{ $event->isFree() ? 'Register' : 'Proceed to payment' }} {!! $arrow !!}</x-form.button>
                    </div>
                </form>
            @else
                <div class="flex flex-col gap-4 rounded-sm border border-line bg-card p-6 sm:p-10">
                    <h2 class="text-[22px] font-bold">Your membership isn't active</h2>
                    <p class="text-[15px] leading-normal text-body">Registration is for active members only. Pay for or renew your membership from the members portal, then come back to register.</p>
                    <a href="{{ route('portal') }}" class="inline-flex min-h-14 w-fit items-center gap-2.5 rounded-xs bg-forest px-7 text-[17px] font-extrabold text-paper no-underline hover:bg-ink hover:text-paper">Go to the portal {!! $arrow !!}</a>
                </div>
            @endif
        </div>
    </div>
</x-layouts.site>
