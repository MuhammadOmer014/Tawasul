<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\User;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response as InertiaResponse;

/**
 * The people on the platform, seen from above.
 */
class UserController extends Controller
{
    /**
     * Everyone, filtered and searched.
     */
    public function index(Request $request): InertiaResponse
    {
        $role = UserRole::tryFrom($request->string('role')->toString());
        $state = $request->string('state')->toString();
        $search = trim($request->string('search')->toString());

        $query = User::query()
            ->withCount(['cards', 'profiles'])
            ->when($role !== null, fn ($query) => $query->where('role', $role))
            ->when($state === 'blocked', fn ($query) => $query->whereNotNull('blocked_at'))
            ->when($state === 'active', fn ($query) => $query->whereNull('blocked_at'))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
            ));

        $sort = TableSort::apply($query, $request, [
            'name' => 'users.name',
            'cards' => 'cards_count',
            'profiles' => 'profiles_count',
            'joined' => 'users.created_at',
        ]);

        $users = $query->paginate(15)->withQueryString();

        return inertia('admin/users/index', [
            'users' => $users->through(fn (User $user): array => $this->summarise($user)),
            'filters' => ['role' => $role?->value, 'state' => $state, 'search' => $search, ...$sort],
            'roles' => UserRole::assignable(),
            'counts' => [
                'all' => User::count(),
                'blocked' => User::whereNotNull('blocked_at')->count(),
            ],
        ]);
    }

    /**
     * One person, with what they hold.
     */
    public function show(User $user): InertiaResponse
    {
        $user->loadCount(['cards', 'profiles']);

        return inertia('admin/users/show', [
            'user' => [
                ...$this->summarise($user),
                'onboardingStep' => $user->onboarding_step->label(),
                'accountType' => $user->account_type?->label(),
                'cards' => $user->cards()->get()->map(fn (Card $card): array => [
                    'id' => $card->id,
                    'serial' => $card->serial,
                    'status' => $card->status()->value,
                    'statusLabel' => $card->status()->label(),
                ])->all(),
                'profiles' => $user->profiles()->get()->map(fn ($profile): array => [
                    'id' => $profile->id,
                    'name' => $profile->name,
                    'title' => $profile->title,
                    'isActive' => $profile->is_active,
                ])->all(),
            ],
            'roles' => UserRole::assignable(),
        ]);
    }

    /**
     * Move someone to another role.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            // Super admin is absent from the assignable list on purpose: it is
            // not something the application hands out.
            'role' => ['required', Rule::in(array_column(UserRole::assignable(), 'value'))],
        ]);

        if ($user->isSuperAdmin()) {
            return back()->with('error', __('A super admin cannot be demoted from here.'));
        }

        $user->forceFill(['role' => UserRole::from($validated['role'])])->save();

        return back()->with('status', __(':name is now a :role.', [
            'name' => $user->name,
            'role' => $user->role->label(),
        ]));
    }

    /**
     * Shut an account out.
     */
    public function block(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user('web')->id) {
            return back()->with('error', __('You cannot block yourself.'));
        }

        if ($user->isSuperAdmin()) {
            return back()->with('error', __('A super admin cannot be blocked.'));
        }

        $user->forceFill(['blocked_at' => now()])->save();

        return back()->with('status', __(':name has been blocked.', ['name' => $user->name]));
    }

    /**
     * Let an account back in.
     */
    public function unblock(User $user): RedirectResponse
    {
        $user->forceFill(['blocked_at' => null])->save();

        return back()->with('status', __(':name has been reactivated.', ['name' => $user->name]));
    }

    /**
     * The shape a person takes in the register.
     *
     * @return array<string, mixed>
     */
    private function summarise(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'role' => $user->role->value,
            'roleLabel' => $user->role->label(),
            'isBlocked' => $user->isBlocked(),
            'isSuperAdmin' => $user->isSuperAdmin(),
            'cardCount' => $user->cards_count ?? 0,
            'profileCount' => $user->profiles_count ?? 0,
            'joinedAt' => $user->created_at?->toDayDateTimeString(),
        ];
    }
}
