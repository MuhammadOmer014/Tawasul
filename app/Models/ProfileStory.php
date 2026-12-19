<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $author_name
 * @property string|null $path
 * @property string|null $caption
 * @property int $position
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|string|null $views_sum_views Total views, when loaded with loadSum('views', 'views')
 */
#[Fillable(['profile_id', 'author_name', 'path', 'caption', 'position', 'expires_at'])]
class ProfileStory extends Model
{
    /**
     * How long a story stays up.
     */
    public const LIFETIME_HOURS = 24;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    /**
     * Only the stories that have not aged out.
     *
     * A null expiry counts as live, so a story predating the column is not
     * hidden by surprise.
     *
     * @param  Builder<ProfileStory>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $query->where(fn (Builder $inner) => $inner
            ->whereNull('expires_at')
            ->orWhere('expires_at', '>', now()));
    }

    /**
     * Whether the story has aged out.
     */
    public function hasExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Where the browser can load the story's picture, if it has one.
     */
    public function imageUrl(): ?string
    {
        return $this->path === null
            ? null
            : Storage::disk('public')->url($this->path);
    }

    /**
     * The first name, which is all the strip has room for.
     */
    public function shortName(): string
    {
        return Str::before(trim($this->author_name), ' ');
    }

    /**
     * Who has watched it, one row per viewer.
     *
     * @return HasMany<ProfileStoryView, $this>
     */
    public function views(): HasMany
    {
        return $this->hasMany(ProfileStoryView::class);
    }

    /**
     * The profile the story belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
