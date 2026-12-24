<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ProfileReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProfileReview
 */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'profileId' => $this->profile_id,
            'author' => $this->author_name,
            'rating' => (int) $this->rating,
            'comment' => $this->comment,
            'response' => $this->response,
            'isPublished' => (bool) $this->is_published,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
