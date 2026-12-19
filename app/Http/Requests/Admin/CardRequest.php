<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CardRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // The serial and the code are generated, never supplied: a caller who
        // could choose them could guess someone else's.
        return [
            'issued_to_name' => ['nullable', 'string', 'max:120'],
            'issued_to_email' => ['required', 'email', 'max:255'],
            'type' => ['required', 'string', 'in:solo,company,employee,souvenir,google_review'],
        ];
    }
}
