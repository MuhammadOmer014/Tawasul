<?php

namespace App\Enums;

enum AccountType: string
{
    case Solo = 'solo';
    case Company = 'company';
    case Employee = 'employee';
    case Souvenir = 'souvenir';
    case GoogleReview = 'google_review';

    /**
     * The human readable label for the account type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Solo => __('Solo'),
            self::Company => __('Business'),
            self::Employee => __('Employee'),
            self::Souvenir => __('Souvenir'),
            self::GoogleReview => __('Google Review'),
        };
    }

    /**
     * A short description shown while picking an account type.
     */
    public function description(): string
    {
        return match ($this) {
            self::Solo => __('Perfect for individual creators, freelancers, and independent professionals.'),
            self::Company => __('Ideal for companies, organisations, and teams of all sizes.'),
            self::Employee => __('Join an existing company with your own card.'),
            self::Souvenir => __('A keepsake card holding photos, videos and voice notes.'),
            self::GoogleReview => __('A card that sends customers straight to your Google review page.'),
        };
    }

    /**
     * The Lucide icon name rendered next to the account type.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Solo => 'user-round',
            self::Company => 'briefcase',
            self::Employee => 'users-round',
            self::Souvenir => 'heart',
            self::GoogleReview => 'star',
        };
    }

    /**
     * Account types a visitor may pick for themselves during onboarding.
     *
     * Souvenir and Google-review accounts are created from their own card
     * serials rather than chosen at sign-up, and employees are created by the
     * company that owns them.
     *
     * @return array<int, self>
     */
    public static function selectable(): array
    {
        return [self::Solo, self::Company];
    }

    /**
     * Whether the account type owns a company record.
     */
    public function ownsCompany(): bool
    {
        return $this === self::Company;
    }

    /**
     * Whether the account type sets up a full business-card profile.
     */
    public function hasBusinessProfile(): bool
    {
        return in_array($this, [self::Solo, self::Company, self::Employee], true);
    }
}
