<?php

namespace App\Http\Requests\PublicProfile;

use App\Support\PhoneCountries;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AppointmentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // A signed-in visitor already carries a name and an email; anyone else
        // has to leave contact details, so the owner knows who is coming.
        $guest = $this->user('visitor') === null;

        // Whether the slot is one the owner actually offers is settled against
        // their opening hours in the controller, not here.
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'service_id' => ['nullable', 'integer'],
            'guest_name' => [Rule::requiredIf($guest), 'nullable', 'string', 'max:120'],
            'guest_email' => [Rule::requiredIf($guest), 'nullable', 'email', 'max:255'],
            'guest_phone_country' => [
                Rule::requiredIf($guest),
                'nullable',
                Rule::in(PhoneCountries::isoCodes()),
            ],
            'guest_phone' => [Rule::requiredIf($guest), 'nullable', 'string', 'max:40'],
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
            'guest_name' => __('name'),
            'guest_email' => __('email'),
            'guest_phone' => __('phone number'),
            'guest_phone_country' => __('dialling code'),
        ];
    }
}
