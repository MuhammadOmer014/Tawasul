<?php

namespace App\Http\Requests\Onboarding;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeamSetupRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'departments' => ['array', 'max:20'],
            'departments.*' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'invites' => ['array', 'max:50'],
            'invites.*' => [
                'required',
                'email',
                'max:255',
                'distinct:ignore_case',
                Rule::unique(User::class, 'email'),
            ],
        ];
    }

    /**
     * Drop the blank rows the repeatable fields leave behind.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'departments' => $this->compact($this->input('departments')),
            'invites' => $this->compact($this->input('invites')),
        ]);
    }

    /**
     * Trim each entry and remove the empty ones.
     *
     * @return array<int, string>
     */
    private function compact(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn (mixed $value): string => is_string($value) ? trim($value) : '', $values),
            fn (string $value): bool => $value !== '',
        ));
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'departments.*.distinct' => __('Each department needs a different name.'),
            'invites.*.email' => __('Enter a valid email address for each teammate.'),
            'invites.*.unique' => __('Someone with that email already has an account.'),
            'invites.*.distinct' => __('You have invited that email address twice.'),
        ];
    }
}
