<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One answer on a poll.
 *
 * @property int $id
 * @property int $profile_poll_id
 * @property string $label
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_poll_id', 'label', 'position'])]
class ProfilePollOption extends Model
{
    /**
     * The question this answers.
     *
     * @return BelongsTo<ProfilePoll, $this>
     */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(ProfilePoll::class, 'profile_poll_id');
    }

    /**
     * The votes cast for this answer.
     *
     * @return HasMany<ProfilePollVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(ProfilePollVote::class, 'profile_poll_option_id');
    }
}
