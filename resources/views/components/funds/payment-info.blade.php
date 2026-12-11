@props(['payment', 'support', 'title' => null])

{{-- Bank details and support contacts shown beside the donation and advertisement forms; edited in the admin as the Donate page. --}}
@php
    $bankRows = collect([
        'Account Name' => $payment['account_name'] ?? null,
        'Account Number' => $payment['account_number'] ?? null,
        'Routing Number' => $payment['routing_number'] ?? null,
        'Branch Address' => $payment['branch_address'] ?? null,
        'Branch Email' => $payment['branch_email'] ?? null,
        'Contact' => $payment['branch_phone'] ?? null,
    ])->filter(fn (?string $value): bool => filled($value));
@endphp

<section aria-labelledby="payment-info-title" class="flex flex-col gap-4 rounded-xl border border-line bg-white p-6">
    <h2 id="payment-info-title" class="text-lg font-bold">{{ $title ?? $payment['title'] }}</h2>
    @if (filled($payment['intro'] ?? null))
        <p class="text-[15px] leading-normal text-body">{{ $payment['intro'] }}</p>
    @endif
    @if (filled($payment['bank_name'] ?? null))
        <div class="flex items-center gap-3 rounded-sm bg-paper-dim p-4">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-forest"><path d="M3 10h18L12 4zM5 10v8M9 10v8M15 10v8M19 10v8M3 20h18"></path></svg>
            <div class="flex flex-col">
                <span class="font-bold">{{ $payment['bank_name'] }}</span>
                @if (filled($payment['branch'] ?? null))
                    <span class="text-sm text-muted">{{ $payment['branch'] }}</span>
                @endif
            </div>
        </div>
    @endif
    <dl class="flex flex-col divide-y divide-line text-[15px]">
        @foreach ($bankRows as $label => $value)
            <div class="flex flex-col gap-0.5 py-2.5">
                <dt class="text-sm text-muted">{{ $label }}</dt>
                <dd @class(['font-semibold break-words', 'font-mono' => in_array($label, ['Account Number', 'Routing Number'], true)])>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</section>

<section aria-labelledby="support-title" class="flex flex-col gap-4 rounded-xl border border-line bg-white p-6">
    <h2 id="support-title" class="text-lg font-bold">{{ $support['title'] }}</h2>
    @if (filled($support['intro'] ?? null))
        <p class="text-[15px] leading-normal text-body">{{ $support['intro'] }}</p>
    @endif
    <ul class="flex flex-col gap-3">
        @foreach ($support['contacts'] ?? [] as $contact)
            <li class="flex flex-col gap-0.5 rounded-sm bg-paper-dim px-4 py-3">
                <span class="font-bold">{{ $contact['name'] }}</span>
                @if (filled($contact['role'] ?? null))
                    <span class="text-sm text-muted">{{ $contact['role'] }}</span>
                @endif
                @if (filled($contact['phone'] ?? null))
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}" class="text-[15px] font-semibold">{{ $contact['phone'] }}</a>
                @endif
                @if (filled($contact['email'] ?? null))
                    <a href="mailto:{{ $contact['email'] }}" class="text-[15px] font-semibold break-all">{{ $contact['email'] }}</a>
                @endif
            </li>
        @endforeach
    </ul>
</section>
