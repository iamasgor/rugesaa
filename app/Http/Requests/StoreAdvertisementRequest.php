<?php

namespace App\Http\Requests;

use App\Enums\AdvertisementSize;
use App\Enums\DonationPaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdvertisementRequest extends FormRequest
{
    public const int MAXIMUM_AMOUNT = 10000000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Bank details and the slip are optional; a transaction ID is required for every method but
     * Online Payment, where PayStation provides it.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $online = DonationPaymentMethod::Online->value;

        return [
            'business_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'size' => ['required', Rule::enum(AdvertisementSize::class)],
            'ad_text' => ['nullable', 'string', 'max:10000'],
            'artwork' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'amount' => ['required', 'integer', 'min:1', 'max:'.self::MAXIMUM_AMOUNT],
            'payment_method' => ['required', Rule::enum(DonationPaymentMethod::class)],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'bank_branch_name' => ['nullable', 'string', 'max:255'],
            'payment_date' => ['nullable', 'date', 'before_or_equal:today'],
            'payment_slip' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'transaction_id' => ['required_unless:payment_method,'.$online, 'nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'size.required' => 'Please choose an advertisement type.',
            'phone.regex' => 'Enter a valid phone number, for example 01712345678.',
            'transaction_id.required_unless' => 'Enter the transaction ID of your bank payment.',
            'artwork.mimes' => 'Upload the artwork as JPG, JPEG, PNG, WEBP or PDF.',
            'payment_slip.mimes' => 'Upload the slip as JPG, JPEG, PNG, WEBP or PDF.',
        ];
    }

    public function paymentMethod(): DonationPaymentMethod
    {
        return DonationPaymentMethod::from((string) $this->input('payment_method'));
    }
}
