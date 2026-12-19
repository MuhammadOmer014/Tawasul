<?php

namespace App\Http\Controllers;

use App\Enums\AccountType;
use App\Enums\OnboardingStep;
use App\Models\Card;
use App\Onboarding\OnboardingSession;
use App\Support\CardActivation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response as InertiaResponse;

/**
 * Claiming a card from the link in the activation email.
 *
 * The link proves which card; the code proves the person holding it. Both are
 * needed, so an intercepted email link on its own gets nowhere.
 */
class ActivationController extends Controller
{
    /**
     * Ask for the code that came with the link.
     */
    public function show(Request $request, string $token): InertiaResponse|RedirectResponse
    {
        $card = $this->resolve($token);

        // Someone coming back to a link they have already used gets told so,
        // rather than a bare 404 that reads like the link was wrong.
        if ($card->isActivated()) {
            $user = $request->user('web');

            // If it is their own card, telling them to sign in is no help.
            // Send them wherever they actually need to be: the rest of the
            // wizard if they never finished it, otherwise their dashboard.
            if ($user !== null && $card->user_id === $user->id) {
                return $user->hasCompletedOnboarding()
                    ? to_route('dashboard')
                    : redirect()->route($user->onboarding_step->route());
            }

            return inertia('activation/claimed', [
                'serial' => $card->serial,
                // A guest has to sign in; someone signed in as the wrong
                // account needs to know that is why they are stuck.
                'signedIn' => $user !== null,
            ]);
        }

        return inertia('activation/show', [
            'serial' => $card->serial,
            'issuedToName' => $card->issued_to_name,
            'token' => $token,
        ]);
    }

    /**
     * Check the code and either bind the card or start onboarding.
     */
    public function store(
        Request $request,
        CardActivation $activation,
        OnboardingSession $onboarding,
        string $token,
    ): RedirectResponse {
        $card = $this->resolve($token);

        if ($card->isActivated()) {
            return to_route('login')->with('status', __(
                'That card has already been activated. Sign in to reach it.',
            ));
        }

        $validated = $request->validate([
            'code' => ['required', 'string'],
        ]);

        if (! $card->hasValidCode(trim($validated['code']))) {
            return back()->withErrors(['code' => __('That code does not match this card.')]);
        }

        $user = $request->user('web');

        // Someone already signed in simply gains the card. Everyone else has
        // to build an account first, so the card waits in the session.
        if ($user !== null) {
            $activation->claim($card, $user);

            return $user->hasCompletedOnboarding()
                ? to_route('dashboard')->with('status', __('Card :serial is now yours.', ['serial' => $card->serial]))
                : redirect()->route($user->onboarding_step->route());
        }

        $activation->remember($card);

        // The card already says what kind it is, chosen when it was issued.
        // Asking the recipient to pick again is a question with a right answer
        // they cannot see, and a wrong one would contradict the card they hold.
        $accountType = AccountType::tryFrom($card->type);

        if ($accountType === null) {
            return to_route('onboarding.account-type')
                ->with('status', __('Card :serial confirmed. Let us set it up.', ['serial' => $card->serial]));
        }

        $onboarding->remember(['account_type' => $accountType->value]);
        $onboarding->advanceFrom(OnboardingStep::AccountType);

        return redirect()->route($onboarding->step()->route())
            ->with('status', __('Card :serial confirmed. Let us set up your profile.', [
                'serial' => $card->serial,
            ]));
    }

    /**
     * The card behind an activation token, or a 404.
     */
    private function resolve(string $token): Card
    {
        $card = Card::where('activation_token', $token)->firstOrFail();

        // A blocked card cannot be claimed. Whether it has already been
        // claimed is left to the caller, which has a friendlier answer than
        // an error page.
        abort_if($card->isBlocked(), 403, __('This card has been blocked.'));

        return $card;
    }
}
