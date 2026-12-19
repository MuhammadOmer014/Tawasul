<?php

namespace App\Support;

use App\Models\Profile;
use App\Models\ProfileLink;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Whose profile someone was on when they hit a page that does not exist.
 *
 * Read from the address, since a missing page may match no route, and failing
 * that from the profile page the dead link was on.
 */
final class LostVisitor
{
    /**
     * That person's social links, or none when no live profile is involved.
     *
     * @return Collection<int, ProfileLink>
     */
    public static function links(Request $request): Collection
    {
        // An error page must never fail itself, whatever state the app is in.
        return rescue(
            fn () => (self::profileAt($request->path()) ?? self::profileAt(self::previousPath($request)))
                ?->links()->orderBy('position')->get() ?? collect(),
            fn () => collect(),
            report: false,
        );
    }

    /**
     * The live profile an address belongs to: "@handle/…" or "P/code/…".
     */
    private static function profileAt(?string $path): ?Profile
    {
        $path = ltrim((string) $path, '/');

        if (preg_match('#^P/([A-Za-z0-9]+)(/|$)#', $path, $match) === 1) {
            return Profile::where('code', mb_strtolower($match[1]))->live()->first();
        }

        if (preg_match('#^@([A-Za-z0-9_]+)(/|$)#', $path, $match) === 1) {
            return rescue(fn () => Profile::forHandle($match[1]), report: false);
        }

        return null;
    }

    /**
     * The page they came from, when it was one of ours.
     */
    private static function previousPath(Request $request): ?string
    {
        $previous = parse_url((string) $request->headers->get('referer'));

        return is_array($previous) && ($previous['host'] ?? null) === $request->getHost()
            ? ($previous['path'] ?? null)
            : null;
    }
}
