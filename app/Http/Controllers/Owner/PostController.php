<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\ProfilePost;
use App\Models\ProfilePostComment;
use App\Models\ProfileStory;
use App\Support\StoryViewers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Response as InertiaResponse;

/**
 * What a card owner publishes: posts, stories, and the comments left on them.
 *
 * Posts and stories share their media handling but not their lifetime — a
 * story ages out after a day, a post stays until it is deleted.
 */
class PostController extends Controller
{
    /**
     * The feed and the story strip, as their owner sees them.
     */
    public function index(Request $request): InertiaResponse
    {
        $profile = $this->currentProfile($request);

        $posts = $profile->posts()
            ->with('allComments')
            ->withCount(['likes', 'saves'])
            ->get();

        // Expired stories are still listed here, greyed out, so an owner can
        // see what they posted rather than wondering where it went.
        $stories = ProfileStory::where('profile_id', $profile->id)
            ->with(StoryViewers::eagerLoad())
            ->orderByDesc('id')
            ->get();

        return inertia('owner/posts/index', [
            'profileName' => $profile->name,
            'posts' => $posts->map(fn (ProfilePost $post): array => [
                'id' => $post->id,
                'caption' => $post->caption,
                'imageUrl' => $post->imageUrl(),
                'likes' => $post->likes_count,
                'saves' => $post->saves_count,
                'date' => $post->created_at?->diffForHumans(),
                'comments' => $post->allComments
                    ->map(fn (ProfilePostComment $comment): array => [
                        'id' => $comment->id,
                        'author' => $comment->author_name,
                        'body' => $comment->body,
                        'isPublished' => $comment->is_published,
                        'date' => $comment->created_at?->diffForHumans(),
                    ])->all(),
            ])->all(),
            'stories' => $stories->map(fn (ProfileStory $story): array => [
                ...StoryViewers::audience($story),
                'id' => $story->id,
                'caption' => $story->caption,
                'imageUrl' => $story->imageUrl(),
                'hasExpired' => $story->hasExpired(),
                'expiresAt' => $story->expires_at?->diffForHumans(),
            ])->all(),
        ]);
    }

    /**
     * Publish a post.
     */
    public function storePost(Request $request): RedirectResponse
    {
        $profile = $this->currentProfile($request);

        $validated = $request->validate([
            'caption' => ['required', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        $profile->posts()->create([
            'caption' => $validated['caption'],
            'path' => $request->file('image')?->store('posts', 'public'),
        ]);

        return back()->with('status', __('Post published.'));
    }

    /**
     * Delete a post, and the picture behind it.
     */
    public function destroyPost(Request $request, ProfilePost $post): RedirectResponse
    {
        $this->authorisePost($request, $post);

        if ($post->path !== null) {
            Storage::disk('public')->delete($post->path);
        }

        $post->delete();

        return back()->with('status', __('Post deleted.'));
    }

    /**
     * Publish a story, which ages out on its own.
     */
    public function storeStory(Request $request): RedirectResponse
    {
        $profile = $this->currentProfile($request);

        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:200'],
            'image' => ['required', 'image', 'max:5120'],
        ]);

        ProfileStory::create([
            'profile_id' => $profile->id,
            'author_name' => $profile->name,
            'caption' => $validated['caption'] ?? null,
            'path' => $request->file('image')->store('stories', 'public'),
            'position' => (int) ProfileStory::where('profile_id', $profile->id)->max('position') + 1,
            'expires_at' => now()->addHours(ProfileStory::LIFETIME_HOURS),
        ]);

        return back()->with('status', __('Story posted. It will disappear in a day.'));
    }

    /**
     * Delete a story before it ages out.
     */
    public function destroyStory(Request $request, ProfileStory $story): RedirectResponse
    {
        abort_unless(
            $story->profile_id === $this->currentProfile($request)->id,
            403,
        );

        if ($story->path !== null) {
            Storage::disk('public')->delete($story->path);
        }

        $story->delete();

        return back()->with('status', __('Story deleted.'));
    }

    /**
     * Show or hide a comment left on one of your posts.
     */
    public function toggleComment(Request $request, ProfilePostComment $comment): RedirectResponse
    {
        $post = $comment->post()->firstOrFail();

        $this->authorisePost($request, $post);

        $comment->forceFill(['is_published' => ! $comment->is_published])->save();

        return back()->with('status', $comment->is_published
            ? __('Comment shown.')
            : __('Comment hidden.'));
    }

    /**
     * Delete a comment outright.
     */
    public function destroyComment(Request $request, ProfilePostComment $comment): RedirectResponse
    {
        $post = $comment->post()->firstOrFail();

        $this->authorisePost($request, $post);

        $comment->delete();

        return back()->with('status', __('Comment deleted.'));
    }

    /**
     * The profile the owner is currently publishing as.
     */
    private function currentProfile(Request $request): Profile
    {
        $user = $request->user('web');

        $profile = $user->currentProfile()->first() ?? $user->profiles()->first();

        abort_if($profile === null, 404);

        return $profile;
    }

    /**
     * Refuse a post that is not on the owner's own profile.
     */
    private function authorisePost(Request $request, ProfilePost $post): void
    {
        abort_unless(
            $post->profile_id === $this->currentProfile($request)->id,
            403,
        );
    }
}
