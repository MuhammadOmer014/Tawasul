<?php

namespace App\Http\Middleware;

use App\Models\Card;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shut out a holder whose every card has been blocked.
 *
 * Someone who never had a card issued to them is untouched: self sign-up does
 * not create one, and those accounts are not what blocking is aimed at.
 */
class EnsureCardIsNotBlocked
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user !== null && $this->everyCardIsBlocked($user->id)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', __(
                'Your card has been blocked. Please contact support.',
            ));
        }

        return $next($request);
    }

    /**
     * Whether the user holds cards and none of them still works.
     */
    private function everyCardIsBlocked(int $userId): bool
    {
        $cards = Card::where('user_id', $userId);

        return $cards->clone()->exists()
            && ! $cards->clone()->whereNull('locked_at')->exists();
    }
}
