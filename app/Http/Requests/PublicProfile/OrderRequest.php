<?php

namespace App\Http\Requests\PublicProfile;

use App\Support\PhoneCountries;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // A signed-in visitor already carries a name and an email.
        $guest = $this->user('visitor') === null;

        // Whether the product is one this profile sells is settled in the
        // controller, which knows the profile.
        return [
            'offering_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'name' => [Rule::requiredIf($guest), 'nullable', 'string', 'max:120'],
            'email' => [Rule::requiredIf($guest), 'nullable', 'email', 'max:255'],
            'phone_country' => ['required_with:phone', 'nullable', Rule::in(PhoneCountries::isoCodes())],
            'phone' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('name'),
            'email' => __('email'),
            'phone' => __('phone number'),
            'phone_country' => __('dialling code'),
            'quantity' => __('quantity'),
        ];
    }
}
