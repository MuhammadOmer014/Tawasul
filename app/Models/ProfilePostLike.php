<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $profile_post_id
 * @property int $visitor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_post_id', 'visitor_id'])]
class ProfilePostLike extends Model
{
    /**
     * The post that was liked.
     *
     * @return BelongsTo<ProfilePost, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(ProfilePost::class, 'profile_post_id');
    }
}
