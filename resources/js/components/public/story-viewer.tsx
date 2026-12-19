import { Eye, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { StoryViewers } from '@/components/owner/story-viewers';
import MediaFrame from '@/components/public/media-frame';
import { t } from '@/lib/i18n';
import type { PublicProfileStory } from '@/types/public-profile';

type Props = {
    stories: PublicProfileStory[];
    startAt: number;
    onClose: () => void;
    /** Called each time a story comes on screen, to count the view. */
    onView?: (story: PublicProfileStory) => void;
    /** Live view counts by story id, overriding the counts it was loaded with. */
    views?: Record<number, number>;
};

/** How long a story shows before advancing, in milliseconds. */
const DURATION = 6000;

/**
 * The full-screen story player: progress bars along the top, tap the left or
 * right third to step through, the middle to pause.
 */
export default function StoryViewer({
    stories,
    startAt,
    onClose,
    onView,
    views,
}: Props) {
    const [index, setIndex] = useState(startAt);
    const [progress, setProgress] = useState(0);
    const [paused, setPaused] = useState(false);
    // The owner's viewer list holds the story still while it is open.
    const [listOpen, setListOpen] = useState(false);
    const holding = paused || listOpen;

    // One ticker per story; advancing resets it by changing the dependency.
    useEffect(() => {
        if (holding) {
            return;
        }

        const started = Date.now();
        const timer = setInterval(() => {
            const ratio = Math.min((Date.now() - started) / DURATION, 1);

            setProgress(ratio * 100);

            if (ratio >= 1) {
                setIndex((current) => {
                    if (current >= stories.length - 1) {
                        onClose();

                        return current;
                    }

                    return current + 1;
                });
                setProgress(0);
            }
        }, 60);

        return () => clearInterval(timer);
    }, [index, holding, stories.length, onClose]);

    // Escape should close, as with any overlay; with the viewer list open it
    // closes just the list. Listening in the capture phase hears the key
    // before the list does, while it still counts as open.
    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && !listOpen) {
                onClose();
            }
        };

        window.addEventListener('keydown', onKey, true);

        return () => window.removeEventListener('keydown', onKey, true);
    }, [onClose, listOpen]);

    const story = stories[index];
    const viewCount = views?.[story.id] ?? story.views;

    // Each story counts once per time it comes on screen: stepping back to it
    // is another view. The ref skips React's development double-run.
    const reported = useRef<number | null>(null);
    const onViewRef = useRef(onView);

    useEffect(() => {
        onViewRef.current = onView;
    }, [onView]);

    useEffect(() => {
        if (reported.current === story.id) {
            return;
        }

        reported.current = story.id;
        onViewRef.current?.(story);
    }, [story]);

    const step = (by: number) => {
        setProgress(0);
        setIndex((current) => {
            const next = current + by;

            if (next < 0) {
                return current;
            }

            if (next > stories.length - 1) {
                onClose();

                return current;
            }

            return next;
        });
    };

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={t('Story by :author', { author: story.author })}
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/90"
        >
            <div className="relative h-full w-full max-w-md overflow-hidden bg-black">
                <div className="absolute start-0 end-0 top-0 z-10 flex gap-1 p-2">
                    {stories.map((item, position) => (
                        <span
                            key={item.id}
                            className="h-1 flex-1 overflow-hidden rounded-full bg-white/30"
                        >
                            <span
                                className="block h-full bg-white"
                                style={{
                                    width:
                                        position < index
                                            ? '100%'
                                            : position === index
                                              ? `${progress}%`
                                              : '0%',
                                }}
                            />
                        </span>
                    ))}
                </div>

                <div className="absolute start-0 end-0 top-0 z-10 flex items-center justify-between bg-linear-to-b from-black/60 to-transparent p-4 pt-6 pb-8">
                    <span className="min-w-0">
                        <span className="block truncate font-medium text-white">
                            {story.author}
                        </span>
                        {story.audience ? (
                            <StoryViewers
                                key={story.id}
                                views={story.audience.views}
                                viewers={story.audience.viewers}
                                list={story.audience.viewerList}
                                onOpenChange={setListOpen}
                                className="relative z-10 mt-0.5 text-white/90 hover:text-white"
                            />
                        ) : (
                            <span className="flex items-center gap-1 text-xs text-white/80 tabular-nums">
                                <Eye className="size-3.5" aria-hidden />
                                {viewCount === 1
                                    ? t(':count view', { count: viewCount })
                                    : t(':count views', { count: viewCount })}
                            </span>
                        )}
                    </span>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label={t('Close stories')}
                        className="rounded-full p-1 text-white hover:bg-white/20"
                    >
                        <X className="size-5" />
                    </button>
                </div>

                <MediaFrame
                    source={story.imageUrl}
                    alt={story.caption ?? story.author}
                    className="size-full"
                    fit="contain"
                />

                {story.caption && (
                    <p className="absolute start-0 end-0 bottom-0 bg-linear-to-t from-black/70 to-transparent p-6 text-center text-white">
                        {story.caption}
                    </p>
                )}

                <div className="absolute inset-0 flex">
                    <button
                        type="button"
                        aria-label={t('Previous story')}
                        className="w-1/3"
                        onClick={() => step(-1)}
                    />
                    <button
                        type="button"
                        aria-label={paused ? t('Resume') : t('Pause')}
                        className="w-1/3"
                        onClick={() => setPaused((current) => !current)}
                    />
                    <button
                        type="button"
                        aria-label={t('Next story')}
                        className="w-1/3"
                        onClick={() => step(1)}
                    />
                </div>
            </div>
        </div>
    );
}
