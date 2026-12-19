<?php

namespace App\Onboarding;

use App\Enums\AccountType;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\CompanyMember;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turn the answers collected during onboarding into real records.
 *
 * Guests reach this at the account step, once their user exists; employees
 * invited by a company reach it as soon as they finish the profile step.
 */
class CreateProfileFromDraft
{
    /**
     * @param  array<string, mixed>  $draft
     */
    public function __invoke(User $user, array $draft): Profile
    {
        return DB::transaction(function () use ($user, $draft): Profile {
            $company = $user->account_type?->ownsCompany() === true
                ? $this->companyFor($user, $draft)
                : $user->company;

            $attributes = [
                'company_id' => $company?->id,
                // A teammate's card sits in the department the company put
                // them in.
                'department_id' => $company === null ? null : CompanyMember::where('company_id', $company->id)
                    ->where('user_id', $user->id)
                    ->value('department_id'),
                'name' => $draft['name'] ?? $user->name,
                'title' => $draft['title'] ?? null,
                'designation' => $draft['designation'] ?? null,
                'company_name' => $draft['company_name'] ?? $company?->name,
                'category' => $user->category,
                'about' => $draft['about'] ?? null,
                'email' => $draft['email'] ?? null,
                'phone_country' => $draft['phone_country'] ?? null,
                'phone_number' => $draft['phone_number'] ?? null,
                'avatar_path' => $draft['avatar_path'] ?? null,
                'avatar_style' => $draft['avatar_style'] ?? null,
                'avatar_seed' => $draft['avatar_seed'] ?? null,
                'avatar_background' => $draft['avatar_background'] ?? null,
                'locale' => $user->locale,
                'google_review_url' => $draft['google_review_url'] ?? null,
            ];

            // Employees run this once per step from the profile step onwards,
            // so the draft is synced into their profile rather than making a
            // second one each time. Queried rather than read off the relation,
            // which may have been cached as null earlier in the request.
            $profile = $user->currentProfile()->first();

            if ($profile !== null) {
                $profile->update($attributes);
            } else {
                $profile = Profile::create([
                    ...$attributes,
                    'user_id' => $user->id,
                    'code' => Profile::generateCode(),
                    'type' => $this->profileType($user->account_type),
                ]);
            }

            $user->forceFill([
                'company_id' => $company !== null ? $company->id : $user->company_id,
                'current_profile_id' => $profile->id,
            ])->save();

            return $profile;
        });
    }

    /**
     * Create or update the company record backing a company account.
     *
     * @param  array<string, mixed>  $draft
     */
    private function companyFor(User $user, array $draft): Company
    {
        $name = $draft['company_name'] ?? $user->name;
        $attributes = [
            'name' => $name,
            'industry' => $user->category,
            'website' => $draft['website'] ?? null,
        ];

        $company = $user->ownedCompanies()->first();

        if ($company !== null) {
            $company->update($attributes);

            return $company;
        }

        $company = Company::create([
            ...$attributes,
            'owner_id' => $user->id,
            'slug' => $this->uniqueSlug($name),
        ]);

        // Whoever creates a business runs its team: they manage the people,
        // their cards and their departments from the dashboard.
        $company->members()->create([
            'user_id' => $user->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);

        if (in_array($user->role, [UserRole::User, UserRole::Member], true)) {
            $user->forceFill(['role' => UserRole::CompanyAdmin])->save();
        }

        return $company;
    }

    /**
     * Build a slug that no other company is already using.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'company';
        $slug = $base;
        $suffix = 1;

        while (Company::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }

    /**
     * Map an account type onto the kind of profile it produces.
     */
    private function profileType(?AccountType $accountType): string
    {
        return match ($accountType) {
            AccountType::Souvenir => 'souvenir',
            AccountType::GoogleReview => 'google_review',
            default => 'business',
        };
    }
}
