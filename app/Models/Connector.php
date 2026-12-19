<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A third-party service a user has linked to their account.
 *
 * @property int $id
 * @property int $user_id
 * @property string $provider
 * @property string|null $account_label
 * @property string|null $access_token
 * @property string|null $refresh_token
 * @property array<string, mixed>|null $settings
 * @property array<int, string>|null $events
 * @property Carbon|null $last_delivered_at
 * @property string|null $last_error
 * @property Carbon|null $expires_at
 * @property Carbon|null $connected_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id', 'provider', 'account_label', 'access_token', 'refresh_token',
    'expires_at', 'connected_at', 'settings', 'events', 'last_delivered_at', 'last_error',
])]
#[Hidden(['access_token', 'refresh_token', 'settings'])]
class Connector extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        // Encrypted at rest: a database dump on its own should not hand over
        // anyone's mailbox or calendar.
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            // Holds a webhook URL, which is as good as a password.
            'settings' => 'encrypted:array',
            'events' => 'array',
            'expires_at' => 'datetime',
            'connected_at' => 'datetime',
            'last_delivered_at' => 'datetime',
        ];
    }

    /**
     * Whether the link is live rather than merely offered.
     */
    public function isConnected(): bool
    {
        return $this->connected_at !== null;
    }

    /**
     * Whether this connector should be told about the given event.
     */
    public function wants(string $event): bool
    {
        return $this->isConnected() && in_array($event, $this->events ?? [], true);
    }

    /**
     * Where a webhook connector posts to.
     */
    public function webhookUrl(): ?string
    {
        $url = $this->settings['url'] ?? null;

        return is_string($url) ? $url : null;
    }

    /**
     * The user who linked the service.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
