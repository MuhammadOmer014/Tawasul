<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restrict a route to the given roles.
 *
 * Used as role:super_admin or role:super_admin,company_admin. A role that
 * does not exist is a programming error, so it throws rather than quietly
 * letting everyone through.
 */
class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user('web');

        abort_if($user === null, 403);

        $allowed = array_map(fn (string $role): UserRole => UserRole::from($role), $roles);

        abort_unless($user->hasRole(...$allowed), 403);

        return $next($request);
    }
}
