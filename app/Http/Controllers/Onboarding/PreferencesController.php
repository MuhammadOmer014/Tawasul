<?php

namespace App\Http\Controllers\Onboarding;

use App\Enums\OnboardingStep;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Onboarding\Concerns\RendersOnboardingStep;
use App\Http\Requests\Onboarding\PreferencesRequest;
use App\Onboarding\OnboardingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class PreferencesController extends Controller
{
    use RendersOnboardingStep;

    /**
     * Show the notification and newsletter toggles.
     */
    public function show(Request $request, OnboardingSession $onboarding): Response
    {
        $user = $request->user('web');

        return $this->renderStep($onboarding, OnboardingStep::Preferences, 'onboarding/preferences', [
            'preferences' => [
                'notifications' => $user->notifications_enabled,
                'newsletter' => $user->newsletter_enabled,
            ],
        ]);
    }

    /**
     * Store the toggles and move on.
     *
     * Appearance is deliberately absent: it is a device preference the theme
     * hook already persists client side.
     */
    public function store(PreferencesRequest $request): RedirectResponse
    {
        $user = $request->user('web');

        $user->forceFill([
            'notifications_enabled' => $request->boolean('notifications'),
            'newsletter_enabled' => $request->boolean('newsletter'),
        ])->save();

        $user->advanceOnboardingFrom(OnboardingStep::Preferences);

        return to_route($user->onboarding_step->route());
    }
}
