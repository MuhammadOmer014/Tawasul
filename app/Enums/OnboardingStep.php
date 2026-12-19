<?php

namespace App\Enums;

enum OnboardingStep: string
{
    case AccountType = 'account_type';
    case Category = 'category';
    case Username = 'username';
    case ProfileSetup = 'profile_setup';
    case ProfileImage = 'profile_image';
    case Preview = 'preview';
    case Account = 'account';
    case CompanySetup = 'company_setup';
    case Preferences = 'preferences';
    case Completed = 'completed';

    /**
     * The human readable label shown in the stepper.
     */
    public function label(): string
    {
        return match ($this) {
            self::AccountType => __('Account type'),
            self::Category => __('Category'),
            self::Username => __('Username'),
            self::ProfileSetup => __('Your profile'),
            self::ProfileImage => __('Profile image'),
            self::Preview => __('Preview'),
            self::Account => __('Create account'),
            self::CompanySetup => __('Your team'),
            self::Preferences => __('Preferences'),
            self::Completed => __('Done'),
        };
    }

    /**
     * The named route that renders this step.
     */
    public function route(): string
    {
        return match ($this) {
            self::AccountType => 'onboarding.account-type',
            self::Category => 'onboarding.category',
            self::Username => 'onboarding.username',
            self::ProfileSetup => 'onboarding.profile',
            self::ProfileImage => 'onboarding.profile-image',
            self::Preview => 'onboarding.preview',
            self::Account => 'onboarding.account',
            self::CompanySetup => 'onboarding.team',
            self::Preferences => 'onboarding.preferences',
            self::Completed => 'onboarding.complete',
        };
    }

    /**
     * The ordered steps an account of the given type must walk through.
     *
     * The wizard runs signed out and creates the account at the `Account` step,
     * so everything before it is answered by a guest. Employees are the one
     * exception: their company already made their account, so they skip it.
     *
     * Souvenir and Google-review cards carry no professional identity, so they
     * skip the category question; only company accounts see the team step.
     *
     * @return array<int, self>
     */
    public static function sequenceFor(?AccountType $accountType): array
    {
        if ($accountType === null) {
            return [self::AccountType];
        }

        return array_values(array_filter([
            self::AccountType,
            $accountType->hasBusinessProfile() ? self::Category : null,
            self::Username,
            self::ProfileSetup,
            self::ProfileImage,
            self::Preview,
            $accountType === AccountType::Employee ? null : self::Account,
            $accountType->ownsCompany() ? self::CompanySetup : null,
            self::Preferences,
            self::Completed,
        ]));
    }

    /**
     * Whether this step runs before the account exists.
     */
    public function isGuestStep(): bool
    {
        return in_array($this, [
            self::AccountType,
            self::Category,
            self::Username,
            self::ProfileSetup,
            self::ProfileImage,
            self::Preview,
            self::Account,
        ], true);
    }

    /**
     * The step that follows this one for the given account type.
     */
    public function next(?AccountType $accountType): self
    {
        $sequence = self::sequenceFor($accountType);
        $position = array_search($this, $sequence, true);

        if ($position === false) {
            return self::AccountType;
        }

        return $sequence[$position + 1] ?? self::Completed;
    }

    /**
     * Whether this step comes at or before the given step in the sequence.
     */
    public function reachedBy(self $current, ?AccountType $accountType): bool
    {
        $sequence = self::sequenceFor($accountType);

        $target = array_search($this, $sequence, true);
        $reached = array_search($current, $sequence, true);

        if ($target === false || $reached === false) {
            return false;
        }

        return $target <= $reached;
    }
}
