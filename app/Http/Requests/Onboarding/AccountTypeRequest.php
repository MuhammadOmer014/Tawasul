<?php

namespace App\Http\Requests\Onboarding;

use App\Enums\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountTypeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'account_type' => [
                'required',
                Rule::in(array_column(AccountType::selectable(), 'value')),
            ],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'account_type.required' => __('Pick the kind of account you want to set up.'),
            'account_type.in' => __('That account type is not available to choose.'),
        ];
    }
}
