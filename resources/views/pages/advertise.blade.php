@php
    ['payment' => $payment, 'support' => $support] = $content;

    $selectedMethod = old('payment_method', '');
    $inputClass = 'min-h-12 rounded-xs border bg-white px-3 text-base text-ink focus:outline-2 focus:outline-offset-1 focus:outline-forest';
@endphp

<x-layouts.site title="Advertisement Application" active="donate">
    <x-site.page-hero title="Advertisement Application" breadcrumb="Advertisement" intro="Promote your business or organization in our Reunion Souvenir and support the Geography & Environmental Studies alumni community." />

    <div class="mx-auto grid max-w-7xl grid-cols-1 items-start gap-8 px-4 pt-16 pb-28 sm:px-8 lg:grid-cols-[minmax(0,1fr)_400px]">
        <form method="POST" action="{{ route('advertise.store') }}" enctype="multipart/form-data" aria-labelledby="advertise-title" class="group flex flex-col gap-8 rounded-xl border border-line bg-white p-6 sm:p-9">
            @csrf
            <h2 id="advertise-title" class="text-2xl font-extrabold">Apply to Advertise</h2>

            @if ($errors->any())
                <div role="alert" class="rounded-sm border border-amber-deep bg-white px-5 py-4 text-[15px] text-amber-deep">
                    <strong>Please fix {{ $errors->count() === 1 ? 'the field' : $errors->count().' fields' }} marked below.</strong>
                </div>
            @endif

            <fieldset class="flex flex-col gap-5">
                <legend class="pb-5 text-xl font-bold">Organization Information</legend>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-form.input name="business_name" label="Business / Organization Name *" autocomplete="organization" required />
                    <x-form.input name="contact_person" label="Contact Person *" autocomplete="name" required />
                    <x-form.input name="email" label="Email Address *" type="email" autocomplete="email" required />
                    <x-form.input name="phone" label="Phone Number *" type="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required />
                    <div class="sm:col-span-2">
                        <x-form.input name="website" label="Website / Facebook Page" type="url" placeholder="https://example.com" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-form.textarea name="address" label="Organization Address" rows="2" />
                    </div>
                </div>
            </fieldset>

            <fieldset class="flex flex-col gap-5 border-t border-line pt-7">
                <legend class="flex flex-col gap-1 pb-5">
                    <span class="text-xl font-bold">Advertisement Details</span>
                    <span class="text-[15px] font-normal text-body">Final availability and pricing will be confirmed by the administration.</span>
                </legend>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-form.select name="size" label="Advertisement Type *" placeholder="Select advertisement size" :options="collect($sizes)->mapWithKeys(fn ($size) => [$size->value => $size->getLabel()])->all()" required />
                    <x-form.input name="amount" label="Advertisement Amount (BDT) *" type="number" inputmode="numeric" min="1" step="1" placeholder="Enter agreed amount" required />
                    <div class="sm:col-span-2">
                        <x-form.textarea name="ad_text" label="Advertisement Content / Message" rows="4" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-form.input name="artwork" label="Upload Advertisement Artwork / Design" hint="(Optional. JPG, JPEG, PNG, WEBP or PDF, up to 5 MB.)" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" />
                    </div>
                </div>
            </fieldset>

            <div class="flex flex-col gap-1.5 border-t border-line pt-7">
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

            <p class="hidden rounded-sm bg-paper-dim p-4 text-[15px] leading-normal text-body group-has-[#payment-method-online:checked]:block">
                After you submit, you will be taken to the PayStation payment page. Pay with bKash, Nagad, Rocket, Upay or card.
            </p>

            <div class="group-has-[#payment-method-online:checked]:hidden">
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
                <p class="text-[15px] leading-normal text-body">Your advertisement application, artwork and payment information will be reviewed by the administration. Confirmation will be provided after successful verification.</p>
                <div class="flex justify-end">
                    <x-form.button>
                        Submit Advertisement Application
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                    </x-form.button>
                </div>
            </div>
        </form>

        <aside aria-label="Payment information and support" class="flex flex-col gap-6 lg:sticky lg:top-30">
            <x-funds.payment-info :$payment :$support title="Advertisement Payment Information" />
        </aside>
    </div>
</x-layouts.site>
