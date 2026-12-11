<?php

namespace App\Http\Requests;

use App\Actions\RegisterMember;
use App\Enums\Degree;
use App\Enums\DonationPaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDonationRequest extends FormRequest
{
    public const int MINIMUM_AMOUNT = 10;

    public const int MAXIMUM_AMOUNT = 10000000;

    /**
     * Degrees a donor can choose, in form order.
     *
     * @return array<string, string>
     */
    public static function degreeOptions(): array
    {
        return [
            Degree::BscHons->value => 'Honours',
            Degree::Ms->value => 'Masters',
            Degree::MPhil->value => 'MPhil (Master of Philosophy)',
            Degree::Phd->value => 'PhD (Doctor of Philosophy)',
        ];
    }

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
            'donation_campaign_id' => ['required', 'integer', Rule::exists('donation_campaigns', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'degree' => ['required', Rule::in(array_keys(self::degreeOptions()))],
            'passing_year' => ['required', 'integer', 'between:'.RegisterMember::FIRST_PASSING_YEAR.','.now()->year],
            'amount' => ['required', 'integer', 'min:'.self::MINIMUM_AMOUNT, 'max:'.self::MAXIMUM_AMOUNT],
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
            'donation_campaign_id.required' => 'Please choose a donation campaign.',
            'donation_campaign_id.exists' => 'Please choose one of the open campaigns.',
            'phone.regex' => 'Enter a valid phone number, for example 01712345678.',
            'transaction_id.required_unless' => 'Enter the transaction ID of your bank payment.',
            'payment_slip.mimes' => 'Upload the slip as JPG, JPEG, PNG, WEBP or PDF.',
        ];
    }

    public function paymentMethod(): DonationPaymentMethod
    {
        return DonationPaymentMethod::from((string) $this->input('payment_method'));
    }
}
