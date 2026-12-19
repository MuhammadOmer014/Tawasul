<?php

namespace App\Models;

use App\Support\SocialPlatforms;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $platform
 * @property string|null $label
 * @property string $url
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_id', 'platform', 'label', 'url', 'position'])]
class ProfileLink extends Model
{
    /**
     * The name shown to visitors.
     */
    public function displayLabel(): string
    {
        // A custom link names itself; a platform link takes the platform's
        // name unless the owner has overridden it.
        return $this->label ?? SocialPlatforms::label($this->platform);
    }

    /**
     * The profile the link belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
