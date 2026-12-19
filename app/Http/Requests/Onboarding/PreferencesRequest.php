<?php

namespace App\Http\Requests\Onboarding;

use Illuminate\Foundation\Http\FormRequest;

class PreferencesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Unchecked switches are simply absent from the payload, so both flags are
     * optional and read back with `boolean()`.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'notifications' => ['nullable', 'boolean'],
            'newsletter' => ['nullable', 'boolean'],
        ];
    }
}
