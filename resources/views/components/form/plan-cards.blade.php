@props(['plans', 'defaultPlanId' => null, 'renewalPlans' => collect()])

{{-- Membership category cards; the checked plan's price feeds the totals in resources/js/signup-fees.js. --}}
<fieldset class="flex flex-col gap-3.5">
    <legend class="flex flex-col gap-1 pb-4.5">
        <span class="text-[22px] font-bold">Membership Registration</span>
        <span class="text-[15px] font-normal text-body">Select the membership category that applies to you.</span>
    </legend>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        @foreach ($plans as $plan)
            <label class="flex cursor-pointer flex-col gap-1.5 rounded-sm border border-line-strong bg-white p-4.5 has-checked:border-2 has-checked:border-forest has-checked:bg-paper-dim">
                <span class="flex items-center gap-2.5 text-base font-bold">
                    <input type="radio" name="membership_plan_id" value="{{ $plan->id }}" @checked((string) $defaultPlanId === (string) $plan->id) data-plan-price="{{ $plan->price }}" data-plan-name="{{ $plan->name }}" class="size-4.5 accent-forest">
                    {{ $plan->name }}
                </span>
                @if (filled($plan->description))
                    <span class="pl-7 text-sm text-muted">{{ $plan->description }}</span>
                @endif
                <span class="pl-7 text-lg font-extrabold text-forest">BDT {{ number_format($plan->price) }}</span>
            </label>
        @endforeach
        @foreach ($renewalPlans as $plan)
            <a href="{{ route('login') }}" class="flex flex-col gap-1.5 rounded-sm border border-dashed border-line-strong bg-white p-4.5 text-ink no-underline hover:border-forest hover:text-ink">
                <span class="text-base font-bold">{{ $plan->name }}</span>
                @if (filled($plan->description))
                    <span class="text-sm text-muted">{{ $plan->description }}</span>
                @endif
                <span class="text-lg font-extrabold text-forest">BDT {{ number_format($plan->price) }}</span>
                <span class="text-sm font-semibold text-forest">Existing members: log in to renew →</span>
            </a>
        @endforeach
    </div>
    @error('membership_plan_id')
        <p class="text-sm font-semibold text-amber-deep">{{ $message }}</p>
    @enderror
    <p class="text-[15px]">Selected Membership Fee: <strong>BDT <span data-plan-total>{{ number_format((int) $plans->firstWhere('id', $defaultPlanId)?->price) }}</span></strong></p>
</fieldset>
