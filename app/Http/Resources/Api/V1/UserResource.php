<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $parts = preg_split('/\s+/', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return [
            'id' => $this->id,
            'name' => $this->name,
            'firstName' => $parts[0] ?? $this->name,
            'initials' => Str::upper(mb_substr($parts[0] ?? '?', 0, 1).(count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '')),
            'email' => $this->email,
            'username' => $this->username,
            'role' => $this->role->value,
            'avatarUrl' => $this->avatar_url,
        ];
    }
}
