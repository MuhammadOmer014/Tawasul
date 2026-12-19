<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\PageMember;
use App\Models\PagePost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response as InertiaResponse;

/**
 * A page as the world sees it.
 *
 * Following needs an account on the owner guard, since a page belongs to the
 * same world as the dashboard rather than to a card's visitors.
 */
class PublicPageController extends Controller
{
    /**
     * Show a published page.
     */
    public function show(Request $request, string $slug): InertiaResponse
    {
        $page = Page::published()->where('slug', $slug)->firstOrFail();

        $page->loadCount('members')->load('owner:id,name,username');

        $user = $request->user('web');

        return inertia('public/page', [
            'page' => [
                'name' => $page->name,
                'slug' => $page->slug,
                'description' => $page->description,
                'category' => $page->category,
                'memberCount' => $page->members_count,
                'ownerName' => $page->owner?->name,
                'logoUrl' => $page->logoUrl(),
                'coverUrl' => $page->coverUrl(),
                'contacts' => $page->contactButtons(),
            ],
            'posts' => $page->posts()->limit(50)->get()->map(fn (PagePost $post): array => [
                'id' => $post->id,
                'body' => $post->body,
                'imageUrl' => $post->imageUrl(),
                'date' => $post->created_at?->diffForHumans(),
            ])->all(),
            // The owner sees a way into the editor instead of a follow button.
            'isOwner' => $user !== null && $user->id === $page->user_id,
            'editUrl' => $user !== null && $user->id === $page->user_id
                ? route('owner.pages.edit', $page)
                : null,
            'isFollowing' => $user !== null && $page->members()
                ->where('user_id', $user->id)
                ->exists(),
        ]);
    }

    /**
     * Follow or stop following.
     */
    public function follow(Request $request, string $slug): RedirectResponse
    {
        $page = Page::published()->where('slug', $slug)->firstOrFail();

        $user = $request->user('web');

        $membership = PageMember::where('page_id', $page->id)
            ->where('user_id', $user->id)
            ->first();

        if ($membership !== null) {
            $membership->delete();

            return back()->with('status', __('You have unfollowed :name.', ['name' => $page->name]));
        }

        PageMember::create([
            'page_id' => $page->id,
            'user_id' => $user->id,
            'role' => 'follower',
        ]);

        return back()->with('status', __('You are following :name.', ['name' => $page->name]));
    }
}
