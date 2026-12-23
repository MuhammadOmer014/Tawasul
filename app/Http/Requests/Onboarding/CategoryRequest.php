<?php

namespace App\Http\Requests\Onboarding;

use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    /**
     * Tidy the spacing of a typed category before it is checked.
     */
    protected function prepareForValidation(): void
    {
        $category = $this->input('category');

        if (is_string($category)) {
            $this->merge(['category' => trim((string) preg_replace('/\s+/u', ' ', $category))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // One of ours, or the person's own words when nothing fits.
            'category' => ['required', 'string', 'max:60'],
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
            'category.max' => __('Enter at most 60 characters.'),
        ];
    }
}
