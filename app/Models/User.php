<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\AccountType;
use App\Enums\OnboardingStep;
use App\Enums\UserRole;
use App\Support\Locales;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $username
 * @property UserRole $role
 * @property Carbon|null $blocked_at
 * @property Carbon|null $email_verified_at
 * @property string|null $password
 * @property CarbonImmutable|null $password_changed_at
 * @property string|null $social_provider
 * @property string|null $social_id
 * @property string|null $avatar_url
 * @property AccountType|null $account_type
 * @property string|null $category
 * @property bool $notifications_enabled
 * @property bool $newsletter_enabled
 * @property int|null $company_id
 * @property int|null $current_profile_id
 * @property OnboardingStep $onboarding_step
 * @property Carbon|null $onboarding_completed_at
 * @property string $locale
 * @property string|null $interface_locale
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property CarbonImmutable|null $two_factor_email_enabled_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'email', 'username', 'password', 'account_type', 'category',
    'company_id', 'current_profile_id', 'onboarding_step',
    'onboarding_completed_at', 'locale', 'notifications_enabled',
    'newsletter_enabled', 'social_provider', 'social_id', 'avatar_url',
    'role', 'blocked_at',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The model's default attribute values.
     *
     * Role is set here as well as on the column so a freshly created instance
     * carries it before it is read back from the database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => UserRole::User->value,
    ];

    /**
     * Note when the password changes, wherever it is changed from.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->exists && $user->isDirty('password')) {
                $user->password_changed_at = now();
            }
        });

        // A new password means whoever knew the old one may have trusted a
        // browser of their own: start over.
        static::updated(function (User $user): void {
            if ($user->wasChanged('password')) {
                $user->trustedDevices()->delete();
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_changed_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_email_enabled_at' => 'datetime',
            'account_type' => AccountType::class,
            'role' => UserRole::class,
            'blocked_at' => 'datetime',
            'onboarding_step' => OnboardingStep::class,
            'onboarding_completed_at' => 'datetime',
            'notifications_enabled' => 'boolean',
            'newsletter_enabled' => 'boolean',
        ];
    }

    /**
     * The language their mail is written in: their own choice, or the site's.
     */
    public function preferredLocale(): string
    {
        return Locales::supports($this->interface_locale) ? $this->interface_locale : Locales::siteDefault();
    }

    /**
     * Browsers this account has signed in from, for "new sign-in" emails.
     *
     * @return HasMany<KnownDevice, $this>
     */
    public function knownDevices(): HasMany
    {
        return $this->hasMany(KnownDevice::class);
    }

    /**
     * Browsers that may skip the two-step code for a while.
     *
     * @return HasMany<TrustedDevice, $this>
     */
    public function trustedDevices(): HasMany
    {
        return $this->hasMany(TrustedDevice::class);
    }

    /**
     * Whether signing in also needs a code sent to their email address.
     */
    public function hasEmailTwoFactor(): bool
    {
        return $this->two_factor_email_enabled_at !== null;
    }

    /**
     * Whether the user runs the platform.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role->isPlatformAdmin();
    }

    /**
     * Whether the user manages a company and the people under it.
     */
    public function isCompanyAdmin(): bool
    {
        return $this->role->managesCompany();
    }

    /**
     * Whether a super admin has shut this account out.
     */
    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /**
     * Whether their company has blocked them. Only shuts out accounts the
     * company itself created (employees); someone who brought their own
     * account keeps it, minus the company's cards.
     */
    public function isBlockedByCompany(): bool
    {
        return $this->account_type === AccountType::Employee
            && $this->company_id !== null
            && CompanyMember::where('company_id', $this->company_id)
                ->where('user_id', $this->id)
                ->whereNotNull('blocked_at')
                ->exists();
    }

    /**
     * The company whose team this person runs: one they own, or one where
     * they are an admin.
     */
    public function managedCompany(): ?Company
    {
        $owned = $this->ownedCompanies()->first();

        if ($owned !== null) {
            return $owned;
        }

        $membership = CompanyMember::with('company')
            ->where('user_id', $this->id)
            ->where('role', 'admin')
            ->whereNull('blocked_at')
            ->first();

        return $membership?->company;
    }

    /**
     * Whether the user holds any of the given roles.
     */
    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * The public handle a card tap resolves to.
     */
    public function publicUrl(): ?string
    {
        return $this->username === null ? null : url("/@{$this->username}");
    }

    /**
     * Whether the user has walked the whole onboarding flow.
     */
    public function hasCompletedOnboarding(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    /**
     * Advance the user to the step that follows the one given.
     *
     * Only moves forward, so re-submitting an earlier step does not rewind
     * progress the user has already made.
     */
    public function advanceOnboardingFrom(OnboardingStep $step): void
    {
        $next = $step->next($this->account_type);

        if (! $next->reachedBy($this->onboarding_step, $this->account_type)) {
            $this->forceFill(['onboarding_step' => $next])->save();
        }
    }

    /**
     * Mark the whole onboarding flow as finished.
     */
    public function completeOnboarding(): void
    {
        $this->forceFill([
            'onboarding_step' => OnboardingStep::Completed,
            'onboarding_completed_at' => $this->onboarding_completed_at ?? now(),
        ])->save();
    }

    /**
     * The company the user belongs to, if any.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * The company the user owns, for company accounts.
     *
     * @return HasMany<Company, $this>
     */
    public function ownedCompanies(): HasMany
    {
        return $this->hasMany(Company::class, 'owner_id');
    }

    /**
     * The profile a newly tapped card opens by default.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function currentProfile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'current_profile_id');
    }

    /**
     * Every profile the user has created.
     *
     * @return HasMany<Profile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /**
     * Every card the user has activated.
     *
     * @return HasMany<Card, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    /**
     * Third-party services the user has linked.
     *
     * @return HasMany<Connector, $this>
     */
    public function connectors(): HasMany
    {
        return $this->hasMany(Connector::class);
    }

    /**
     * Pages the user runs.
     *
     * @return HasMany<Page, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    /**
     * Groups the user runs.
     *
     * @return HasMany<Group, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    /**
     * The companies the user belongs to.
     *
     * @return HasMany<CompanyMember, $this>
     */
    public function companyMemberships(): HasMany
    {
        return $this->hasMany(CompanyMember::class);
    }
}
