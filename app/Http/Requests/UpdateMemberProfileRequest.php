<?php

namespace App\Http\Requests;

use App\Actions\RegisterMember;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->profile !== null;
    }

    /**
     * The degree and passing year accept the registration choices, plus the member's saved
     * value so an older "1999-00" batch or the current-student degree can be kept as it is.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $profile = $this->user()?->profile;

        return [
            'name' => ['required', 'string', 'max:255'],
            'degree' => ['required', Rule::in(array_keys(RegisterMember::withSavedOption(RegisterMember::degreeOptions(), $profile?->degree->value)))],
            'batch' => ['required', Rule::in(array_keys(RegisterMember::withSavedOption(RegisterMember::passingYearOptions(), $profile?->batch)))],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'remove_photo' => ['boolean'],
            'position' => ['nullable', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'hall' => ['nullable', 'string', 'max:255'],
            'show_in_directory' => ['boolean'],
            'mentor_opt_in' => ['boolean'],
            'newsletter_opt_in' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid mobile number, for example +8801712345678.',
            'batch.in' => 'Select a passing year from the list.',
        ];
    }
}
