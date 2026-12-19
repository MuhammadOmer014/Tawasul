<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * A slot a visitor has taken in a card owner's calendar.
 *
 * @property int $id
 * @property int $profile_id
 * @property int|null $profile_offering_id the service booked, if one was chosen
 * @property string|null $service_name the service's name when it was booked
 * @property int|null $visitor_id
 * @property string|null $guest_name
 * @property string|null $guest_email
 * @property string|null $guest_phone_country
 * @property string|null $guest_phone
 * @property Carbon $scheduled_at
 * @property string $status pending, confirmed, cancelled or completed
 * @property string|null $locale the language it was booked in
 * @property Carbon|null $reminded_at when the day-before reminder went out
 * @property Carbon|null $reminded_soon_at when the hour-before reminder went out
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'profile_id', 'profile_offering_id', 'service_name', 'visitor_id', 'guest_name', 'guest_email',
    'guest_phone_country', 'guest_phone', 'scheduled_at', 'status', 'locale',
])]
class Appointment extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'reminded_at' => 'datetime',
            'reminded_soon_at' => 'datetime',
        ];
    }

    /**
     * The card owner being booked.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Who booked it.
     *
     * @return BelongsTo<Visitor, $this>
     */
    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }

    /**
     * The booker's email, from what they typed or their account.
     */
    public function bookerEmail(): ?string
    {
        return $this->guest_email ?? $this->visitor?->email;
    }

    /**
     * The booker's own page for this booking: details, calendar links and a
     * way to cancel. Signed, so it works from an email with no account.
     */
    public function manageUrl(): string
    {
        return URL::signedRoute('bookings.show', $this);
    }

    /**
     * Whether the booker may still call it off themselves.
     */
    public function cancellableByBooker(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true)
            && $this->scheduled_at->greaterThan($this->localNow());
    }

    /**
     * Whether the appointment's time has gone by on the owner's clock.
     */
    public function isPast(): bool
    {
        return ! $this->scheduled_at->greaterThan($this->localNow());
    }

    /**
     * The time on the owner's clock right now.
     */
    public function localNow(): CarbonImmutable
    {
        return $this->profile->localNow();
    }

    /**
     * The time a clock in the given zone shows now, in the same form as
     * scheduled_at (wall-clock time with no zone of its own), so the two can
     * be compared directly.
     */
    public static function wallClock(string $zone): CarbonImmutable
    {
        $here = CarbonImmutable::now($zone);

        return CarbonImmutable::parse($here->format('Y-m-d H:i:s'), (string) config('app.timezone'));
    }
}
