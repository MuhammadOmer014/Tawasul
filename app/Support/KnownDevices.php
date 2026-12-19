<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\NewDeviceSignIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Recognising the browsers an account signs in from. Each browser carries a
 * random id in a long-lived cookie (we keep only its hash); a sign-in from
 * one the account has not used before is emailed to the owner.
 *
 * The first browser an account is seen on is noted quietly: there is nothing
 * to compare it with, and it would otherwise mail every new sign-up.
 */
class KnownDevices
{
    public const COOKIE = 'device_id';

    /** Browsers keep a cookie for at most about 400 days. */
    private const COOKIE_MINUTES = 400 * 24 * 60;

    /** At most this many alerts an hour for one account. */
    private const ALERTS_PER_HOUR = 5;

    public function signedIn(Request $request, User $user): void
    {
        $id = $request->cookie(self::COOKIE);

        if (! is_string($id) || strlen($id) !== 40) {
            $id = Str::random(40);
        }

        // Renewed on every sign-in, so a browser in use is never forgotten.
        Cookie::queue(Cookie::make(self::COOKIE, $id, self::COOKIE_MINUTES, httpOnly: true));

        $hash = hash('sha256', $id);
        $device = $user->knownDevices()->where('device_hash', $hash)->first();

        if ($device !== null) {
            $device->forceFill(['last_seen_at' => now(), 'ip_address' => $request->ip()])->save();

            return;
        }

        $firstEver = ! $user->knownDevices()->exists();

        $user->knownDevices()->create([
            'device_hash' => $hash,
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'ip_address' => $request->ip(),
            'last_seen_at' => now(),
        ]);

        if ($firstEver || ! RateLimiter::attempt('new-device-alert:'.$user->getKey(), self::ALERTS_PER_HOUR, fn () => true, 3600)) {
            return;
        }

        $described = UserAgents::describe($request->userAgent());
        $name = $described['browser'] && $described['platform']
            ? __(':browser on :platform', ['browser' => $described['browser'], 'platform' => $described['platform']])
            : ($described['browser'] ?? $described['platform'] ?? __('Unknown device'));

        $notification = new NewDeviceSignIn(
            (string) $name,
            $request->ip(),
            now()->setTimezone($this->timezone($user)),
        );

        // After the response, so signing in is not held up by the mail server.
        defer(fn () => $user->notify($notification));
    }

    private function timezone(User $user): string
    {
        return $user->profiles()->first()?->timezone() ?? (string) config('app.appointment_timezone');
    }
}
