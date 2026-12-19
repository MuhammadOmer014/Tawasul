<?php

namespace App\Http\Controllers\Onboarding;

use App\Enums\OnboardingStep;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Onboarding\Concerns\RendersOnboardingStep;
use App\Onboarding\OnboardingSession;
use App\Support\AvatarCatalogue;
use App\Support\PhoneCountries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Response;

class PreviewController extends Controller
{
    use RendersOnboardingStep;

    /**
     * Show what a visitor will see once the profile goes live.
     */
    public function show(OnboardingSession $onboarding): Response
    {
        $name = $onboarding->value('name');
        $username = $onboarding->value('username');

        return $this->renderStep($onboarding, OnboardingStep::Preview, 'onboarding/preview', [
            'profile' => $name === null ? null : [
                'name' => $name,
                'username' => $username,
                'title' => $onboarding->value('title'),
                'designation' => $onboarding->value('designation'),
                'companyName' => $onboarding->value('company_name'),
                'category' => $onboarding->value('category'),
                'about' => $onboarding->value('about'),
                'email' => $onboarding->value('email'),
                'phone' => $this->phone($onboarding),
                'url' => $username === null ? null : url("/@{$username}"),
                'avatarUrl' => $this->avatarUrl($onboarding),
                'avatarBackground' => $onboarding->value('avatar_background'),
            ],
        ]);
    }

    /**
     * The dialling code and number as one displayable string.
     */
    private function phone(OnboardingSession $onboarding): ?string
    {
        $number = $onboarding->value('phone_number');

        if (! is_string($number) || trim($number) === '') {
            return null;
        }

        $dial = PhoneCountries::dialFor($onboarding->value('phone_country'));

        return trim(($dial ?? '').' '.$number);
    }

    /**
     * The picture chosen on the image step: an upload, or a gallery avatar.
     */
    private function avatarUrl(OnboardingSession $onboarding): ?string
    {
        $uploaded = $onboarding->value('avatar_path');

        if (is_string($uploaded)) {
            return Storage::disk('public')->url($uploaded);
        }

        $style = $onboarding->value('avatar_style');
        $seed = $onboarding->value('avatar_seed');

        return is_string($style) && is_string($seed)
            ? AvatarCatalogue::url($style, $seed)
            : null;
    }

    /**
     * Accept the preview and move on.
     */
    public function store(OnboardingSession $onboarding): RedirectResponse
    {
        $onboarding->advanceFrom(OnboardingStep::Preview);

        return to_route($onboarding->step()->route());
    }
}
