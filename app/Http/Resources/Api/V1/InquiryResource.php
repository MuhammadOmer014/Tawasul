<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ProfileInquiry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProfileInquiry
 */
class InquiryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'profileId' => $this->profile_id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'message' => $this->message,
            'isUnread' => $this->read_at === null,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
