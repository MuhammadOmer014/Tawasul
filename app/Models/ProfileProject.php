<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $name
 * @property string|null $description
 * @property string|null $url
 * @property string|null $colour
 * @property string|null $icon
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['profile_id', 'name', 'description', 'url', 'colour', 'icon', 'position'])]
class ProfileProject extends Model
{
    /**
     * The icon keys a project may reference, matched by the front end.
     *
     * @var array<int, string>
     */
    public const ICONS = ['square', 'zap', 'activity', 'star', 'briefcase', 'globe'];

    /**
     * The badge colours a project may use.
     *
     * @var array<int, string>
     */
    public const COLOURS = [
        '#4f46e5', '#111827', '#f97316', '#3b82f6',
        '#10b981', '#ec4899', '#8b5cf6', '#ef4444',
    ];

    /**
     * The letter shown when a project has no icon.
     */
    public function initial(): string
    {
        return Str::upper(Str::substr(trim($this->name), 0, 1));
    }

    /**
     * The profile the project belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
