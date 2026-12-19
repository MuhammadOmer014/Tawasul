<?php

namespace App\Http\Controllers\Onboarding;

use App\Enums\OnboardingStep;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Onboarding\Concerns\RendersOnboardingStep;
use App\Http\Requests\Onboarding\UsernameRequest;
use App\Models\User;
use App\Onboarding\OnboardingSession;
use App\Support\ReservedUsernames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class UsernameController extends Controller
{
    use RendersOnboardingStep;

    /**
     * Show the handle picker.
     */
    public function show(OnboardingSession $onboarding): Response
    {
        return $this->renderStep($onboarding, OnboardingStep::Username, 'onboarding/username', [
            'username' => $onboarding->value('username'),
            'prefix' => str_replace(['https://', 'http://'], '', rtrim(config('app.url'), '/')).'/@',
        ]);
    }

    /**
     * Answer the debounced availability check from the field.
     */
    public function available(Request $request): JsonResponse
    {
        $username = mb_strtolower(trim((string) $request->query('username', '')));

        if (preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username) !== 1) {
            return response()->json(['available' => false, 'reason' => 'format']);
        }

        if (ReservedUsernames::taken($username)) {
            return response()->json(['available' => false, 'reason' => 'reserved']);
        }

        $taken = User::where('username', $username)
            ->when($request->user() !== null, fn ($query) => $query->whereKeyNot($request->user()->id))
            ->exists();

        return response()->json([
            'available' => ! $taken,
            'reason' => $taken ? 'taken' : null,
        ]);
    }

    /**
     * Store the handle and move on.
     */
    public function store(UsernameRequest $request, OnboardingSession $onboarding): RedirectResponse
    {
        $onboarding->remember(['username' => $request->validated('username')]);

        $onboarding->advanceFrom(OnboardingStep::Username);

        return to_route($onboarding->step()->route());
    }
}
