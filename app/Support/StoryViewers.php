<?php

namespace App\Support;

use App\Models\ProfileStory;
use App\Models\ProfileStoryView;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Telling story viewers apart, so a story can show who watched it and how
 * often, and a visitor's strip can show which stories they have seen.
 *
 * A signed-in visitor is one viewer on every device. Anyone else is a guest,
 * known by a random id in a long-lived cookie, so returning to the page is
 * the same guest rather than a new one.
 */
class StoryViewers
{
    /** The cookie holding a guest's id. Encrypted like every other cookie. */
    public const COOKIE = 'story_viewer';

    /** A year, in minutes. */
    private const COOKIE_MINUTES = 525600;

    /**
     * This request's viewer, or null for a guest who has no id yet.
     */
    public static function key(Request $request): ?string
    {
        $visitor = $request->user('visitor');

        if ($visitor !== null) {
            return 'visitor:'.$visitor->getKey();
        }

        $guest = $request->cookie(self::COOKIE);

        return is_string($guest) && Str::isUuid($guest) ? 'guest:'.$guest : null;
    }

    /**
     * This request's viewer, giving a new guest an id (sent back as a cookie).
     */
    public static function keyOrCreate(Request $request): string
    {
        $key = self::key($request);

        if ($key !== null) {
            return $key;
        }

        $guest = (string) Str::uuid();
        // Made first, then queued: queue() drops argument names, which would
        // put these options in the wrong places.
        Cookie::queue(Cookie::make(
            self::COOKIE,
            $guest,
            self::COOKIE_MINUTES,
            httpOnly: true,
            sameSite: 'lax',
        ));

        return 'guest:'.$guest;
    }

    /**
     * Count one view of a story by this request's viewer.
     */
    public static function record(Request $request, ProfileStory $story): void
    {
        $key = self::keyOrCreate($request);
        $now = now();

        // One statement, so two quick views cannot both insert the first row.
        DB::table('profile_story_views')->upsert(
            [[
                'profile_story_id' => $story->id,
                'visitor_id' => $request->user('visitor')?->getKey(),
                'viewer_key' => $key,
                'views' => 1,
                'first_viewed_at' => $now,
                'last_viewed_at' => $now,
            ]],
            ['profile_story_id', 'viewer_key'],
            [
                'views' => DB::raw('views + 1'),
                'last_viewed_at' => $now,
            ],
        );
    }

    /**
     * The eager load audience() needs: each story's viewers, latest first.
     *
     * @return array<string, \Closure(Relation<*, *, *>): void>
     */
    public static function eagerLoad(): array
    {
        return ['views' => function (Relation $query): void {
            $query->with('visitor')->orderByDesc('last_viewed_at');
        }];
    }

    /**
     * Who watched a story and how often, for its owner's eyes only. The story
     * must have been loaded with eagerLoad().
     *
     * @return array{viewers: int, views: int, viewerList: array<int, array{id: int, name: string|null, avatarUrl: string|null, views: int, lastViewed: string}>}
     */
    public static function audience(ProfileStory $story): array
    {
        return [
            'viewers' => $story->views->count(),
            'views' => (int) $story->views->sum('views'),
            'viewerList' => $story->views->map(fn (ProfileStoryView $view): array => [
                'id' => $view->id,
                'name' => $view->visitor->name ?? null,
                'avatarUrl' => $view->visitor->avatar_url ?? null,
                'views' => $view->views,
                'lastViewed' => $view->last_viewed_at->diffForHumans(),
            ])->all(),
        ];
    }

    /**
     * Which of these stories this request's viewer has already watched.
     *
     * @param  array<int, int>  $storyIds
     * @return array<int, int>
     */
    public static function seen(Request $request, array $storyIds): array
    {
        $key = self::key($request);

        if ($key === null || $storyIds === []) {
            return [];
        }

        return ProfileStoryView::whereIn('profile_story_id', $storyIds)
            ->where('viewer_key', $key)
            ->pluck('profile_story_id')
            ->all();
    }
}
