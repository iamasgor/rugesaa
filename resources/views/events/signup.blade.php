@php
    $user = auth()->user();
    $guestOptions = collect(range(0, $event->max_guests))
        ->mapWithKeys(fn (int $count): array => [$count => $count === 0 ? 'Just me' : 'Me + '.$count.' '.Str::plural('guest', $count)])
        ->all();
    $defaultPlanId = old('membership_plan_id', $plans->firstWhere('slug', 'general')?->id ?? $plans->first()?->id);
    $memberType = old('member_type', request()->query('member') === 'existing' ? 'existing' : 'new');
    $arrow = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>';
@endphp

<x-layouts.site :title="'Register — '.$event->title" active="events">
    <div class="mx-auto flex max-w-7xl flex-wrap items-start gap-x-16 gap-y-12 px-4 pt-14 pb-28 sm:px-8">
        <aside class="flex flex-[1_1_320px] flex-col gap-7 lg:sticky lg:top-6">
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
                @foreach ([['New member', 'Fill in your details and pay the membership and registration fees together. Your seat is confirmed once the committee verifies your membership.'], ['Existing member', 'Log in and pay only the registration fee. Your seat is confirmed as soon as you pay.']] as [$step, $detail])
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
                <div class="group flex flex-col gap-8 rounded-sm border border-line bg-card p-6 sm:p-10">
                    <fieldset class="flex flex-col gap-3.5">
                        <legend class="pb-4 text-[22px] font-bold">Are you an existing registered member?</legend>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach (['new' => ['New member', 'Membership + registration'], 'existing' => ['Existing member', 'Registration only']] as $value => [$title, $detail])
                                <label class="flex cursor-pointer flex-col gap-1.5 rounded-sm border border-line-strong bg-white p-4.5 has-checked:border-2 has-checked:border-forest has-checked:bg-paper-dim">
                                    <span class="flex items-center gap-2.5 text-base font-bold">
                                        <input type="radio" id="member-{{ $value }}" name="member_type_choice" value="{{ $value }}" @checked($memberType === $value) class="size-4.5 accent-forest">
                                        {{ $title }}
                                    </span>
                                    <span class="pl-7 text-[15px] text-body">{{ $detail }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="hidden flex-col gap-4 border-t border-line pt-8 group-has-[#member-existing:checked]:flex">
                        <h2 class="text-[22px] font-bold">Log in to register</h2>
                        <p class="text-[15px] leading-normal text-body">Log in with your member ID and password. You'll come straight back here to choose guests and pay the registration fee.</p>
                        <div class="flex flex-wrap items-center gap-4">
                            <a href="{{ route('events.signup.login', $event) }}" class="inline-flex min-h-14 items-center gap-2.5 rounded-xs bg-forest px-7 text-[17px] font-extrabold text-paper no-underline hover:bg-ink hover:text-paper">Log in to continue {!! $arrow !!}</a>
                            <a href="{{ route('password.request') }}" class="text-[15px] font-semibold">Forgot your password?</a>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('events.signup.store', $event) }}" enctype="multipart/form-data" aria-label="New member and event registration" class="hidden flex-col gap-10 border-t border-line pt-8 group-has-[#member-new:checked]:flex">
                        @csrf
                        <input type="hidden" name="member_type" value="new">

                        @if ($errors->any())
                            <div role="alert" class="rounded-sm border border-amber-deep bg-white px-5 py-4 text-[15px] text-amber-deep">
                                <strong>Please fix {{ $errors->count() === 1 ? 'the field' : $errors->count().' fields' }} marked below.</strong>
                            </div>
                        @endif

                        <x-form.plan-cards :plans="$plans" :default-plan-id="$defaultPlanId" />

                        <x-form.member-fields />

                        <fieldset class="flex flex-col gap-4.5">
                            <legend class="pb-4.5 text-[22px] font-bold">Registration &amp; Payment</legend>
                            @if ($event->max_guests > 0)
                                <x-form.select name="guests" label="Spouse / accompanying persons" :options="$guestOptions" />
                            @endif
                            <x-event.fee-summary :event="$event" />
                        </fieldset>

                        <div class="flex flex-col gap-4 border-t border-line pt-6">
                            <p class="text-sm text-muted">You'll pay by bKash, Nagad, Rocket, Upay or card through PayStation. Once the committee verifies your membership, your seat is confirmed and we send your member ID and password by SMS and email.</p>
                            <div class="flex justify-end">
                                <x-form.button>Proceed to payment {!! $arrow !!}</x-form.button>
                            </div>
                        </div>
                    </form>
                </div>
            @elseif ($user->canRegisterForEvents())
                <form method="POST" action="{{ route('events.register', $event) }}" aria-label="Event registration" class="flex flex-col gap-8 rounded-sm border border-line bg-card p-6 sm:p-10">
                    @csrf
                    <div class="flex flex-col gap-2">
                        <h2 class="text-[22px] font-bold">Registering as {{ $user->name }}</h2>
                        @if ($pendingMembership)
                            <p class="text-[15px] leading-normal text-body">
                                Your {{ $pendingMembership->plan->name }} membership is waiting for {{ $pendingMembership->needsPayment() ? 'payment' : 'verification' }}.
                                {{ $pendingMembership->needsPayment() ? 'Its fee is added below, so you pay both together.' : '' }}
                                Your seat is confirmed once the committee verifies your membership.
                            </p>
                        @else
                            <p class="text-[15px] leading-normal text-body">Your membership is active, so you pay only the registration fee.</p>
                        @endif
                    </div>

                    @if ($event->max_guests > 0)
                        <x-form.select name="guests" label="Spouse / accompanying persons" :options="$guestOptions" />
                    @endif

                    <x-event.fee-summary
                        :event="$event"
                        :membership-fee="$pendingMembership?->needsPayment() ? $pendingMembership->amount : 0"
                        :membership-label="$pendingMembership ? $pendingMembership->plan->name.' membership' : 'Membership fee'"
                    />

                    <div class="flex justify-end">
                        <x-form.button>{{ $event->isFree() && ! $pendingMembership?->needsPayment() ? 'Register' : 'Proceed to payment' }} {!! $arrow !!}</x-form.button>
                    </div>
                </form>
            @else
                <div class="flex flex-col gap-4 rounded-sm border border-line bg-card p-6 sm:p-10">
                    <h2 class="text-[22px] font-bold">Your membership isn't active</h2>
                    <p class="text-[15px] leading-normal text-body">Renew your membership from the members portal, then come back to register.</p>
                    <a href="{{ route('portal') }}" class="inline-flex min-h-14 w-fit items-center gap-2.5 rounded-xs bg-forest px-7 text-[17px] font-extrabold text-paper no-underline hover:bg-ink hover:text-paper">Go to the portal {!! $arrow !!}</a>
                </div>
            @endif
        </div>
    </div>
</x-layouts.site>
