<?php

namespace App\Support;

use App\Enums\AccountType;

/**
 * The professions and industries offered on the onboarding category step.
 */
final class ProfileCategories
{
    /**
     * Industries offered to a company account.
     *
     * @var array<int, string>
     */
    private const INDUSTRIES = [
        'Technology & Software', 'E-commerce & Retail',
        'Consulting & Professional Services', 'Healthcare & Medical',
        'Education & Training', 'Finance & Banking', 'Real Estate',
        'Hospitality & Tourism', 'Food & Beverage', 'Manufacturing',
        'Marketing & Advertising', 'Media & Entertainment',
        'Non-profit & Charity', 'Construction & Engineering',
        'Transportation & Logistics', 'Other',
    ];

    /**
     * Professions offered to an individual account.
     *
     * @var array<int, string>
     */
    private const PROFESSIONS = [
        'Freelance Writer', 'Graphic Designer', 'Web Developer',
        'Software Engineer', 'Photographer', 'Videographer', 'Content Creator',
        'Social Media Manager', 'Digital Marketer', 'Business Coach',
        'Life Coach', 'Consultant', 'Artist', 'Musician', 'Fitness Trainer',
        'Nutritionist', 'Financial Advisor', 'Real Estate Agent', 'Lawyer',
        'Accountant',
    ];

    /**
     * The options an account of the given type may pick from.
     *
     * @return array<int, string>
     */
    public static function for(?AccountType $accountType): array
    {
        return $accountType?->ownsCompany() === true
            ? self::INDUSTRIES
            : self::PROFESSIONS;
    }

    /**
     * The headline shown directly above the options.
     */
    public static function questionFor(?AccountType $accountType): string
    {
        return $accountType?->ownsCompany() === true
            ? __("What's your business category?")
            : __("What's your profession?");
    }
}
