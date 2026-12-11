@php
    ['intro' => $intro, 'payment' => $payment, 'support' => $support, 'transparency' => $transparency] = $content;

    $selectedMethod = old('payment_method', '');
    $bankRows = collect([
        'Account Name' => $payment['account_name'] ?? null,
        'Account Number' => $payment['account_number'] ?? null,
        'Routing Number' => $payment['routing_number'] ?? null,
        'Branch Address' => $payment['branch_address'] ?? null,
        'Branch Email' => $payment['branch_email'] ?? null,
        'Contact' => $payment['branch_phone'] ?? null,
    ])->filter(fn (?string $value): bool => filled($value));
    $inputClass = 'min-h-12 rounded-xs border bg-white px-3 text-base text-ink focus:outline-2 focus:outline-offset-1 focus:outline-forest';
@endphp

<x-layouts.site title="Personal Donation" active="donate">
    <x-site.page-hero :title="$intro['title']" breadcrumb="Donation" :intro="$intro['intro']" />

    <div class="mx-auto grid max-w-7xl grid-cols-1 items-start gap-8 px-4 pt-16 pb-28 sm:px-8 lg:grid-cols-[minmax(0,1fr)_400px]">
        <form method="POST" action="{{ route('donate.store') }}" enctype="multipart/form-data" aria-labelledby="donate-title" class="group flex flex-col gap-8 rounded-xl border border-line bg-white p-6 sm:p-9">
            @csrf
            <h2 id="donate-title" class="text-2xl font-extrabold">Make a Donation</h2>

            @if ($errors->any())
                <div role="alert" class="rounded-sm border border-amber-deep bg-white px-5 py-4 text-[15px] text-amber-deep">
                    <strong>Please fix {{ $errors->count() === 1 ? 'the field' : $errors->count().' fields' }} marked below.</strong>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-form.select name="fund" label="Select Donation Campaign *" placeholder="Choose a Campaign" :options="collect($funds)->mapWithKeys(fn ($fund) => [$fund->value => $fund->getLabel()])->all()" required />
                </div>
                <x-form.input name="name" label="Donor Name *" autocomplete="name" :value="$donor['name']" required />
                <x-form.input name="email" label="Email Address (Optional)" type="email" autocomplete="email" :value="$donor['email']" />
                <x-form.input name="phone" label="Phone Number *" type="tel" autocomplete="tel" placeholder="01XXXXXXXXX" :value="$donor['phone']" required />
                <x-form.select name="degree" label="Degree Earned *" hint="(As per certificate)" placeholder="Select Degree" :options="$degrees" :value="$donor['degree']" required />
                <x-form.select name="passing_year" label="Passing Year *" placeholder="Select Passing Year" :options="collect($passingYears)->mapWithKeys(fn (int $year) => [$year => $year])->all()" :value="$donor['passing_year']" required />
                <x-form.input name="amount" label="Donation Amount (BDT) *" type="number" inputmode="numeric" min="10" step="1" placeholder="e.g. 5000" required />
                <div class="flex flex-col gap-1.5 sm:col-span-2">
                    <label for="payment_method" class="text-sm font-semibold">Payment Method *</label>
                    <select id="payment_method" name="payment_method" required @error('payment_method') aria-invalid="true" aria-describedby="payment_method-error" @enderror @class([$inputClass, 'border-line-strong' => ! $errors->has('payment_method'), 'border-amber-deep' => $errors->has('payment_method')])>
                        <option value="" disabled @selected($selectedMethod === '')>Select payment method</option>
                        @foreach ($paymentMethods as $method)
                            <option value="{{ $method->value }}" @if ($method->isOnline()) id="payment-method-online" @endif @selected($selectedMethod === $method->value)>{{ $method->getLabel() }}</option>
                        @endforeach
                    </select>
                    @error('payment_method')
                        <p id="payment_method-error" class="text-sm font-semibold text-amber-deep">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <p class="hidden rounded-sm bg-paper-dim p-4 text-[15px] leading-normal text-body group-has-[#payment-method-online:checked]:block">
                After you submit, you will be taken to the PayStation payment page. Pay with bKash, Nagad, Rocket, Upay or card.
            </p>

            <div class="border-t border-line pt-7 group-has-[#payment-method-online:checked]:hidden">
            <fieldset class="flex flex-col gap-5">
                <legend class="flex flex-col gap-1 pb-5">
                    <span class="text-xl font-bold">Bank &amp; Payment Information</span>
                    <span class="text-[15px] font-normal text-body">If you paid through a bank, provide the relevant bank and payment details below.</span>
                </legend>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-form.input name="bank_name" label="Bank Name" />
                    <x-form.input name="bank_account_number" label="Bank Account Number" />
                    <x-form.input name="bank_branch_name" label="Bank Branch Name" />
                    <x-form.input name="payment_date" label="Payment Date" type="date" :max="now()->toDateString()" />
                    <x-form.input name="payment_slip" label="Upload Payment Slip" hint="(Accepted: JPG, JPEG, PNG, WEBP or PDF.)" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" />
                    <x-form.input name="transaction_id" label="Transaction ID *" />
                </div>
            </fieldset>
            </div>

            <x-form.textarea name="notes" label="Additional Notes (Optional)" rows="3" />

            <div class="flex flex-col gap-4 border-t border-line pt-6">
                <p class="text-[15px] leading-normal text-body">Your donation will be added to the fund after the administration reviews and verifies it. Thank you for your generous contribution!</p>
                <div class="flex justify-end">
                    <x-form.button>
                        Submit Donation
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                    </x-form.button>
                </div>
            </div>
        </form>

        <aside aria-label="Payment information and support" class="flex flex-col gap-6 lg:sticky lg:top-6">
            <section aria-labelledby="payment-info-title" class="flex flex-col gap-4 rounded-xl border border-line bg-white p-6">
                <h2 id="payment-info-title" class="text-lg font-bold">{{ $payment['title'] }}</h2>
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

            <section aria-labelledby="transparency-title" class="flex flex-col gap-4 rounded-xl bg-forest p-6 text-paper">
                <h2 id="transparency-title" class="text-lg font-bold">{{ $transparency['title'] }}</h2>
                @if (filled($transparency['intro'] ?? null))
                    <p class="text-[15px] leading-normal text-mist">{{ $transparency['intro'] }}</p>
                @endif
                <ul class="flex flex-col gap-2.5">
                    @foreach ($transparency['points'] ?? [] as $point)
                        <li class="flex items-center gap-2.5 text-[15px] font-semibold">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-amber"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </div>
</x-layouts.site>
