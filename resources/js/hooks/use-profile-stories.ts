import { useCallback, useState } from 'react';
import type { ProfileKey } from '@/lib/public-profile-routes';
import { profileRoutes } from '@/lib/public-profile-routes';
import type {
    PublicProfilePost,
    PublicProfileStory,
} from '@/types/public-profile';

/**
 * Where the newest post this browser has seen on a profile is remembered.
 * Posts have no server-side "seen", unlike stories, so the browser keeps it.
 */
function postsKey(key: ProfileKey): string {
    return `tawasul:posts-seen:${key.via}:${key.value}`;
}

function readSeenPost(key: ProfileKey): number {
    try {
        return Number(window.localStorage.getItem(postsKey(key))) || 0;
    } catch {
        return 0; // Storage can be blocked; then every post counts as new.
    }
}

/**
 * The profile's stories and posts as this visitor has watched them: which
 * stories are seen, their live view counts, the story open on screen, and
 * whether anything new is waiting. The avatar's ring and the Posts tab read
 * the same state, so watching from either quiets both.
 */
export function useProfileStories(
    profileKey: ProfileKey,
    stories: PublicProfileStory[],
    posts: PublicProfilePost[],
) {
    const [seen, setSeen] = useState<Set<number>>(
        () => new Set(stories.filter((s) => s.seen).map((s) => s.id)),
    );
    const [views, setViews] = useState<Record<number, number>>(() =>
        Object.fromEntries(stories.map((s) => [s.id, s.views])),
    );
    const [storyAt, setStoryAt] = useState<number | null>(null);

    const newestPost = posts.reduce((max, post) => Math.max(max, post.id), 0);
    // Pages render only in the browser, so storage can be read up front.
    const [seenPost, setSeenPost] = useState(() => readSeenPost(profileKey));

    const recordView = useCallback(
        (story: PublicProfileStory) => {
            setSeen((current) => new Set(current).add(story.id));
            void countStoryView(
                profileRoutes(profileKey).storyView(story.id),
            ).then((count) => {
                if (count !== null) {
                    setViews((current) => ({ ...current, [story.id]: count }));
                }
            });
        },
        [profileKey],
    );

    const markPostsSeen = useCallback(() => {
        if (newestPost === 0) {
            return;
        }

        setSeenPost(newestPost);

        try {
            window.localStorage.setItem(
                postsKey(profileKey),
                String(newestPost),
            );
        } catch {
            // Best effort, as above.
        }
    }, [newestPost, profileKey]);

    const unseenStory = stories.findIndex((story) => !seen.has(story.id));

    return {
        seen,
        views,
        storyAt,
        openStory: setStoryAt,
        closeStory: useCallback(() => setStoryAt(null), []),
        recordView,
        markPostsSeen,
        /** The first story not yet watched, or -1. */
        unseenStory,
        /** Whether the avatar should glow: an unwatched story or a new post. */
        hasNew: unseenStory !== -1 || newestPost > seenPost,
    };
}

/**
 * Tells the server a story was watched, resolving to its views so far. Sent
 * in the background: a view that fails to count should never interrupt the
 * story, so a failure resolves to null.
 */
function countStoryView(url: string): Promise<number | null> {
    const token = decodeURIComponent(
        document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '',
    );

    return fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        keepalive: true,
        headers: {
            'X-XSRF-TOKEN': token,
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'application/json',
        },
    })
        .then((response) => (response.ok ? response.json() : null))
        .then((body: { views?: unknown } | null) =>
            typeof body?.views === 'number' ? body.views : null,
        )
        .catch(() => null); // Counting is best effort.
}
