<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use App\Support\AvatarCatalogue;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $card_id
 * @property int|null $company_id
 * @property int|null $department_id
 * @property string $code
 * @property string $type
 * @property string $name
 * @property string|null $title
 * @property string|null $designation
 * @property string|null $company_name
 * @property string|null $category
 * @property string|null $about
 * @property string|null $email
 * @property string|null $phone_country
 * @property string|null $phone_number
 * @property string|null $location
 * @property float|null $latitude the exact map pin, if the owner set one
 * @property float|null $longitude
 * @property bool $is_available
 * @property string|null $avatar_path
 * @property string|null $avatar_style
 * @property string|null $avatar_seed
 * @property string|null $avatar_background
 * @property string|null $cover_path
 * @property string|null $cover_preset
 * @property string $theme
 * @property string|null $locale
 * @property string|null $timezone chosen by the owner; null follows the country
 * @property-read int|null $upcoming_count bookings still to come, when counted
 * @property-read int|null $unread_count unread enquiries, when counted
 * @property string|null $google_review_url
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id', 'card_id', 'company_id', 'department_id', 'code', 'type', 'name', 'title',
    'designation', 'company_name', 'category', 'about', 'email',
    'phone_country', 'phone_number', 'location', 'latitude', 'longitude', 'avatar_path', 'avatar_style',
    'avatar_seed', 'avatar_background', 'cover_path', 'cover_preset', 'theme', 'locale',
    'google_review_url', 'is_active', 'is_available',
])]
class Profile extends Model
{
    /**
     * Find the live profile behind a handle, or fall through to a 404.
     *
     * Deliberately not gated on finishing onboarding: the profile is complete
     * the moment the account step creates it, and the steps after that
     * (preferences, team) change nothing a visitor sees. Someone who taps a
     * card should not get a dead page because the owner never clicked the last
     * button.
     *
     * @param  array<int, string>  $with
     */
    public static function forHandle(string $username, array $with = []): self
    {
        $user = User::where('username', $username)->firstOrFail();

        return self::with($with)
            ->whereKey($user->current_profile_id)
            ->live()
            ->firstOrFail();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_available' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /**
     * Generate a short, unique, URL-safe profile code.
     */
    public static function generateCode(): string
    {
        do {
            $code = Str::lower(Str::random(8));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    /**
     * The public URL visitors land on when a card is tapped.
     */
    public function publicUrl(): string
    {
        return route('profile.code.show', $this->code);
    }

    /**
     * The user who owns the profile.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The company the profile belongs to.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * The department the profile is filed under.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * The card this profile lives on, if it came from one.
     *
     * Null for a profile created by self sign-up rather than issued.
     *
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    /**
     * The social links shown on the public page.
     *
     * @return HasMany<ProfileLink, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(ProfileLink::class)->orderBy('position');
    }

    /**
     * The opening hours shown on the public page.
     *
     * @return HasMany<ProfileHour, $this>
     */
    public function hours(): HasMany
    {
        return $this->hasMany(ProfileHour::class)->orderBy('day');
    }

    /**
     * The work shown in the projects card.
     *
     * @return HasMany<ProfileProject, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(ProfileProject::class)->orderBy('position');
    }

    /**
     * Images, videos and files shown in the media tab.
     *
     * @return HasMany<ProfileMedium, $this>
     */
    public function media(): HasMany
    {
        return $this->hasMany(ProfileMedium::class)->orderBy('position');
    }

    /**
     * The strip of stories above the posts feed.
     *
     * @return HasMany<ProfileStory, $this>
     */
    public function stories(): HasMany
    {
        // Expired stories are gone from the strip but stay in the table,
        // so an owner can still see what they posted.
        return $this->hasMany(ProfileStory::class)->live()->orderBy('position');
    }

    /**
     * Updates shown in the posts tab.
     *
     * @return HasMany<ProfilePost, $this>
     */
    public function posts(): HasMany
    {
        // Insertion order breaks ties so posts made in the same second do not
        // shuffle between requests.
        return $this->hasMany(ProfilePost::class)->latest()->orderByDesc('id');
    }

    /**
     * Messages visitors have sent from the public page.
     *
     * @return HasMany<ProfileInquiry, $this>
     */
    public function inquiries(): HasMany
    {
        return $this->hasMany(ProfileInquiry::class)->latest();
    }

    /**
     * Ratings left on the public page.
     *
     * @return HasMany<ProfileReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProfileReview::class)->latest();
    }

    /**
     * Questions put to whoever taps the card.
     *
     * @return HasMany<ProfilePoll, $this>
     */
    public function polls(): HasMany
    {
        return $this->hasMany(ProfilePoll::class)->orderBy('position');
    }

    /**
     * The picture chosen during onboarding: an upload, or a gallery avatar.
     */
    public function avatarUrl(): ?string
    {
        if ($this->avatar_path !== null) {
            return Storage::disk('public')->url($this->avatar_path);
        }

        return $this->avatar_style !== null && $this->avatar_seed !== null
            ? AvatarCatalogue::url($this->avatar_style, $this->avatar_seed)
            : null;
    }

    /**
     * Slots visitors have booked.
     *
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->orderBy('scheduled_at');
    }

    /**
     * Extra ways to reach the person, beyond the primary email and phone.
     *
     * @return HasMany<ProfileContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(ProfileContact::class)->orderBy('position');
    }

    /**
     * The products and services, in the owner's order.
     *
     * @return HasMany<ProfileOffering, $this>
     */
    public function offerings(): HasMany
    {
        return $this->hasMany(ProfileOffering::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Order requests for the profile's products.
     *
     * @return HasMany<ProfileOrder, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(ProfileOrder::class);
    }

    /**
     * Profiles a visitor may open: switched on, and not belonging to someone
     * their company has blocked.
     *
     * @param  Builder<Profile>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $query->where('profiles.is_active', true)
            ->whereNotExists(fn ($blocked) => $blocked->from('company_members')
                ->whereColumn('company_members.company_id', 'profiles.company_id')
                ->whereColumn('company_members.user_id', 'profiles.user_id')
                ->whereNotNull('company_members.blocked_at'));
    }

    /**
     * Countries spanning several zones, and the one most of their people
     * live in. PHP lists a country's zones alphabetically, which would put
     * all of Spain on Ceuta and all of the USA on Adak.
     */
    private const MAIN_ZONES = [
        'AR' => 'America/Argentina/Buenos_Aires',
        'AU' => 'Australia/Sydney',
        'BR' => 'America/Sao_Paulo',
        'CA' => 'America/Toronto',
        'CD' => 'Africa/Kinshasa',
        'CL' => 'America/Santiago',
        'CN' => 'Asia/Shanghai',
        'EC' => 'America/Guayaquil',
        'ES' => 'Europe/Madrid',
        'ID' => 'Asia/Jakarta',
        'KZ' => 'Asia/Almaty',
        'MN' => 'Asia/Ulaanbaatar',
        'MX' => 'America/Mexico_City',
        'MY' => 'Asia/Kuala_Lumpur',
        'NZ' => 'Pacific/Auckland',
        'PT' => 'Europe/Lisbon',
        'RU' => 'Europe/Moscow',
        'UA' => 'Europe/Kyiv',
        'US' => 'America/New_York',
        'UZ' => 'Asia/Tashkent',
    ];

    /**
     * The time zone the owner works in: their own choice, otherwise the
     * main one of the profile's country, otherwise the site default.
     */
    public function timezone(): string
    {
        // Read raw: a profile loaded with a narrow select may not carry it.
        $chosen = $this->attributes['timezone'] ?? null;

        if (is_string($chosen) && in_array($chosen, \DateTimeZone::listIdentifiers(), true)) {
            return $chosen;
        }

        return self::zoneForCountry($this->phone_country)
            ?? (string) config('app.appointment_timezone');
    }

    /**
     * The main time zone of a country, by its ISO code.
     */
    public static function zoneForCountry(?string $country): ?string
    {
        if ($country === null || preg_match('/^[A-Za-z]{2}$/', $country) !== 1) {
            return null;
        }

        $country = strtoupper($country);

        return self::MAIN_ZONES[$country]
            ?? \DateTimeZone::listIdentifiers(\DateTimeZone::PER_COUNTRY, $country)[0]
            ?? null;
    }

    /**
     * The time on the owner's clock right now, in the form appointment
     * times are stored in, so the two compare directly.
     */
    public function localNow(): CarbonImmutable
    {
        return Appointment::wallClock($this->timezone());
    }
}
