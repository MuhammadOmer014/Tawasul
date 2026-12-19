<?php

namespace App\Http\Requests\Onboarding;

use App\Support\AvatarCatalogue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileImageRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Everything here is optional: a profile with neither an upload nor a
     * chosen avatar falls back to the initial of its name.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'avatar' => ['nullable', 'image', 'max:5120'],
            'avatar_style' => ['nullable', 'required_with:avatar_seed', Rule::in(AvatarCatalogue::styles())],
            'avatar_seed' => ['nullable', 'required_with:avatar_style', Rule::in(AvatarCatalogue::seeds())],
            'avatar_background' => ['nullable', Rule::in(AvatarCatalogue::backgrounds())],
        ];
    }
}
