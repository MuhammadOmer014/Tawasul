<?php

namespace App\Http\Requests\Onboarding;

use App\Enums\AccountType;
use App\Onboarding\OnboardingSession;
use App\Support\Locales;
use App\Support\PhoneCountries;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileSetupRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $accountType = (new OnboardingSession($this))->accountType();

        return [
            ...$this->sharedRules(),
            // Job title and designation are edited from the dashboard later;
            // onboarding asks only for what the card cannot do without. The
            // industry already came from the category step.
            ...match ($accountType) {
                AccountType::Company => [
                    'company_name' => ['required', 'string', 'max:255'],
                    'website' => ['nullable', 'url', 'max:255'],
                ],
                AccountType::GoogleReview => [
                    'company_name' => ['required', 'string', 'max:255'],
                    'google_review_url' => ['required', 'url', 'max:255'],
                ],
                default => [],
            },
        ];
    }

    /**
     * The rules every account type shares.
     *
     * @return array<string, array<int, mixed>>
     */
    private function sharedRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // This address both appears on the card and signs the account in,
            // so it has to be free.
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
            'about' => ['nullable', 'string', 'max:2000'],
            'locale' => ['required', Rule::in(array_keys(Locales::CARD_LANGUAGES))],
            'phone_country' => ['nullable', Rule::in(PhoneCountries::isoCodes())],
            'phone_number' => ['nullable', 'string', 'max:32', 'regex:/^[0-9 ()-]+$/'],
        ];
    }

    /**
     * Get the custom validation attribute names.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company_name' => __('company name'),
            'google_review_url' => __('Google review link'),
            'phone_number' => __('phone number'),
            'email' => __('email address'),
        ];
    }
}
