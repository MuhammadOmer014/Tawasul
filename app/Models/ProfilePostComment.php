<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $profile_post_id
 * @property string $author_name
 * @property string $body
 * @property bool $is_published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_post_id', 'visitor_id', 'author_name', 'body', 'is_published'])]
class ProfilePostComment extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    /**
     * The post being replied to.
     *
     * @return BelongsTo<ProfilePost, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(ProfilePost::class, 'profile_post_id');
    }
}
