<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A question a card owner put to whoever taps their card.
 *
 * @property int $id
 * @property int $profile_id
 * @property string $question
 * @property Carbon|null $expires_at
 * @property int $position
 * @property bool $is_published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_id', 'question', 'expires_at', 'position', 'is_published'])]
class ProfilePoll extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Only the polls the owner has published.
     *
     * @param  Builder<ProfilePoll>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Whether votes are still being taken.
     */
    public function isOpen(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    /**
     * How long is left, in words.
     */
    public function closingLabel(): string
    {
        if ($this->expires_at === null) {
            return __('No closing date');
        }

        return $this->isOpen()
            ? __('Expires :when', ['when' => $this->expires_at->diffForHumans(['syntax' => Carbon::DIFF_RELATIVE_TO_NOW])])
            : __('Closed');
    }

    /**
     * The card owner who asked.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * The answers on offer.
     *
     * @return HasMany<ProfilePollOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(ProfilePollOption::class)->orderBy('position');
    }

    /**
     * Every vote cast.
     *
     * @return HasMany<ProfilePollVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(ProfilePollVote::class);
    }
}
