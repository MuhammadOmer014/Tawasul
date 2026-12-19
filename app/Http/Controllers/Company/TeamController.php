<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Company\Concerns\ResolvesCompany;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyMember;
use App\Models\Profile;
use App\Support\PhoneCountries;
use App\Support\TeamInvites;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response as InertiaResponse;

/**
 * The people on a company's team, and the cards they carry for it.
 *
 * The role held here is what someone may do inside the company; the role on
 * the user is what they may do on the platform. Adding somebody to a team
 * never raises their platform role beyond member.
 */
class TeamController extends Controller
{
    use ResolvesCompany;

    /**
     * The team, their cards and where they sit.
     */
    public function index(Request $request): InertiaResponse
    {
        $company = $this->company($request);
        $me = $request->user('web');

        $members = $company->members()
            ->with([
                'user:id,name,email,username,account_type,current_profile_id',
                'department:id,name',
                'userProfiles.card:id,serial,activated_at,locked_at',
            ])
            ->get()
            // The owner first, then admins, then everyone else by name.
            ->sortBy(fn (CompanyMember $member): string => ($member->user_id === $company->owner_id ? '0' : ($member->role === 'admin' ? '1' : '2'))
                .mb_strtolower($member->user->name ?? ''))
            ->values();

        return inertia('company/team/index', [
            'company' => $this->summary($company),
            'members' => $members->map(fn (CompanyMember $member): array => [
                'id' => $member->id,
                'name' => $member->user?->name,
                'email' => $member->user?->email,
                'role' => $member->role,
                'jobTitle' => $member->job_title,
                'departmentId' => $member->department_id,
                'department' => $member->department?->name,
                'status' => $member->status(),
                'isOwner' => $member->user_id === $company->owner_id,
                'isYou' => $member->user_id === $me->id,
                // Blocking only shuts out accounts the company made.
                'ownAccount' => $member->user?->account_type?->value !== 'employee',
                'invitedAt' => $member->invited_at?->diffForHumans(),
                'inviteExpired' => $member->joined_at === null
                    && ($member->invite_expires_at === null || $member->invite_expires_at->isPast()),
                'profiles' => $member->userProfiles
                    ->where('company_id', $company->id)
                    ->map(fn (Profile $profile): array => [
                        'id' => $profile->id,
                        'name' => $profile->name,
                        'title' => $profile->title,
                        'email' => $profile->email,
                        'phoneCountry' => $profile->phone_country,
                        'phoneNumber' => $profile->phone_number,
                        'location' => $profile->location,
                        'avatarUrl' => $profile->avatarUrl(),
                        'isActive' => $profile->is_active,
                        'url' => $profile->publicUrl(),
                        'card' => $profile->card === null ? null : [
                            'serial' => $profile->card->serial,
                            'status' => $profile->card->status()->value,
                        ],
                    ])->values()->all(),
            ])->all(),
            'departments' => $company->departments()->orderBy('position')->get(['id', 'name'])->all(),
            'roles' => CompanyMember::ROLES,
            'countries' => PhoneCountries::options(),
            // A setup link that was just made, so it can be copied and sent
            // by hand as well.
            'inviteLink' => $request->session()->get('inviteLink'),
            // What a bulk invite just did: links to pass on, lines it left out.
            'bulkInvite' => $request->session()->get('bulkInvite'),
        ]);
    }

    /**
     * Invite someone new, or add someone who already has an account.
     */
    public function store(Request $request): RedirectResponse
    {
        $company = $this->company($request);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            ...$this->placeRules($company),
        ]);

        $email = mb_strtolower($validated['email']);

        if ($company->members()->whereHas('user', fn ($user) => $user->where('email', $email))->exists()) {
            return back()->with('error', __('They are already on this team.'));
        }

        ['member' => $member, 'url' => $url] = TeamInvites::add($company, $request->user('web'), $email, $validated['name'] ?? null, [
            'role' => $validated['role'],
            'job_title' => $validated['job_title'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
        ]);

        if ($url === null) {
            return back()->with('status', __(':name has joined the team.', ['name' => $member->user->name]));
        }

        return back()
            ->with('status', __('A setup link was sent to :email.', ['email' => $email]))
            ->with('inviteLink', ['email' => $email, 'url' => $url]);
    }

    /** The most people one bulk invite may hold. */
    private const BULK_LIMIT = 50;

    /**
     * Invite a list of people at once, one per line: "Name, email" or just
     * the email. They all get the same role, department and title. Lines that
     * are not a usable address, or are already on the team, are skipped and
     * reported back rather than failing the whole list.
     */
    public function storeMany(Request $request): RedirectResponse
    {
        $company = $this->company($request);

        $validated = $request->validate([
            'entries' => ['required', 'string', 'max:20000'],
            ...$this->placeRules($company),
        ]);

        $people = [];
        $skipped = [];

        foreach (preg_split('/\R/', $validated['entries']) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            [$name, $email] = $this->parseEntry($line);

            if ($email === null) {
                $skipped[] = ['line' => $line, 'reason' => __('Not a valid email address')];

                continue;
            }

            if (isset($people[$email])) {
                continue;
            }

            $people[$email] = $name;
        }

        if (count($people) > self::BULK_LIMIT) {
            return back()->withErrors([
                'entries' => __('Invite at most :count people at a time.', ['count' => self::BULK_LIMIT]),
            ]);
        }

        if ($people === [] && $skipped === []) {
            return back()->withErrors(['entries' => __('Add at least one email address.')]);
        }

        $existing = $company->members()
            ->whereHas('user', fn ($user) => $user->whereIn('email', array_keys($people)))
            ->with('user:id,email')
            ->get()
            ->pluck('user.email')
            ->map(fn ($email): string => mb_strtolower((string) $email))
            ->all();

        $links = [];
        $added = 0;

        foreach ($people as $email => $name) {
            if (in_array($email, $existing, true)) {
                $skipped[] = ['line' => $email, 'reason' => __('Already on this team')];

                continue;
            }

            ['url' => $url] = TeamInvites::add($company, $request->user('web'), $email, $name, [
                'role' => $validated['role'],
                'job_title' => $validated['job_title'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
            ]);

            if ($url === null) {
                $added++;
            } else {
                $links[] = ['email' => $email, 'url' => $url];
            }
        }

        $summary = array_filter([
            count($links) > 0 ? trans_choice('{1} 1 setup link sent.|[2,*] :count setup links sent.', count($links)) : null,
            $added > 0 ? trans_choice('{1} 1 person with an account was added.|[2,*] :count people with accounts were added.', $added) : null,
            count($skipped) > 0 ? trans_choice('{1} 1 line was skipped.|[2,*] :count lines were skipped.', count($skipped)) : null,
        ]);

        return back()
            ->with(count($links) + $added > 0 ? 'status' : 'error', implode(' ', $summary))
            ->with('bulkInvite', ['links' => $links, 'skipped' => $skipped]);
    }

    /**
     * Change somebody's role, title or department.
     */
    public function update(Request $request, CompanyMember $member): RedirectResponse
    {
        $company = $this->company($request);
        $this->authoriseMember($company, $member);

        $validated = $request->validate($this->placeRules($company));

        if ($member->user_id === $company->owner_id && $validated['role'] !== 'admin') {
            return back()->with('error', __('The owner always stays an admin.'));
        }

        $member->update($validated);

        // Their company cards follow the department they were moved to.
        $member->profiles()->update(['department_id' => $member->department_id]);

        return back()->with('status', __('Team member updated.'));
    }

    /**
     * A fresh setup link for someone who has not finished setting up.
     */
    public function resendInvite(Request $request, CompanyMember $member): RedirectResponse
    {
        $company = $this->company($request);
        $this->authoriseMember($company, $member);

        if ($member->joined_at !== null) {
            return back()->with('error', __(':name has already set up their account.', ['name' => $member->user->name]));
        }

        $url = TeamInvites::send($member, $request->user('web')->name);

        return back()
            ->with('status', __('A new setup link was sent to :email.', ['email' => $member->user->email]))
            ->with('inviteLink', ['email' => $member->user->email, 'url' => $url]);
    }

    /**
     * Block someone: their company cards go offline, and an account the
     * company made can no longer sign in.
     */
    public function block(Request $request, CompanyMember $member): RedirectResponse
    {
        $company = $this->company($request);
        $this->authoriseMember($company, $member);

        if ($member->user_id === $company->owner_id || $member->user_id === $request->user('web')->id) {
            return back()->with('error', __('You cannot block the owner or yourself.'));
        }

        $member->forceFill(['blocked_at' => now(), 'invite_token' => null])->save();

        return back()->with('status', __(':name is blocked. Their cards are offline.', ['name' => $member->user->name]));
    }

    public function unblock(Request $request, CompanyMember $member): RedirectResponse
    {
        $company = $this->company($request);
        $this->authoriseMember($company, $member);

        $member->forceFill(['blocked_at' => null])->save();

        return back()->with('status', __(':name is unblocked.', ['name' => $member->user->name]));
    }

    /**
     * Take somebody off the team. Cards the company made for them go offline;
     * someone who brought their own account keeps it, without the company.
     */
    public function destroy(Request $request, CompanyMember $member): RedirectResponse
    {
        $company = $this->company($request);
        $this->authoriseMember($company, $member);

        if ($member->user_id === $company->owner_id || $member->user_id === $request->user('web')->id) {
            return back()->with('error', __('You cannot remove the owner or yourself.'));
        }

        $user = $member->user;
        $madeByCompany = $user?->account_type?->value === 'employee';

        $member->profiles()->update([
            'company_id' => null,
            'department_id' => null,
            ...($madeByCompany ? ['is_active' => false] : ['company_name' => null]),
        ]);

        if ($user?->company_id === $company->id) {
            $user->forceFill(['company_id' => null])->save();
        }

        $member->delete();

        return back()->with('status', __(':name was removed from the team.', ['name' => $user->name ?? '']));
    }

    /**
     * Change the details on a teammate's card.
     */
    public function updateProfile(Request $request, Profile $profile): RedirectResponse
    {
        $this->authoriseProfile($request, $profile);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone_country' => ['required_with:phone_number', 'nullable', Rule::in(PhoneCountries::isoCodes())],
            'phone_number' => ['nullable', 'string', 'max:40'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $profile->update($validated);

        return back()->with('status', __('Card details saved.'));
    }

    /**
     * Take a teammate's card offline, or put it back.
     */
    public function toggleProfile(Request $request, Profile $profile): RedirectResponse
    {
        $this->authoriseProfile($request, $profile);

        $profile->forceFill(['is_active' => ! $profile->is_active])->save();

        return back()->with('status', $profile->is_active
            ? __('The card is live again.')
            : __('The card is offline.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Company $company): array
    {
        return [
            'id' => $company->id,
            'name' => $company->name,
            'industry' => $company->industry,
            'logoUrl' => $company->logoUrl(),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function placeRules(Company $company): array
    {
        return [
            'role' => ['required', Rule::in(CompanyMember::ROLES)],
            'job_title' => ['nullable', 'string', 'max:120'],
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where('company_id', $company->id),
            ],
        ];
    }

    /**
     * A line of a bulk invite as [name, email]: "Name, email", "Name <email>",
     * "email" or "email, Name".
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function parseEntry(string $line): array
    {
        if (preg_match('/[^\s,;<>]+@[^\s,;<>]+/', $line, $match) !== 1) {
            return [null, null];
        }

        $email = mb_strtolower(trim($match[0], ". \t\"'"));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return [null, null];
        }

        $name = trim(str_replace($match[0], '', $line), " \t,;<>\"'");

        return [$name === '' ? null : mb_substr($name, 0, 120), $email];
    }

    private function authoriseMember(Company $company, CompanyMember $member): void
    {
        abort_unless($member->company_id === $company->id, 403);
    }

    private function authoriseProfile(Request $request, Profile $profile): void
    {
        $company = $this->company($request);

        abort_unless(
            $profile->company_id === $company->id
                && $company->members()->where('user_id', $profile->user_id)->exists(),
            403,
        );
    }
}
