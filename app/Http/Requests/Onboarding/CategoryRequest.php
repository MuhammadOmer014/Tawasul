<?php

namespace App\Http\Requests\Onboarding;

use App\Onboarding\OnboardingSession;
use App\Support\ProfileCategories;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => [
                'required',
                Rule::in(ProfileCategories::for((new OnboardingSession($this))->accountType())),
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
            'category.required' => __('Pick the option that fits you best.'),
            'category.in' => __('That is not one of the available options.'),
        ];
    }
}
