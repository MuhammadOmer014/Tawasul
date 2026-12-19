<?php

namespace App\Http\Requests\PublicProfile;

use Illuminate\Foundation\Http\FormRequest;

class CommentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // The author comes from the signed-in visitor, not the request.
        return [
            'body' => ['required', 'string', 'max:1000'],
        ];
    }
}
