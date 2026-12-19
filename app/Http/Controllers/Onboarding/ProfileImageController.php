<?php

namespace App\Http\Controllers\Onboarding;

use App\Enums\OnboardingStep;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Onboarding\Concerns\RendersOnboardingStep;
use App\Http\Requests\Onboarding\ProfileImageRequest;
use App\Onboarding\CreateProfileFromDraft;
use App\Onboarding\OnboardingSession;
use App\Support\AvatarCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Response;

class ProfileImageController extends Controller
{
    use RendersOnboardingStep;

    /**
     * Show the avatar picker, with a live preview of the profile so far.
     */
    public function show(OnboardingSession $onboarding): Response
    {
        $uploaded = $onboarding->value('avatar_path');
        $style = $onboarding->value('avatar_style');
        $seed = $onboarding->value('avatar_seed');

        return $this->renderStep($onboarding, OnboardingStep::ProfileImage, 'onboarding/profile-image', [
            'preview' => [
                'name' => $onboarding->value('name'),
                'username' => $onboarding->value('username'),
                'uploadedUrl' => is_string($uploaded) ? Storage::disk('public')->url($uploaded) : null,
                'style' => $style,
                'seed' => $seed,
                'background' => $onboarding->value('avatar_background'),
            ],
            'gallery' => AvatarCatalogue::gallery(),
            'backgrounds' => AvatarCatalogue::backgrounds(),
        ]);
    }

    /**
     * Store the chosen picture and move on.
     */
    public function store(ProfileImageRequest $request, OnboardingSession $onboarding, CreateProfileFromDraft $createProfile): RedirectResponse
    {
        $data = $request->validated();
        $upload = $request->file('avatar');

        $onboarding->remember([
            'avatar_background' => $data['avatar_background'] ?? null,
            // An upload and a gallery avatar are alternatives, so choosing one
            // clears the other.
            ...$upload !== null
                ? [
                    'avatar_path' => $upload->store('profiles/avatars', 'public'),
                    'avatar_style' => null,
                    'avatar_seed' => null,
                ]
                : [
                    'avatar_path' => null,
                    'avatar_style' => $data['avatar_style'] ?? null,
                    'avatar_seed' => $data['avatar_seed'] ?? null,
                ],
        ]);

        if (($user = $onboarding->user()) !== null) {
            $createProfile($user, $onboarding->draft());
        }

        $onboarding->advanceFrom(OnboardingStep::ProfileImage);

        return to_route($onboarding->step()->route());
    }
}
