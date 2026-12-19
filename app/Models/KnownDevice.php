<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A browser an account has signed in from before. Signing in from one not
 * on the list sends a "new sign-in" email.
 *
 * @property int $id
 * @property int $user_id
 * @property string $device_hash
 * @property string|null $user_agent
 * @property string|null $ip_address
 * @property CarbonImmutable|null $last_seen_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class KnownDevice extends Model
{
    protected $fillable = ['user_id', 'device_hash', 'user_agent', 'ip_address', 'last_seen_at'];

    protected $hidden = ['device_hash'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
