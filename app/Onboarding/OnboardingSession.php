<?php

namespace App\Onboarding;

use App\Enums\AccountType;
use App\Enums\OnboardingStep;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * The answers collected so far, wherever they happen to live.
 *
 * Most people walk the wizard signed out, so their answers accumulate in the
 * session until the account step creates the account. Employees invited by a
 * company are already signed in, and their answers go straight onto the user.
 * Every step controller talks to this instead of caring which case it is in.
 */
class OnboardingSession
{
    /**
     * The session key holding a guest's draft.
     */
    private const KEY = 'onboarding.draft';

    public function __construct(private readonly Request $request) {}

    /**
     * The signed-in user, if the account already exists.
     */
    public function user(): ?User
    {
        return $this->request->user('web');
    }

    /**
     * Whether the answers are still only in the session.
     */
    public function isGuest(): bool
    {
        return $this->user() === null;
    }

    /**
     * The step the wizard has reached.
     */
    public function step(): OnboardingStep
    {
        return $this->user()->onboarding_step
            ?? OnboardingStep::tryFrom($this->draft()['step'] ?? '')
            ?? OnboardingStep::AccountType;
    }

    /**
     * The account type chosen on the first step.
     */
    public function accountType(): ?AccountType
    {
        if (($user = $this->user()) !== null) {
            return $user->account_type;
        }

        return AccountType::tryFrom($this->draft()['account_type'] ?? '');
    }

    /**
     * The answers that map onto real columns on the users table. Everything
     * else describes the profile and stays in the draft until it is created.
     *
     * @var array<int, string>
     */
    private const USER_COLUMNS = ['account_type', 'category', 'username', 'locale'];

    /**
     * Read one answer, falling back to the given default.
     */
    public function value(string $key, mixed $default = null): mixed
    {
        $user = $this->user();

        if ($user !== null && in_array($key, self::USER_COLUMNS, true)) {
            return $user->getAttribute($key) ?? $default;
        }

        return $this->draft()[$key] ?? $default;
    }

    /**
     * Record answers against the user when there is one, the draft otherwise.
     *
     * @param  array<string, mixed>  $answers
     */
    public function remember(array $answers): void
    {
        $user = $this->user();

        if ($user === null) {
            $this->request->session()->put(self::KEY, [...$this->draft(), ...$answers]);

            return;
        }

        $columns = array_intersect_key($answers, array_flip(self::USER_COLUMNS));

        if ($columns !== []) {
            $user->forceFill($columns)->save();
        }

        $rest = array_diff_key($answers, $columns);

        if ($rest !== []) {
            $this->request->session()->put(self::KEY, [...$this->draft(), ...$rest]);
        }
    }

    /**
     * Move on to whatever follows the given step.
     */
    public function advanceFrom(OnboardingStep $step): void
    {
        $user = $this->user();

        if ($user !== null) {
            $user->advanceOnboardingFrom($step);

            return;
        }

        $next = $step->next($this->accountType());

        // Only ever move forward, so re-submitting an earlier step does not
        // rewind progress already made.
        if (! $next->reachedBy($this->step(), $this->accountType())) {
            $this->remember(['step' => $next->value]);
        }
    }

    /**
     * Everything a guest has answered so far.
     *
     * @return array<string, mixed>
     */
    public function draft(): array
    {
        $draft = $this->request->session()->get(self::KEY, []);

        return is_array($draft) ? $draft : [];
    }

    /**
     * Drop the draft once it has been turned into real records.
     */
    public function forgetDraft(): void
    {
        $this->request->session()->forget(self::KEY);
    }
}
