<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A browser someone told us to remember after passing two-step verification,
 * so signing in there needs only the password (or Google/Apple) until it
 * expires. The browser holds the token; we keep only its hash.
 *
 * @property int $id
 * @property int $user_id
 * @property string $token_hash
 * @property string|null $session_key
 * @property string|null $user_agent
 * @property string|null $ip_address
 * @property CarbonImmutable|null $last_used_at
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class TrustedDevice extends Model
{
    protected $fillable = ['user_id', 'token_hash', 'session_key', 'user_agent', 'ip_address', 'last_used_at', 'expires_at'];

    protected $hidden = ['token_hash', 'session_key'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
