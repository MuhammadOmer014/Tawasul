<?php

namespace App\Http\Middleware;

use App\Enums\OnboardingStep;
use App\Onboarding\OnboardingSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingStepIsReachable
{
    /**
     * Keep people from jumping to an onboarding step they have not unlocked.
     *
     * The step guarded by each route group is passed as a middleware parameter,
     * so this can compare it against the progress actually made — whether that
     * lives on a signed-in user or in a guest's session draft.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $step): Response
    {
        $onboarding = new OnboardingSession($request);

        if ($onboarding->user()?->hasCompletedOnboarding() === true) {
            return redirect()->route('dashboard');
        }

        $target = OnboardingStep::from($step);
        $reached = $onboarding->step();

        if (! $target->reachedBy($reached, $onboarding->accountType())) {
            return redirect()->route($reached->route());
        }

        return $next($request);
    }
}
