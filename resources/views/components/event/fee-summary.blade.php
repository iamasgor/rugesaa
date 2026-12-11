@props(['event', 'membershipFee' => null, 'membershipLabel' => 'Membership fee'])

{{--
    The live breakdown of what the registrant pays. Without a fixed $membershipFee it reads the
    checked membership plan radio of the surrounding form; resources/js/signup-fees.js keeps it current.
--}}
<div
    data-fee-summary
    data-member-fee="{{ $event->member_fee }}"
    data-guest-fee="{{ $event->guest_fee }}"
    @if ($membershipFee !== null) data-membership-fee="{{ $membershipFee }}" @endif
    {{ $attributes->class(['flex flex-col gap-2.5 rounded-sm bg-paper-dim p-5 text-[15px]']) }}
>
    <div @class(['flex justify-between gap-4', 'hidden' => $membershipFee === 0]) data-fee-row="membership">
        <span><span data-fee-label="membership">{{ $membershipLabel }}</span></span>
        <span class="font-semibold">BDT <span data-fee-amount="membership">{{ number_format((int) $membershipFee) }}</span></span>
    </div>
    <div class="flex justify-between gap-4">
        <span>Registration fee</span>
        <span class="font-semibold">BDT {{ number_format($event->member_fee) }}</span>
    </div>
    @if ($event->max_guests > 0 && $event->guest_fee > 0)
        <div class="flex justify-between gap-4" data-fee-row="guests">
            <span>Guests (<span data-fee-guests>0</span> × BDT {{ number_format($event->guest_fee) }})</span>
            <span class="font-semibold">BDT <span data-fee-amount="guests">0</span></span>
        </div>
    @endif
    <div class="flex items-baseline justify-between gap-4 border-t border-line-strong pt-3 text-lg">
        <span class="font-bold">Total payable</span>
        <span class="font-extrabold text-forest">BDT <span data-fee-total>{{ number_format((int) $membershipFee + $event->member_fee) }}</span></span>
    </div>
</div>
