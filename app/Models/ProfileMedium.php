<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $type
 * @property string $title
 * @property string|null $category
 * @property string|null $path
 * @property string|null $url
 * @property string|null $duration
 * @property string|null $file_size
 * @property string|null $extension
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'profile_id', 'type', 'title', 'category', 'path', 'url', 'duration', 'file_size',
    'extension', 'position',
])]
class ProfileMedium extends Model
{
    /**
     * Laravel would otherwise guess "profile_media" wrong for this singular.
     *
     * @var string
     */
    protected $table = 'profile_media';

    /**
     * The kinds of media a profile can show.
     */
    public const TYPES = ['image', 'video', 'file'];

    /**
     * Where the browser can load this item, if anywhere yet.
     */
    public function source(): ?string
    {
        if ($this->path !== null) {
            return Storage::disk('public')->url($this->path);
        }

        return $this->url;
    }

    /**
     * The profile the item belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
