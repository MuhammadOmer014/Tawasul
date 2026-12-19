<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turn a blocked account away at the door.
 *
 * Checked on every signed-in request rather than only at login, so blocking
 * someone takes effect on their next click instead of whenever their session
 * happens to expire.
 */
class EnsureUserIsNotBlocked
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user !== null && $user->isBlockedByCompany()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', __(
                'Your company has blocked your account. Please contact your company administrator.',
            ));
        }

        if ($user !== null && $user->isBlocked()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', __(
                'Your account has been blocked. Please contact support.',
            ));
        }

        return $next($request);
    }
}
