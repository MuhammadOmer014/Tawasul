<?php

namespace App\Http\Controllers;

use App\Models\ProfileStory;
use App\Support\PublicProfiles;
use App\Support\StoryViewers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Counting a story view, sent by the story viewer as each story is shown.
 * Anyone can view a story, so no account is needed to be counted. Answers
 * with the story's views so far, which the viewer shows.
 */
class StoryViewController extends Controller
{
    public function __invoke(Request $request, string $key, ProfileStory $story): JsonResponse
    {
        $profile = PublicProfiles::resolve($request);

        abort_unless($story->profile_id === $profile->id && ! $story->hasExpired(), 404);

        // The owner checking their own story is not a viewer.
        if ($request->user()?->getKey() !== $profile->user_id) {
            StoryViewers::record($request, $story);
        }

        return response()->json([
            'views' => (int) $story->views()->sum('views'),
        ]);
    }
}
