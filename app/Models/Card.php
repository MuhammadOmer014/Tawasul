<?php

namespace App\Models;

use App\Enums\CardStatus;
use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $serial
 * @property int|null $user_id
 * @property int|null $created_by
 * @property string|null $issued_to_name
 * @property string|null $issued_to_email
 * @property string|null $activation_token
 * @property string $type
 * @property string|null $activation_code
 * @property Carbon|null $activation_code_expires_at
 * @property Carbon|null $activated_at
 * @property Carbon|null $locked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'serial', 'user_id', 'created_by', 'issued_to_name', 'issued_to_email',
    'type', 'activation_code', 'activation_token',
    'activation_code_expires_at', 'activated_at', 'locked_at',
])]
#[Hidden(['activation_code', 'activation_token'])]
class Card extends Model
{
    /** @use HasFactory<CardFactory> */
    use HasFactory;

    /**
     * The fixed prefix every card serial carries.
     */
    public const SERIAL_PREFIX = 'TWS-';

    /**
     * Normalise a serial typed by hand, with or without the fixed prefix.
     *
     * The activation field renders the prefix as a static addon, so most people
     * type only the tail; pasting a whole serial has to keep working too.
     */
    public static function normaliseSerial(string $serial): string
    {
        $serial = mb_strtoupper(trim($serial));

        if ($serial === '' || str_starts_with($serial, self::SERIAL_PREFIX)) {
            return $serial;
        }

        return self::SERIAL_PREFIX.$serial;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activation_code_expires_at' => 'datetime',
            'activated_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    /**
     * Whether the card has already been claimed by a user.
     */
    public function isActivated(): bool
    {
        return $this->activated_at !== null;
    }

    /**
     * Whether the given one-time code matches the one printed on the card.
     *
     * Pre-printed codes carry no expiry, so a null expiry never expires.
     */
    public function hasValidCode(string $code): bool
    {
        return $this->activation_code !== null
            && hash_equals($this->activation_code, $code)
            && ($this->activation_code_expires_at === null || $this->activation_code_expires_at->isFuture());
    }

    /**
     * The user the card belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Where the card stands right now.
     */
    public function status(): CardStatus
    {
        return match (true) {
            $this->locked_at !== null => CardStatus::Blocked,
            $this->activated_at !== null => CardStatus::Active,
            default => CardStatus::Pending,
        };
    }

    /**
     * Whether the card may currently be used.
     */
    public function isBlocked(): bool
    {
        return $this->locked_at !== null;
    }

    /**
     * Narrow a query to one derived status.
     *
     * Named apart from status() so the scope and the accessor do not collide
     * on the model.
     *
     * @param  Builder<Card>  $query
     */
    public function scopeOfStatus(Builder $query, CardStatus $status): void
    {
        match ($status) {
            CardStatus::Blocked => $query->whereNotNull('locked_at'),
            CardStatus::Active => $query->whereNull('locked_at')->whereNotNull('activated_at'),
            CardStatus::Pending => $query->whereNull('locked_at')->whereNull('activated_at'),
        };
    }

    /**
     * A serial no card is using yet.
     */
    public static function generateSerial(): string
    {
        do {
            $serial = self::SERIAL_PREFIX.Str::upper(Str::random(8));
        } while (static::where('serial', $serial)->exists());

        return $serial;
    }

    /**
     * The six digits printed on a card.
     */
    public static function generateActivationCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * The link a recipient follows, carrying the token but never the code.
     *
     * Splitting the two means an intercepted link on its own is not enough to
     * claim the card.
     */
    public function activationUrl(): string
    {
        // Built by hand rather than from a route name: module B registers
        // the screen behind this path, and the mail has to be sendable
        // before it exists.
        return url('/activate/'.$this->activation_token);
    }

    /**
     * The profiles this card opens.
     *
     * @return HasMany<Profile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /**
     * The super admin who issued the card.
     *
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
