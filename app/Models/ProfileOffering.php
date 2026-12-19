<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use App\Support\VideoLinks;
use Illuminate\Support\Facades\Storage;

/**
 * A product a profile sells or a service it offers.
 *
 * A product is ordered (App\Models\ProfileOrder); a service is booked into
 * the owner's calendar (App\Models\Appointment).
 *
 * @property int $id
 * @property int $profile_id
 * @property string $type product or service
 * @property string $name
 * @property string|null $description
 * @property string|null $price decimal, as Eloquent returns it
 * @property string|null $currency ISO 4217 code
 * @property int|null $duration_minutes how long a service takes, for display
 * @property string|null $image_path the main picture
 * @property array<int, string>|null $gallery more pictures, in order
 * @property string|null $video_path an uploaded video
 * @property string|null $video_url a YouTube or Vimeo link
 * @property bool $is_active
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'profile_id', 'type', 'name', 'description', 'price', 'currency',
    'duration_minutes', 'image_path', 'gallery', 'video_path', 'video_url',
    'is_active', 'position',
])]
class ProfileOffering extends Model
{
    public const PRODUCT = 'product';

    public const SERVICE = 'service';

    public const TYPES = [self::PRODUCT, self::SERVICE];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'duration_minutes' => 'integer',
            'gallery' => 'array',
        ];
    }

    /**
     * Only what a visitor may see.
     *
     * @param  Builder<ProfileOffering>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function isService(): bool
    {
        return $this->type === self::SERVICE;
    }

    /**
     * Where the browser can load the picture, if there is one.
     */
    public function imageUrl(): ?string
    {
        return $this->image_path === null ? null : Storage::disk('public')->url($this->image_path);
    }

    /**
     * The profile offering it.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /** Pictures one product or service can have, the main one included. */
    public const MAX_PICTURES = 10;

    /**
     * Every picture after the main one, as the browser loads them.
     *
     * @return array<int, array{path: string, url: string}>
     */
    public function galleryImages(): array
    {
        return array_map(fn (string $path): array => [
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
        ], array_values($this->gallery ?? []));
    }

    /**
     * The video, if there is one: an uploaded file to play, or a YouTube or
     * Vimeo player to embed.
     *
     * @return array{type: 'file'|'embed', url: string}|null
     */
    public function video(): ?array
    {
        if ($this->video_path !== null) {
            return ['type' => 'file', 'url' => Storage::disk('public')->url($this->video_path)];
        }

        $embed = VideoLinks::embed($this->video_url);

        return $embed === null ? null : ['type' => 'embed', 'url' => $embed];
    }

    /**
     * What a visitor swipes through: the pictures in order, then the video.
     *
     * @return array<int, array{type: 'image'|'file'|'embed', url: string}>
     */
    public function media(): array
    {
        $items = [];

        if ($this->image_path !== null) {
            $items[] = ['type' => 'image', 'url' => (string) $this->imageUrl()];
        }

        foreach ($this->galleryImages() as $image) {
            $items[] = ['type' => 'image', 'url' => $image['url']];
        }

        if (($video = $this->video()) !== null) {
            $items[] = $video;
        }

        return $items;
    }

    /**
     * Every stored file behind it, for clearing up when it goes.
     *
     * @return array<int, string>
     */
    public function storedFiles(): array
    {
        return array_values(array_filter([
            $this->image_path,
            ...($this->gallery ?? []),
            $this->video_path,
        ]));
    }
}
