<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An extra way to reach someone, beyond the primary pair on the profile.
 *
 * @property int $id
 * @property int $profile_id
 * @property string $type
 * @property string|null $label
 * @property string $value
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_id', 'type', 'label', 'value', 'position'])]
class ProfileContact extends Model
{
    /**
     * The kinds of contact detail a profile may carry.
     *
     * @var array<int, string>
     */
    public const TYPES = ['email', 'phone', 'address', 'website'];

    /**
     * The profile the detail belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
