<?php

namespace App\Support;

use App\Enums\AccountType;
use App\Enums\OnboardingStep;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\CompanyMember;
use App\Models\User;
use App\Notifications\AddedToTeam;
use App\Notifications\TeamInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bringing people onto a company's team.
 *
 * Someone new gets an account made for them and a setup link to finish it;
 * someone who already has an account is added straight away and told so.
 */
final class TeamInvites
{
    /**
     * Put someone on the team by email address. Returns the membership and,
     * for someone new, the setup link that was mailed to them.
     *
     * @param  array{role?: string, job_title?: string|null, department_id?: int|null}  $place
     * @return array{member: CompanyMember, url: string|null}
     */
    public static function add(Company $company, User $inviter, string $email, ?string $name = null, array $place = []): array
    {
        $existing = User::where('email', $email)->first();

        $member = DB::transaction(function () use ($company, $email, $name, $place, $existing): CompanyMember {
            $user = $existing ?? User::create([
                'name' => $name ?? Str::before($email, '@'),
                'email' => $email,
                'password' => Str::password(32),
                'account_type' => AccountType::Employee,
                'company_id' => $company->id,
                'locale' => $company->owner?->locale,
                // The company picked the account type, so they start one step
                // in and choose their own profession from there.
                'onboarding_step' => OnboardingStep::Category,
            ]);

            $member = $company->members()->create([
                'user_id' => $user->id,
                'role' => $place['role'] ?? 'member',
                'job_title' => $place['job_title'] ?? null,
                'department_id' => $place['department_id'] ?? null,
                // Someone with an account is in at once; anyone else joins
                // when they use their setup link.
                'joined_at' => $existing === null ? null : now(),
            ]);

            if ($existing !== null) {
                self::attach($existing, $company, $member);
            }

            return $member;
        });

        if ($existing !== null) {
            self::mail(fn () => $existing->notify(new AddedToTeam($company, $inviter->name)));

            return ['member' => $member, 'url' => null];
        }

        return ['member' => $member, 'url' => self::send($member, $inviter->name)];
    }

    /**
     * Send (or send again) the setup link, and return it so it can also be
     * shared by hand.
     */
    public static function send(CompanyMember $member, string $inviter): string
    {
        $url = route('team-invite.show', $member->issueInvite());

        $member->loadMissing(['user', 'company']);

        self::mail(fn () => $member->user?->notify(new TeamInvitation($member->company, $inviter, $url)));

        return $url;
    }

    /**
     * Link someone who already had an account to the company: their platform
     * role and their current card.
     */
    private static function attach(User $user, Company $company, CompanyMember $member): void
    {
        // Being on a team makes someone a member on the platform, but never
        // more than that, and never less than they already were.
        if ($user->role === UserRole::User) {
            $user->forceFill(['role' => UserRole::Member])->save();
        }

        if ($user->company_id === null) {
            $user->forceFill(['company_id' => $company->id])->save();
        }

        // Their current card starts showing the company, unless it already
        // belongs to another one.
        $profile = $user->currentProfile()->first();

        if ($profile !== null && $profile->company_id === null) {
            $profile->forceFill([
                'company_id' => $company->id,
                'company_name' => $company->name,
                'department_id' => $member->department_id,
            ])->save();
        }
    }

    /**
     * Mail is sent there and then; a failure is reported rather than losing
     * the change it was about.
     */
    private static function mail(callable $send): void
    {
        try {
            $send();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
