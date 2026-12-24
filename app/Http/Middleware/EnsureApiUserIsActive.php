<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The API twin of EnsureUserIsNotBlocked: a blocked account, or an employee
 * their company has blocked, is refused and loses its tokens on the next call.
 */
class EnsureApiUserIsActive
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ($user->isBlocked() || $user->isBlockedByCompany())) {
            $user->tokens()->delete();

            return response()->json([
                'message' => $user->isBlocked()
                    ? __('Your account has been blocked. Please contact support.')
                    : __('Your company has blocked your account. Please contact your company administrator.'),
            ], 403);
        }

        return $next($request);
    }
}
