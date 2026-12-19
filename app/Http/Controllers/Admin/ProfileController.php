<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response as InertiaResponse;

/**
 * Every profile on the platform, so one that breaks the rules can be taken
 * down without touching the account behind it.
 */
class ProfileController extends Controller
{
    /**
     * Every profile, filtered and searched.
     */
    public function index(Request $request): InertiaResponse
    {
        $state = $request->string('state')->toString();
        $search = trim($request->string('search')->toString());

        $query = Profile::query()
            ->with(['user:id,name,email,username', 'card:id,serial', 'company:id,name'])
            ->withCount(['reviews', 'inquiries', 'appointments'])
            ->when($state === 'live', fn ($query) => $query->where('is_active', true))
            ->when($state === 'hidden', fn ($query) => $query->where('is_active', false))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
            ));

        $sort = TableSort::apply($query, $request, [
            'name' => 'profiles.name',
            'reviews' => 'reviews_count',
            'inquiries' => 'inquiries_count',
            'created' => 'profiles.created_at',
        ]);

        $profiles = $query->paginate(15)->withQueryString();

        return inertia('admin/profiles/index', [
            'profiles' => $profiles->through(fn (Profile $profile): array => [
                'id' => $profile->id,
                'code' => $profile->code,
                'publicUrl' => $profile->publicUrl(),
                'name' => $profile->name,
                'title' => $profile->title,
                'type' => $profile->type,
                'avatarUrl' => $profile->avatarUrl(),
                'isActive' => $profile->is_active,
                'owner' => $profile->user === null ? null : [
                    'id' => $profile->user->id,
                    'name' => $profile->user->name,
                    'username' => $profile->user->username,
                ],
                'card' => $profile->card === null ? null : [
                    'id' => $profile->card->id,
                    'serial' => $profile->card->serial,
                ],
                'company' => $profile->company?->name,
                'reviewCount' => $profile->reviews_count,
                'inquiryCount' => $profile->inquiries_count,
                'appointmentCount' => $profile->appointments_count,
                'createdAt' => $profile->created_at?->toFormattedDateString(),
            ]),
            'filters' => ['state' => $state, 'search' => $search, ...$sort],
            'counts' => [
                'all' => Profile::count(),
                'live' => Profile::where('is_active', true)->count(),
                'hidden' => Profile::where('is_active', false)->count(),
            ],
        ]);
    }

    /**
     * Take a profile down, or put it back up.
     */
    public function toggle(Profile $profile): RedirectResponse
    {
        $profile->forceFill(['is_active' => ! $profile->is_active])->save();

        return back()->with('status', $profile->is_active
            ? __(':name is live again.', ['name' => $profile->name])
            : __(':name has been hidden.', ['name' => $profile->name]));
    }
}
