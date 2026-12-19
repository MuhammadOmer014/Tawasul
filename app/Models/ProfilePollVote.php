<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One visitor's answer to one poll.
 *
 * @property int $id
 * @property int $profile_poll_id
 * @property int $profile_poll_option_id
 * @property int $visitor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_poll_id', 'profile_poll_option_id', 'visitor_id'])]
class ProfilePollVote extends Model
{
    /**
     * The poll answered.
     *
     * @return BelongsTo<ProfilePoll, $this>
     */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(ProfilePoll::class, 'profile_poll_id');
    }

    /**
     * The answer chosen.
     *
     * @return BelongsTo<ProfilePollOption, $this>
     */
    public function option(): BelongsTo
    {
        return $this->belongsTo(ProfilePollOption::class, 'profile_poll_option_id');
    }

    /**
     * Who voted.
     *
     * @return BelongsTo<Visitor, $this>
     */
    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }
}
