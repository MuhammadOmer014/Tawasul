<?php

namespace App\Support;

use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * "Trust this device": after a correct two-step code, the browser gets a
 * random token in a cookie and we keep its hash. Signing in again from there
 * with the right password skips the code until the trust runs out, it is
 * removed in settings, the password changes or two-step is switched off.
 */
class TrustedDevices
{
    public const COOKIE = 'trusted_device';

    public const DAYS = 30;

    /**
     * Trust the browser behind this request, returning the cookie it keeps.
     */
    public function trust(Request $request, User $user): Cookie
    {
        $token = Str::random(64);

        $device = $user->trustedDevices()->create([
            'token_hash' => hash('sha256', $token),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'ip_address' => $request->ip(),
            'last_used_at' => now(),
            'expires_at' => now()->addDays(self::DAYS),
        ]);

        return cookie(self::COOKIE, $device->id.'|'.$token, self::DAYS * 24 * 60, httpOnly: true);
    }

    /**
     * Whether this browser is one the user trusted, and still in date.
     */
    public function recognises(Request $request, User $user): bool
    {
        $device = $this->current($request, $user);

        if ($device === null) {
            return false;
        }

        $device->forceFill(['last_used_at' => now(), 'ip_address' => $request->ip()])->save();

        return true;
    }

    /**
     * The trusted device this browser's cookie points at, if it is valid.
     */
    public function current(Request $request, User $user): ?TrustedDevice
    {
        $value = $request->cookie(self::COOKIE);

        if (! is_string($value) || ! str_contains($value, '|')) {
            return null;
        }

        [$id, $token] = explode('|', $value, 2);

        $device = $user->trustedDevices()
            ->whereKey((int) $id)
            ->where('expires_at', '>', now())
            ->first();

        return $device !== null && hash_equals($device->token_hash, hash('sha256', $token))
            ? $device
            : null;
    }

    /**
     * How a session is named outside the session store: keyed with the app
     * key, so the id itself is never written anywhere else or sent out.
     */
    public static function sessionKey(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, (string) config('app.key'));
    }

    public function forgetAll(User $user): void
    {
        $user->trustedDevices()->delete();
    }
}
