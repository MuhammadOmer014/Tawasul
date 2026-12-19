<?php

namespace App\Models;

use App\Support\MapLinks;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A public page a user runs: a brand, a topic, a venue.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $category
 * @property string|null $cover_path
 * @property string|null $logo_path
 * @property string|null $phone
 * @property string|null $whatsapp
 * @property string|null $email
 * @property string|null $website
 * @property string|null $address
 * @property bool $is_published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id', 'name', 'slug', 'description', 'category', 'cover_path',
    'logo_path', 'phone', 'whatsapp', 'email', 'website', 'address', 'is_published',
])]
class Page extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /**
     * Only the pages a visitor may see.
     *
     * @param  Builder<Page>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * A slug no other page is using.
     */
    public static function generateSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'page';
        $slug = $base;
        $suffix = 1;

        while (static::where('slug', $slug)->exists()) {
            $suffix++;
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }

    /**
     * The user who runs the page.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The people following the page.
     *
     * @return HasMany<PageMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(PageMember::class);
    }

    /**
     * What the page has posted, newest first.
     *
     * @return HasMany<PagePost, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(PagePost::class)->latest('id');
    }

    /**
     * Where the browser can load the logo, if there is one.
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path === null ? null : Storage::disk('public')->url($this->logo_path);
    }

    /**
     * Where the browser can load the cover, if there is one.
     */
    public function coverUrl(): ?string
    {
        return $this->cover_path === null ? null : Storage::disk('public')->url($this->cover_path);
    }

    /**
     * The buttons a visitor taps to reach whoever runs the page.
     *
     * @return array<int, array{type: string, value: string, href: string}>
     */
    public function contactButtons(): array
    {
        $digits = fn (string $number): string => preg_replace('/[^0-9+]/', '', $number) ?? '';

        return array_values(array_filter([
            $this->phone === null ? null : [
                'type' => 'phone',
                'value' => $this->phone,
                'href' => 'tel:'.$digits($this->phone),
            ],
            $this->whatsapp === null ? null : [
                'type' => 'whatsapp',
                'value' => $this->whatsapp,
                'href' => 'https://wa.me/'.ltrim($digits($this->whatsapp), '+'),
            ],
            $this->email === null ? null : [
                'type' => 'email',
                'value' => $this->email,
                'href' => 'mailto:'.$this->email,
            ],
            $this->website === null ? null : [
                'type' => 'website',
                'value' => preg_replace('#^https?://(www\.)?#i', '', rtrim($this->website, '/')) ?? $this->website,
                'href' => $this->website,
            ],
            $this->address === null || MapLinks::for($this->address) === null ? null : [
                'type' => 'address',
                'value' => $this->address,
                'href' => MapLinks::google($this->address),
            ],
        ]));
    }
}
