<?php

namespace App\Http\Controllers\Onboarding;

use App\Enums\OnboardingStep;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Onboarding\Concerns\RendersOnboardingStep;
use App\Http\Requests\Onboarding\AccountRequest;
use App\Models\User;
use App\Onboarding\CreateAccountFromDraft;
use App\Onboarding\OnboardingSession;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Response;

class AccountController extends Controller
{
    use RendersOnboardingStep;

    /**
     * Show the sign-up form that turns the draft into a real account.
     *
     * Anyone already signed in — an employee, or an account made before the
     * wizard moved to a guest flow — has nothing to create here.
     */
    public function show(OnboardingSession $onboarding): Response|RedirectResponse
    {
        if (($user = $onboarding->user()) !== null) {
            $user->advanceOnboardingFrom(OnboardingStep::Account);

            return to_route($user->onboarding_step->route());
        }

        return $this->renderStep($onboarding, OnboardingStep::Account, 'onboarding/account', [
            'email' => $onboarding->value('email'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Create the account, build its profile, and sign the person in.
     */
    public function store(
        AccountRequest $request,
        OnboardingSession $onboarding,
        CreateAccountFromDraft $accounts,
    ): RedirectResponse {
        $draft = $onboarding->draft();
        $data = $request->validated();

        // Signing in with a different address from the one on the card is
        // fine; left alone, it is the same one.
        $email = $data['email'] ?? $draft['email'] ?? null;

        if (! is_string($draft['name'] ?? null) || ! is_string($email)) {
            return to_route('onboarding.profile');
        }

        // Time has passed since the profile step checked; someone may have
        // taken the address or the handle in the meantime.
        if (User::where('email', $email)->exists()) {
            return to_route('onboarding.profile')->withErrors([
                'email' => __('That email address is already registered.'),
            ]);
        }

        if ($accounts->usernameTaken()) {
            return to_route('onboarding.username')->withErrors([
                'username' => __('That username is already taken.'),
            ]);
        }

        $user = $accounts->create(['email' => $email, 'password' => $data['password']]);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        // The answers now live in real records, so the draft has done its job.
        $onboarding->forgetDraft();

        $user->advanceOnboardingFrom(OnboardingStep::Account);

        return to_route($user->onboarding_step->route());
    }
}
