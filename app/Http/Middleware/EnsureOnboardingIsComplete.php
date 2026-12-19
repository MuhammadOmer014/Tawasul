<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingIsComplete
{
    /**
     * Push users who have not finished onboarding back into the flow.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user !== null && ! $user->hasCompletedOnboarding()) {
            return redirect()->route($user->onboarding_step->route());
        }

        return $next($request);
    }
}
