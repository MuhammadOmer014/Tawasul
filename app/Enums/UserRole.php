<?php

namespace App\Enums;

/**
 * What someone may do.
 *
 * Distinct from AccountType, which describes the kind of card a person
 * carries. A company admin and a solo user can both hold a business card;
 * only one of them can manage a team.
 */
enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case CompanyAdmin = 'company_admin';
    case Member = 'member';
    case User = 'user';

    /**
     * The human readable label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => __('Super admin'),
            self::CompanyAdmin => __('Company admin'),
            self::Member => __('Team member'),
            self::User => __('User'),
        };
    }

    /**
     * Whether this role runs the platform itself.
     */
    public function isPlatformAdmin(): bool
    {
        return $this === self::SuperAdmin;
    }

    /**
     * Whether this role manages a company and the people under it.
     */
    public function managesCompany(): bool
    {
        return $this === self::CompanyAdmin;
    }

    /**
     * Whether this role belongs to a company, at any level.
     */
    public function belongsToCompany(): bool
    {
        return $this === self::CompanyAdmin || $this === self::Member;
    }

    /**
     * The roles a super admin may hand out.
     *
     * Super admin is deliberately absent: it is not something that can be
     * granted from inside the application.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function assignable(): array
    {
        return array_map(fn (self $role): array => [
            'value' => $role->value,
            'label' => $role->label(),
        ], [self::CompanyAdmin, self::Member, self::User]);
    }
}
