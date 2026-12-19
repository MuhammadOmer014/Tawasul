<?php

namespace App\Http\Requests\Owner;

use App\Support\AvatarCatalogue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The profile picture from the editor: the same choices as onboarding.
 *
 * `source` says which picture to keep, since a form that only changes the
 * background colour must not read as "take the photo away":
 *
 * - upload:  a new photo in `avatar`
 * - gallery: one of the drawn avatars, by `avatar_style` and `avatar_seed`
 * - keep:    whatever the profile shows now
 * - none:    no picture; the initial of the name is shown
 */
class ProfileAvatarRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'source' => ['required', Rule::in(['upload', 'gallery', 'keep', 'none'])],
            'avatar' => ['required_if:source,upload', 'nullable', 'image', 'max:5120'],
            'avatar_style' => ['required_if:source,gallery', 'nullable', Rule::in(AvatarCatalogue::styles())],
            'avatar_seed' => ['required_if:source,gallery', 'nullable', Rule::in(AvatarCatalogue::seeds())],
            'avatar_background' => ['nullable', Rule::in(AvatarCatalogue::backgrounds())],
        ];
    }
}
