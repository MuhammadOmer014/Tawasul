<?php

namespace App\Http\Requests\Onboarding;

use App\Support\ReservedUsernames;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsernameRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-zA-Z0-9_]+$/',
                Rule::unique('users', 'username')->ignore($this->user()?->id),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && ReservedUsernames::taken($value)) {
                        $fail(__('That username is reserved. Please pick another.'));
                    }
                },
            ],
        ];
    }

    /**
     * Handles are stored and compared in lower case.
     */
    protected function prepareForValidation(): void
    {
        $username = $this->input('username');

        if (is_string($username)) {
            $this->merge(['username' => mb_strtolower(trim($username))]);
        }
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => __('Choose a username.'),
            'username.min' => __('Usernames are at least 3 characters long.'),
            'username.regex' => __('Use only letters, numbers and underscores.'),
            'username.unique' => __('That username is already taken.'),
        ];
    }
}
