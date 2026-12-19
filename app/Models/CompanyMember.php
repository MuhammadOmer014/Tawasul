<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Someone's place inside a company.
 *
 * The role here is what they may do within the company; the role on the user
 * is what they may do on the platform. The two are deliberately separate.
 *
 * @property int $id
 * @property int $company_id
 * @property int $user_id
 * @property int|null $department_id
 * @property string $role
 * @property string|null $job_title
 * @property Carbon|null $invited_at
 * @property Carbon|null $joined_at
 * @property Carbon|null $blocked_at
 * @property string|null $invite_token sha256 of the setup link's token
 * @property Carbon|null $invite_expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'company_id', 'user_id', 'department_id', 'role', 'job_title',
    'invited_at', 'joined_at', 'blocked_at',
])]
#[Hidden(['invite_token'])]
class CompanyMember extends Model
{
    /**
     * What a member may do inside a company.
     *
     * @var array<int, string>
     */
    public const ROLES = ['member', 'manager', 'admin'];

    /** How long a setup link works, in days. */
    public const INVITE_DAYS = 7;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
            'joined_at' => 'datetime',
            'blocked_at' => 'datetime',
            'invite_expires_at' => 'datetime',
        ];
    }

    /**
     * The company.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * The person.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The department they sit in, if any.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Blocked, invited (still to set up their account) or active.
     */
    public function status(): string
    {
        return match (true) {
            $this->blocked_at !== null => 'blocked',
            $this->joined_at === null => 'invited',
            default => 'active',
        };
    }

    /**
     * Whether they may run the team: the owner and the team's admins.
     */
    public function managesTeam(): bool
    {
        return $this->blocked_at === null
            && ($this->role === 'admin' || $this->company?->owner_id === $this->user_id);
    }

    /**
     * Start a fresh setup link, replacing any earlier one, and return the
     * plain token for the URL. Only its hash is kept.
     */
    public function issueInvite(): string
    {
        $token = Str::random(48);

        $this->forceFill([
            'invite_token' => hash('sha256', $token),
            'invite_expires_at' => now()->addDays(self::INVITE_DAYS),
            'invited_at' => now(),
        ])->save();

        return $token;
    }

    /**
     * The membership a setup link belongs to, while it still works.
     */
    public static function forInvite(string $token): ?self
    {
        return self::where('invite_token', hash('sha256', $token))
            ->where('invite_expires_at', '>', now())
            ->whereNull('blocked_at')
            ->first();
    }

    /**
     * The profiles this person carries for the company. A query on one
     * membership; to eager-load, use userProfiles and filter by company.
     *
     * @return HasMany<Profile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->userProfiles()->where('profiles.company_id', $this->company_id);
    }

    /**
     * Every profile the person has, for whichever company or none.
     *
     * @return HasMany<Profile, $this>
     */
    public function userProfiles(): HasMany
    {
        return $this->hasMany(Profile::class, 'user_id', 'user_id');
    }
}
