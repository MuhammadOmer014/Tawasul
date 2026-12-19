<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $caption
 * @property string|null $path
 * @property int $likes_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_id', 'caption', 'path', 'likes_count'])]
class ProfilePost extends Model
{
    /**
     * Where the browser can load the post's picture, if it has one.
     */
    public function imageUrl(): ?string
    {
        return $this->path === null
            ? null
            : Storage::disk('public')->url($this->path);
    }

    /**
     * The profile that published the post.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Replies left on the post.
     *
     * @return HasMany<ProfilePostComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(ProfilePostComment::class)
            ->where('is_published', true)
            ->oldest();
    }

    /**
     * Every comment, hidden ones included.
     *
     * The owner has to see what they have hidden; a visitor never does.
     *
     * @return HasMany<ProfilePostComment, $this>
     */
    public function allComments(): HasMany
    {
        return $this->hasMany(ProfilePostComment::class)->oldest();
    }

    /**
     * Who liked the post.
     *
     * @return HasMany<ProfilePostLike, $this>
     */
    public function likes(): HasMany
    {
        return $this->hasMany(ProfilePostLike::class);
    }

    /**
     * Who saved the post.
     *
     * @return HasMany<ProfilePostSave, $this>
     */
    public function saves(): HasMany
    {
        return $this->hasMany(ProfilePostSave::class);
    }
}
