<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One viewer of one story: who, how many times, and when.
 *
 * @property int $id
 * @property int $profile_story_id
 * @property int|null $visitor_id
 * @property string $viewer_key
 * @property int $views
 * @property Carbon $first_viewed_at
 * @property Carbon $last_viewed_at
 */
#[Fillable(['profile_story_id', 'visitor_id', 'viewer_key', 'views', 'first_viewed_at', 'last_viewed_at'])]
class ProfileStoryView extends Model
{
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'views' => 'integer',
            'first_viewed_at' => 'datetime',
            'last_viewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ProfileStory, $this>
     */
    public function story(): BelongsTo
    {
        return $this->belongsTo(ProfileStory::class, 'profile_story_id');
    }

    /**
     * The signed-in visitor, when it was one.
     *
     * @return BelongsTo<Visitor, $this>
     */
    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }
}
