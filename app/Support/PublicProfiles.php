<?php

namespace App\Support;

use App\Models\Profile;
use Illuminate\Http\Request;

/**
 * The two doors onto a public profile.
 *
 * Every public route is registered twice: under "@{username}", which shows the
 * owner's current profile, and under "P/{code}", which shows one particular
 * profile whichever is current. Controllers resolve through here so they work
 * the same behind either door, and every link they hand back keeps the visitor
 * behind the door they came in by.
 */
final class PublicProfiles
{
    /**
     * Whether this request came in through a profile's own code.
     */
    public static function viaCode(Request $request): bool
    {
        return $request->route('code') !== null;
    }

    /**
     * The live profile the current route addresses, or a 404.
     *
     * @param  array<int, string>  $with
     */
    public static function resolve(Request $request, array $with = []): Profile
    {
        if (! self::viaCode($request)) {
            return Profile::forHandle((string) $request->route('username'), $with);
        }

        return Profile::with($with)
            // Codes are generated lower-case; a reader may well shout them.
            ->where('code', mb_strtolower((string) $request->route('code')))
            ->live()
            ->firstOrFail();
    }

    /**
     * How the page builds its own links: the door, and the key that opens it.
     *
     * @return array{via: 'code'|'handle', value: string}
     */
    public static function key(Request $request, Profile $profile): array
    {
        return self::viaCode($request)
            ? ['via' => 'code', 'value' => $profile->code]
            : ['via' => 'handle', 'value' => (string) $profile->user->username];
    }

    /**
     * A URL for one of the public routes, behind the same door as this request.
     *
     * @param  string  $name  The name after "profile." or "profile.code.", e.g. "book".
     * @param  array<string, mixed>  $parameters
     */
    public static function url(Request $request, string $name, Profile $profile, array $parameters = []): string
    {
        return self::viaCode($request)
            ? route("profile.code.{$name}", ['code' => $profile->code, ...$parameters])
            : route("profile.{$name}", ['username' => $profile->user->username, ...$parameters]);
    }
}
