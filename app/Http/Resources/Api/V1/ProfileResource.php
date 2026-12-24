<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A card, as the app lists and edits it.
 *
 * @mixin Profile
 */
class ProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isCurrent = $user !== null && $this->id === $user->current_profile_id;
        $root = rtrim((string) config('app.url'), '/');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'title' => $this->title,
            'city' => $this->location,
            'type' => $this->type,
            'code' => $this->code,
            'isCurrent' => $isCurrent,
            'isActive' => $this->is_active,
            'avatarUrl' => $this->avatarUrl(),
            // The current card answers at the owner's handle, as on the web.
            'publicUrl' => $isCurrent && $user->username !== null
                ? "{$root}/@{$user->username}"
                : "{$root}/P/{$this->code}",
            'stats' => [
                'posts' => (int) ($this->posts_count ?? 0),
                'upcomingBookings' => (int) ($this->upcoming_count ?? 0),
                'unreadEnquiries' => (int) ($this->unread_count ?? 0),
            ],
        ];
    }
}
