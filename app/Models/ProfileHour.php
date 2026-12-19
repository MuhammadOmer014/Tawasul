<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $profile_id
 * @property int $day
 * @property string|null $opens_at
 * @property string|null $closes_at
 * @property bool $is_closed
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_id', 'day', 'opens_at', 'closes_at', 'is_closed'])]
class ProfileHour extends Model
{
    /**
     * Day index (0 = Monday) to its name.
     *
     * @var array<int, string>
     */
    public const DAYS = [
        0 => 'Monday',
        1 => 'Tuesday',
        2 => 'Wednesday',
        3 => 'Thursday',
        4 => 'Friday',
        5 => 'Saturday',
        6 => 'Sunday',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_closed' => 'boolean',
        ];
    }

    /**
     * The name of the day this row covers.
     */
    public function dayName(): string
    {
        return self::DAYS[$this->day] ?? '';
    }

    /**
     * The opening span, or "Closed".
     */
    public function summary(): string
    {
        if ($this->is_closed || $this->opens_at === null || $this->closes_at === null) {
            return __('Closed');
        }

        return $this->format($this->opens_at).' – '.$this->format($this->closes_at);
    }

    /**
     * Render a stored time as a short 12-hour label.
     */
    private function format(string $time): string
    {
        return Carbon::createFromFormat('H:i:s', $time)->translatedFormat(__('g:i A'));
    }

    /**
     * The profile the hours belong to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
