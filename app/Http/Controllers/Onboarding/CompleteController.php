<?php

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class CompleteController extends Controller
{
    /**
     * Show the summary of everything set up during onboarding.
     */
    public function show(Request $request): Response
    {
        // Named guard: visitors are a second provider, so an unqualified
        // user() no longer says which kind of account this is.
        $user = $request->user('web');
        $profile = $user->currentProfile;
        $company = $user->ownedCompanies()->first();

        return Inertia::render('onboarding/complete', [
            'accountType' => $user->account_type?->label(),
            'userName' => $user->name,
            'username' => $user->username,
            'profile' => $profile === null ? null : [
                'name' => $profile->name,
                'url' => $user->publicUrl() ?? $profile->publicUrl(),
                'avatarUrl' => $profile->avatar_path === null
                    ? null
                    : Storage::disk('public')->url($profile->avatar_path),
            ],
            'departmentCount' => $company?->departments()->count() ?? 0,
            'teammateCount' => $company?->employees()->count() ?? 0,
        ]);
    }

    /**
     * Mark onboarding as finished and drop the user on their dashboard.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->user('web')->completeOnboarding();

        return to_route('dashboard');
    }
}
