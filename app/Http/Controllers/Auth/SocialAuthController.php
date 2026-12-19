<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OnboardingStep;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Onboarding\CreateAccountFromDraft;
use App\Onboarding\OnboardingSession;
use App\Support\CardActivation;
use App\Support\EmailTwoFactorCodes;
use App\Support\SocialProviders;
use App\Support\TrustedDevices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

/**
 * Signing a card owner in through Google, Apple or Facebook.
 *
 * Separate from VisitorAuthController: that one signs people in to comment on
 * someone else's card, this one signs them in to their own account.
 */
class SocialAuthController extends Controller
{
    /**
     * Send the owner off to the provider.
     */
    public function redirect(string $provider): SymfonyRedirect|RedirectResponse
    {
        $label = SocialProviders::label($provider);

        abort_if($label === null, 404);

        if (! SocialProviders::isConfigured($provider)) {
            return back()->with('error', __(':provider sign-in is not available yet.', [
                'provider' => $label,
            ]));
        }

        return $this->driver($provider)->redirect();
    }

    /**
     * Take the owner back, signing them in or opening an account.
     */
    public function callback(
        Request $request,
        OnboardingSession $onboarding,
        CreateAccountFromDraft $accounts,
        CardActivation $activation,
        string $provider,
    ): RedirectResponse {
        // Someone who came from the end of the wizard goes back to it when
        // something is wrong, not to a login screen they never saw.
        $origin = $accounts->isReady() ? 'onboarding.account' : 'login';

        abort_unless(SocialProviders::isConfigured($provider), 404);

        try {
            $account = $this->driver($provider)->user();
        } catch (\Throwable $e) {
            // Saying no on the provider's screen comes back as ?error=; anything
            // else (an expired state, a network or certificate failure) is a
            // fault worth finding in the log, not just a quiet trip back.
            if (! $request->has('error')) {
                report($e);
            }

            return to_route($origin)->with('error', __('Sign in was cancelled.'));
        }

        $user = User::where('social_provider', $provider)
            ->where('social_id', $account->getId())
            ->first();

        if ($user === null) {
            $existing = $account->getEmail() === null
                ? null
                : User::where('email', $account->getEmail())->first();

            if ($existing !== null) {
                // Never adopt an account just because the provider claims the
                // address: an unverified email would hand it to anyone who can
                // type it into a sign-up form.
                if (! $this->verifiedEmail($account)) {
                    return to_route($origin)->with('error', __(
                        'An account already uses that email address. Sign in with your password instead.',
                    ));
                }

                $existing->forceFill([
                    'social_provider' => $provider,
                    'social_id' => $account->getId(),
                    'avatar_url' => $existing->avatar_url ?? $account->getAvatar(),
                    'email_verified_at' => $existing->email_verified_at ?? now(),
                ])->save();

                $user = $existing;
            }
        }

        // The step is set here rather than left to the column default, which
        // would leave it unset on the instance we go on to redirect with.
        // Answers given in the wizard before signing in belong to whoever just
        // did, as long as they have not begun one of their own.
        $usesDraft = $accounts->hasDraft()
            && ($user === null || ($user->onboarding_completed_at === null
                && $user->account_type === null
                && $user->onboarding_step === OnboardingStep::AccountType));

        if ($usesDraft && $accounts->usernameTaken($user)) {
            return to_route('onboarding.username')->withErrors([
                'username' => __('That username is already taken.'),
            ]);
        }

        if ($user === null) {
            $credentials = [
                'name' => $account->getName() ?? $account->getNickname() ?? __('New user'),
                'email' => $account->getEmail(),
                'social_provider' => $provider,
                'social_id' => $account->getId(),
                'avatar_url' => $account->getAvatar(),
            ];

            // Facebook may keep the address to itself; the one typed into the
            // wizard then stands in, unproven, as it would with a password.
            $typed = $onboarding->draft()['email'] ?? null;

            if ($usesDraft && $credentials['email'] === null
                && $typed !== null && ! User::where('email', $typed)->exists()) {
                $credentials['email'] = $typed;
            }

            $user = $usesDraft
                ? $accounts->create($credentials)
                : User::create([...$credentials, 'onboarding_step' => OnboardingStep::AccountType]);
        } elseif ($usesDraft && ! $this->owesSecondStep($request, $user)) {
            $accounts->applyTo($user);
        }

        // The provider has already proved the address, so there is nothing for
        // our own verification mail to add.
        if ($user->email_verified_at === null && $this->verifiedEmail($account)) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        // The provider stands in for the password, not for the second step:
        // someone with two-step verification on still owes their code.
        if ($this->owesSecondStep($request, $user)) {
            return $this->twoFactorChallenge($request, $user);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        // A card proved in the wizard still goes to the person who proved it,
        // even when it turns out they already had an account.
        $activation->claimPendingFor($user);

        if ($user->onboarding_completed_at !== null) {
            $hadDraft = $accounts->hasDraft();
            $onboarding->forgetDraft();

            return $hadDraft
                ? to_route('dashboard')->with('status', __('You already have an account, so we signed you in to it.'))
                : to_route('dashboard');
        }

        if ($user->onboarding_step === OnboardingStep::Account) {
            $user->advanceOnboardingFrom(OnboardingStep::Account);
            $onboarding->forgetDraft();
        }

        return redirect()->route($user->onboarding_step->route());
    }

    /**
     * Whether a code is still needed before this person may come in.
     */
    private function owesSecondStep(Request $request, User $user): bool
    {
        return ($user->hasEnabledTwoFactorAuthentication() || $user->hasEmailTwoFactor())
            && ! app(TrustedDevices::class)->recognises($request, $user);
    }

    /**
     * Hand over to the same code screen a password sign-in reaches, leaving
     * the account in the session the way Fortify's own step does.
     */
    private function twoFactorChallenge(Request $request, User $user): RedirectResponse
    {
        $request->session()->put([
            'login.id' => $user->getKey(),
            'login.remember' => true,
        ]);

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            app(EmailTwoFactorCodes::class)->send($user);
            $request->session()->flash('two-factor-email-sent', true);
        }

        TwoFactorAuthenticationChallenged::dispatch($user);

        return to_route('two-factor.login');
    }

    /**
     * The driver pointed at this flow's callback.
     *
     * Owners and visitors come back to different URLs, so neither can rely on
     * the single redirect in the services config.
     */
    private function driver(string $provider): SocialiteProvider
    {
        // Set before resolving, since the driver reads its redirect out of the
        // config when it is built.
        config([
            "services.{$provider}.redirect" => route('social.callback', $provider),
        ]);

        return Socialite::driver($provider);
    }

    /**
     * Whether the provider says it has checked the address itself.
     *
     * Google and Apple both report this; Facebook does not, so an account
     * from there is treated as unproven.
     */
    private function verifiedEmail(SocialiteUser $account): bool
    {
        $claim = $account->user['email_verified'] ?? null;

        return $claim === true || $claim === 'true';
    }
}
