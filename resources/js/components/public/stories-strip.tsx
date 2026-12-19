import MediaFrame from '@/components/public/media-frame';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PublicProfileStory } from '@/types/public-profile';

type Props = {
    stories: PublicProfileStory[];
    /** Stories this visitor has watched: their ring goes quiet. */
    seen: Set<number>;
    onOpen: (index: number) => void;
};

/**
 * The horizontally scrolling row of stories above the feed. A story not yet
 * watched has a glowing gradient ring; once watched, a thin grey one.
 */
export default function StoriesStrip({ stories, seen, onOpen }: Props) {
    return (
        <section className="rounded-xl bg-card p-4 shadow-sm">
            <h2 className="mb-3 font-medium">{t('Stories')}</h2>

            <ul className="-mx-1 flex gap-3 overflow-x-auto px-1 pt-1 pb-2">
                {stories.map((story, index) => {
                    const watched = seen.has(story.id);

                    return (
                        <li key={story.id} className="shrink-0">
                            <button
                                type="button"
                                onClick={() => onOpen(index)}
                                className="flex w-16 flex-col items-center gap-1"
                                aria-label={
                                    watched
                                        ? t('Story by :author, seen', {
                                              author: story.author,
                                          })
                                        : t('Story by :author, new', {
                                              author: story.author,
                                          })
                                }
                            >
                                <span
                                    className={cn(
                                        'block rounded-full transition-[background,box-shadow,padding] duration-500',
                                        watched
                                            ? 'bg-muted-foreground/30 p-px'
                                            : 'bg-linear-to-tr from-amber-400 via-rose-500 to-fuchsia-600 p-0.5 shadow-[0_0_12px_-2px_rgb(244_63_94/0.6)]',
                                    )}
                                >
                                    <span
                                        className={cn(
                                            'block rounded-full bg-card',
                                            watched ? 'p-[3px]' : 'p-0.5',
                                        )}
                                    >
                                        <MediaFrame
                                            source={story.imageUrl}
                                            alt=""
                                            className={cn(
                                                'size-14 rounded-full transition-opacity duration-500',
                                                watched && 'opacity-80',
                                            )}
                                        />
                                    </span>
                                </span>
                                <span
                                    className={cn(
                                        'w-16 truncate text-center text-xs',
                                        watched && 'text-muted-foreground',
                                    )}
                                >
                                    {story.shortName}
                                </span>
                            </button>
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}
