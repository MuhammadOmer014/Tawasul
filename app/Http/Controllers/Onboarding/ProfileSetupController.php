<?php

namespace App\Http\Controllers\Onboarding;

use App\Enums\OnboardingStep;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Onboarding\Concerns\RendersOnboardingStep;
use App\Http\Requests\Onboarding\ProfileSetupRequest;
use App\Onboarding\CreateProfileFromDraft;
use App\Onboarding\OnboardingSession;
use App\Support\PhoneCountries;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class ProfileSetupController extends Controller
{
    use RendersOnboardingStep;

    /**
     * Show the profile setup form for the chosen account type.
     */
    public function show(OnboardingSession $onboarding): Response
    {
        return $this->renderStep($onboarding, OnboardingStep::ProfileSetup, 'onboarding/profile', [
            'accountType' => $onboarding->accountType()?->value,
            'countries' => PhoneCountries::options(),
            'defaults' => [
                'name' => $onboarding->value('name') ?? $onboarding->user()?->name,
                'email' => $onboarding->value('email') ?? $onboarding->user()?->email,
                'company_name' => $onboarding->value('company_name'),
                'about' => $onboarding->value('about'),
                'google_review_url' => $onboarding->value('google_review_url'),
                'phone_country' => $onboarding->value('phone_country', 'AE'),
                'phone_number' => $onboarding->value('phone_number'),
                // Until chosen, the card starts in the language they are using.
                'locale' => $onboarding->value('locale', app()->getLocale()),
            ],
        ]);
    }

    /**
     * Record the profile answers.
     *
     * Guests have no user to hang a profile off yet, so the answers wait in the
     * draft until the account step. Employees invited by a company already have
     * one, so their profile is created straight away.
     */
    public function store(ProfileSetupRequest $request, OnboardingSession $onboarding, CreateProfileFromDraft $createProfile): RedirectResponse
    {
        $onboarding->remember($request->validated());

        if (($user = $onboarding->user()) !== null) {
            $createProfile($user, $onboarding->draft());
        }

        $onboarding->advanceFrom(OnboardingStep::ProfileSetup);

        return to_route($onboarding->step()->route());
    }
}
