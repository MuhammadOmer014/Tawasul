<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Enums\OnboardingStep;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\ProfileCategories;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'account_type' => AccountType::Solo,
            'username' => Str::lower(Str::random(12)),
            'category' => ProfileCategories::for(AccountType::Solo)[0],
            'onboarding_step' => OnboardingStep::Completed,
            'onboarding_completed_at' => now(),
            'locale' => 'en',
        ];
    }

    /**
     * Indicate that the user is part-way through onboarding.
     *
     * Attributes the user would not have supplied yet at the given step are
     * left null, so guards and defaults are exercised realistically.
     */
    public function onboarding(OnboardingStep $step = OnboardingStep::AccountType, ?AccountType $accountType = null): static
    {
        $resolvedType = $step === OnboardingStep::AccountType
            ? $accountType
            : ($accountType ?? AccountType::Solo);

        // A value only exists once the user is past the step that asks for it,
        // and account types that skip a step never have one.
        $past = fn (OnboardingStep $asked): bool => $step !== $asked
            && $asked->reachedBy($step, $resolvedType);

        return $this->state(fn (array $attributes) => [
            'account_type' => $resolvedType,
            'category' => $past(OnboardingStep::Category)
                ? ProfileCategories::for($resolvedType)[0]
                : null,
            'username' => $past(OnboardingStep::Username)
                ? Str::lower(Str::random(12))
                : null,
            'onboarding_step' => $step,
            'onboarding_completed_at' => null,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Indicate that the user runs the platform.
     */
    public function superAdmin(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::SuperAdmin]);
    }

    /**
     * Indicate that the user manages a company.
     */
    public function companyAdmin(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::CompanyAdmin]);
    }

    /**
     * Indicate that a super admin has shut the account out.
     */
    public function blocked(): static
    {
        return $this->state(fn (): array => ['blocked_at' => now()]);
    }
}
