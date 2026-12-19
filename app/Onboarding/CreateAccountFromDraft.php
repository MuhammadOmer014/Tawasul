<?php

namespace App\Onboarding;

use App\Enums\OnboardingStep;
use App\Models\User;
use App\Support\CardActivation;
use Illuminate\Support\Facades\DB;

/**
 * Turn what a guest answered in the wizard into an account.
 *
 * However they choose to sign in, with a password or through a provider, the
 * same answers have to survive: their handle, their profile and any card they
 * were part-way through activating.
 */
class CreateAccountFromDraft
{
    public function __construct(
        private readonly OnboardingSession $onboarding,
        private readonly CreateProfileFromDraft $createProfile,
        private readonly CardActivation $activation,
    ) {}

    /**
     * Whether a guest has answered anything worth carrying over.
     */
    public function hasDraft(): bool
    {
        return isset($this->onboarding->draft()['account_type']);
    }

    /**
     * Whether the only thing missing is a way to sign in.
     */
    public function isReady(): bool
    {
        return $this->hasDraft()
            && ($this->onboarding->draft()['step'] ?? null) === OnboardingStep::Account->value;
    }

    /**
     * Whether someone else claimed the chosen handle while the wizard was open.
     */
    public function usernameTaken(?User $except = null): bool
    {
        $username = $this->onboarding->draft()['username'] ?? null;

        return $username !== null && User::where('username', $username)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except?->id))
            ->exists();
    }

    /**
     * Open a new account holding the answers so far.
     *
     * @param  array<string, mixed>  $credentials  How they sign in: an email with a password or a provider's id.
     */
    public function create(array $credentials): User
    {
        $name = $this->onboarding->draft()['name'] ?? $credentials['name'] ?? __('New user');

        return DB::transaction(fn (): User => $this->fill(new User([...$credentials, 'name' => $name])));
    }

    /**
     * Put the answers on an account that exists but never began onboarding.
     */
    public function applyTo(User $user): User
    {
        return DB::transaction(fn (): User => $this->fill($user));
    }

    private function fill(User $user): User
    {
        $draft = $this->onboarding->draft();

        $user->fill([
            'username' => $draft['username'] ?? null,
            'account_type' => $draft['account_type'],
            'category' => $draft['category'] ?? null,
            'locale' => $draft['locale'] ?? 'en',
            'onboarding_step' => $draft['step'] ?? OnboardingStep::AccountType,
        ])->save();

        // The profile step is the first to ask for a name, so without one
        // there is no profile to make yet.
        $profile = isset($draft['name']) ? ($this->createProfile)($user, $draft) : null;

        // A card proved before the account existed has been waiting in the
        // session for someone to belong to.
        $card = $this->activation->claimPendingFor($user);

        if ($card !== null) {
            $profile?->forceFill(['card_id' => $card->id])->save();
        }

        return $user;
    }
}
