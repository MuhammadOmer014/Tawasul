<?php

namespace App\Http\Requests\Owner;

use App\Support\CoverCatalogue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The cover image from the editor.
 *
 * - upload: a new photo in `cover` (already cropped in the browser)
 * - preset: one of the ready-made designs, by `cover_preset`
 * - none:   no cover
 */
class ProfileCoverRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'source' => ['required', Rule::in(['upload', 'preset', 'none'])],
            'cover' => ['required_if:source,upload', 'nullable', 'image', 'max:5120'],
            'cover_preset' => ['required_if:source,preset', 'nullable', Rule::in(CoverCatalogue::keys())],
        ];
    }
}
