<?php

namespace App\Http\Controllers;

use App\Models\ProfilePost;
use App\Models\ProfilePostLike;
use App\Models\ProfilePostSave;
use App\Support\PublicProfiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Likes and saves left by a visitor on someone's post.
 *
 * Both were kept on the device, which meant they vanished on another browser
 * and could never be counted. They now belong to a signed-in visitor.
 */
class PostReactionController extends Controller
{
    /**
     * Add or remove a like.
     */
    public function like(Request $request, string $key, ProfilePost $post): RedirectResponse
    {
        $this->authorisePost($request, $post);

        $visitor = $request->user('visitor');

        $like = ProfilePostLike::where('profile_post_id', $post->id)
            ->where('visitor_id', $visitor->id)
            ->first();

        if ($like !== null) {
            $like->delete();
        } else {
            ProfilePostLike::create([
                'profile_post_id' => $post->id,
                'visitor_id' => $visitor->id,
            ]);
        }

        // The column is the number shown on the card, so it is kept in step
        // with the rows rather than trusted on its own.
        $post->forceFill(['likes_count' => $post->likes()->count()])->save();

        return back();
    }

    /**
     * Add or remove a save.
     */
    public function save(Request $request, string $key, ProfilePost $post): RedirectResponse
    {
        $this->authorisePost($request, $post);

        $visitor = $request->user('visitor');

        $save = ProfilePostSave::where('profile_post_id', $post->id)
            ->where('visitor_id', $visitor->id)
            ->first();

        if ($save !== null) {
            $save->delete();
        } else {
            ProfilePostSave::create([
                'profile_post_id' => $post->id,
                'visitor_id' => $visitor->id,
            ]);
        }

        return back();
    }

    /**
     * Refuse a post that does not belong to the profile in the URL.
     */
    private function authorisePost(Request $request, ProfilePost $post): void
    {
        $profile = PublicProfiles::resolve($request);

        abort_unless($post->profile_id === $profile->id, 404);
    }
}
