<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Page;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Response as InertiaResponse;

/**
 * Pages and groups a user runs.
 *
 * A page is public and followed; a group is joined and private unless its
 * owner says otherwise. They are kept apart because almost nothing about them
 * behaves the same.
 */
class CommunityController extends Controller
{
    /**
     * The pages the user runs.
     */
    public function pages(Request $request): InertiaResponse
    {
        $pages = $request->user('web')->pages()
            ->withCount(['members', 'posts'])
            ->latest('id')
            ->get();

        return inertia('owner/community/pages', [
            'pages' => $pages->map(fn (Page $page): array => [
                'id' => $page->id,
                'name' => $page->name,
                'slug' => $page->slug,
                'description' => $page->description,
                'category' => $page->category,
                'isPublished' => $page->is_published,
                'memberCount' => $page->members_count,
                'postCount' => $page->posts_count,
                'logoUrl' => $page->logoUrl(),
                'publicUrl' => url("/p/{$page->slug}"),
            ])->all(),
        ]);
    }

    /**
     * Create a page.
     */
    public function storePage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:60'],
        ]);

        $page = $request->user('web')->pages()->create([
            ...$validated,
            'slug' => Page::generateSlug($validated['name']),
        ]);

        // Straight on to the editor, where the header, contact buttons and
        // first post go in.
        return to_route('owner.pages.edit', $page)->with('status', __('Page created. Add a header, contact buttons and your first post.'));
    }

    /**
     * Change a page.
     */
    public function updatePage(Request $request, Page $page): RedirectResponse
    {
        $this->authorisePage($request, $page);

        // A website typed as "example.com" is taken to mean https.
        $website = trim((string) $request->input('website'));

        if ($website !== '' && preg_match('#^[a-z][a-z0-9+.-]*://#i', $website) !== 1) {
            $request->merge(['website' => 'https://'.$website]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:60'],
            'is_published' => ['boolean'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\s.-]+$/'],
            'whatsapp' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\s.-]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $page->update([
            ...$validated,
            'is_published' => $request->boolean('is_published'),
        ]);

        return back()->with('status', __('Page saved.'));
    }

    /**
     * Delete a page.
     */
    public function destroyPage(Request $request, Page $page): RedirectResponse
    {
        $this->authorisePage($request, $page);

        $posts = $page->posts()->whereNotNull('image_path')->pluck('image_path');

        Storage::disk('public')->delete(array_filter([
            $page->logo_path, $page->cover_path, ...$posts,
        ]));

        $page->delete();

        return to_route('owner.pages.index')->with('status', __('Page deleted.'));
    }

    /**
     * The groups the user runs, with who is in them.
     */
    public function groups(Request $request): InertiaResponse
    {
        $groups = $request->user('web')->groups()
            ->with('members.user:id,name,email')
            ->latest('id')
            ->get();

        return inertia('owner/community/groups', [
            'groups' => $groups->map(fn (Group $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'slug' => $group->slug,
                'description' => $group->description,
                'privacy' => $group->privacy,
                'members' => $group->members->map(fn (GroupMember $member): array => [
                    'id' => $member->id,
                    'name' => $member->user?->name,
                    'email' => $member->user?->email,
                    'role' => $member->role,
                ])->all(),
            ])->all(),
            'roles' => GroupMember::ROLES,
        ]);
    }

    /**
     * Create a group.
     */
    public function storeGroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'privacy' => ['required', Rule::in(Group::PRIVACIES)],
        ]);

        $group = $request->user('web')->groups()->create([
            ...$validated,
            'slug' => Group::generateSlug($validated['name']),
        ]);

        // The owner is a member of their own group, so member counts and
        // permission checks do not need a special case for them.
        $group->members()->create([
            'user_id' => $request->user('web')->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        return back()->with('status', __('Group created.'));
    }

    /**
     * Add someone to a group by their email address.
     */
    public function addGroupMember(Request $request, Group $group): RedirectResponse
    {
        $this->authoriseGroup($request, $group);

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'role' => ['required', Rule::in(GroupMember::ROLES)],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user === null) {
            return back()->with('error', __('Nobody here uses that address.'));
        }

        if ($group->members()->where('user_id', $user->id)->exists()) {
            return back()->with('error', __('They are already in this group.'));
        }

        $group->members()->create([
            'user_id' => $user->id,
            'role' => $validated['role'],
            'joined_at' => now(),
        ]);

        return back()->with('status', __(':name has joined.', ['name' => $user->name]));
    }

    /**
     * Remove someone from a group.
     */
    public function removeGroupMember(Request $request, Group $group, GroupMember $member): RedirectResponse
    {
        $this->authoriseGroup($request, $group);
        abort_unless($member->group_id === $group->id, 404);

        if ($member->user_id === $group->user_id) {
            return back()->with('error', __('The owner cannot leave their own group.'));
        }

        $member->delete();

        return back()->with('status', __('Member removed.'));
    }

    /**
     * Delete a group.
     */
    public function destroyGroup(Request $request, Group $group): RedirectResponse
    {
        $this->authoriseGroup($request, $group);

        $group->delete();

        return back()->with('status', __('Group deleted.'));
    }

    private function authorisePage(Request $request, Page $page): void
    {
        abort_unless($page->user_id === $request->user('web')->id, 403);
    }

    private function authoriseGroup(Request $request, Group $group): void
    {
        abort_unless($group->user_id === $request->user('web')->id, 403);
    }
}
