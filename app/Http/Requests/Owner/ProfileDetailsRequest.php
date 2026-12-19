<?php

namespace App\Http\Requests\Owner;

use App\Support\Locales;
use App\Support\PhoneCountries;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileDetailsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:120'],
            'about' => ['nullable', 'string', 'max:2000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone_country' => ['nullable', Rule::in(PhoneCountries::isoCodes())],
            'phone_number' => ['nullable', 'string', 'max:40'],
            'location' => ['nullable', 'string', 'max:255'],
            // The exact pin: both or neither.
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            // Empty follows the site default.
            'locale' => ['nullable', Rule::in(array_keys(Locales::CARD_LANGUAGES))],
            'is_available' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Unchecked boxes are simply absent from the payload, which would
        // otherwise read as "leave it alone" rather than "switch it off".
        $this->merge([
            'is_available' => $this->boolean('is_available'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
