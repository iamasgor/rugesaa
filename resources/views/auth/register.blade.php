@php
    $requestedPlan = $plans->firstWhere('slug', request()->query('plan'));
    $defaultPlanId = old('membership_plan_id', $requestedPlan?->id ?? $plans->first()?->id);
    $defaultPrice = (int) $plans->firstWhere('id', $defaultPlanId)?->price;
@endphp

<x-layouts.site title="Membership Registration" active="register">
    <div class="mx-auto flex max-w-7xl flex-wrap items-start gap-x-16 gap-y-12 px-4 pt-14 pb-28 sm:px-8">
        <aside class="flex flex-[1_1_320px] flex-col gap-7">
            <nav aria-label="Breadcrumb" class="flex flex-wrap gap-2 font-mono text-[13px] tracking-wider text-muted">
                <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>Membership Registration</span>
            </nav>
            <h1 class="text-[clamp(42px,4.6vw,64px)] leading-[0.98] font-extrabold tracking-tight">Join the alumni network</h1>
            <p class="text-lg leading-relaxed text-body">Register and pay online. After the committee verifies your details, we'll send your member ID and password by SMS and email.</p>
            <ol class="flex flex-col border-l-2 border-line">
                @foreach ([['Fill in the form', 'About three minutes.'], ['Pay the membership fee', 'bKash, Nagad, Rocket, Upay or card through PayStation.'], ['Get verified', 'The committee checks your details and sends your member ID and password.']] as $index => [$step, $detail])
                    <li class="relative flex flex-col gap-1 pl-6 {{ $loop->last ? '' : 'pb-5.5' }}">
                        <span aria-hidden="true" class="absolute top-0.5 -left-[9px] size-4 rounded-full border-2 border-forest {{ $index === 0 ? 'bg-amber' : 'bg-paper' }}"></span>
                        <span class="text-base font-bold">{{ $step }}</span>
                        <span class="text-[15px] text-muted">{{ $detail }}</span>
                    </li>
                @endforeach
            </ol>
            <div class="flex flex-col gap-2 rounded-sm bg-paper-dim p-5 text-[15px] leading-normal">
                <span class="font-bold">Already a member?</span>
                <a href="{{ route('login') }}" class="font-semibold">Log in with your member ID →</a>
            </div>
        </aside>

        <div class="min-w-0 flex-[999_1_560px]">
            <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" aria-label="Membership registration" class="flex flex-col gap-10 rounded-sm border border-line bg-card p-6 sm:p-10">
                @csrf

                @if ($errors->any())
                    <div role="alert" class="rounded-sm border border-amber-deep bg-white px-5 py-4 text-[15px] text-amber-deep">
                        <strong>Please fix {{ $errors->count() === 1 ? 'the field' : $errors->count().' fields' }} marked below.</strong>
                    </div>
                @endif

                <x-form.plan-cards :plans="$plans" :renewal-plans="$renewalPlans" :default-plan-id="$defaultPlanId" />

                <x-form.member-fields />

                <fieldset class="flex flex-col gap-4 border-t border-line pt-8">
                    <legend class="pb-4.5 text-[22px] font-bold">Payment</legend>
                    <div class="flex flex-col gap-3 rounded-sm bg-paper-dim p-5">
                        <span class="font-mono text-xs tracking-widest text-amber-deep uppercase">Secure Online Payment</span>
                        <p class="text-lg">Total Payable Amount: <strong class="text-forest">BDT <span data-plan-total>{{ number_format($defaultPrice) }}</span></strong></p>
                        <p class="text-[15px] leading-normal text-body">After you submit, you will be taken to the PayStation payment page. Pay with bKash, Nagad, Rocket, Upay or card. Your registration is completed automatically once the payment succeeds.</p>
                    </div>
                    <div class="flex justify-end">
                        <x-form.button>
                            Proceed to Payment
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                        </x-form.button>
                    </div>
                </fieldset>
            </form>
        </div>
    </div>
</x-layouts.site>
