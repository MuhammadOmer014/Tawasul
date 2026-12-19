import { ChevronLeft, ChevronRight, Play } from 'lucide-react';
import { useRef, useState } from 'react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { OfferingMedia } from '@/types/public-profile';

/**
 * A product's pictures and video, swiped through one at a time.
 *
 * Plain scroll-snap, so touch swiping is native; arrows and dots are there
 * for a mouse. A single picture shows as it always did.
 */
export default function MediaGallery({
    media,
    name,
}: {
    media: OfferingMedia[];
    name: string;
}) {
    const track = useRef<HTMLDivElement>(null);
    const [current, setCurrent] = useState(0);

    if (media.length === 0) {
        return null;
    }

    const go = (index: number) => {
        const el = track.current;

        if (el === null) {
            return;
        }

        // Right to left, scrollLeft runs negative.
        const sign = getComputedStyle(el).direction === 'rtl' ? -1 : 1;

        el.scrollTo({
            left: sign * index * el.clientWidth,
            behavior: 'smooth',
        });
        setCurrent(index);
    };

    // Which slide is in view; works the same left to right and right to left.
    const onScroll = () => {
        const el = track.current;

        if (el === null || el.clientWidth === 0) {
            return;
        }

        const index = Math.round(Math.abs(el.scrollLeft) / el.clientWidth);

        if (index !== current) {
            setCurrent(Math.min(index, media.length - 1));
        }
    };

    const many = media.length > 1;

    return (
        <div className="group relative bg-muted">
            <div
                ref={track}
                onScroll={onScroll}
                className="flex aspect-[16/9] snap-x snap-mandatory [scrollbar-width:none] overflow-x-auto overscroll-x-contain [&::-webkit-scrollbar]:hidden"
                aria-roledescription={many ? t('carousel') : undefined}
                aria-label={many ? t('Pictures of :name', { name }) : undefined}
            >
                {media.map((item, index) => (
                    <div
                        key={`${item.type}-${item.url}`}
                        className="h-full w-full shrink-0 snap-start"
                        aria-roledescription={many ? t('slide') : undefined}
                        aria-label={
                            many
                                ? t(':current of :total', {
                                      current: index + 1,
                                      total: media.length,
                                  })
                                : undefined
                        }
                    >
                        {item.type === 'image' && (
                            <img
                                src={item.url}
                                alt={index === 0 ? name : ''}
                                className="size-full object-cover"
                                loading="lazy"
                                draggable={false}
                            />
                        )}
                        {item.type === 'file' && (
                            <video
                                src={item.url}
                                controls
                                playsInline
                                preload="metadata"
                                className="size-full bg-black object-contain"
                            />
                        )}
                        {item.type === 'embed' && (
                            <iframe
                                src={item.url}
                                title={t('Video of :name', { name })}
                                loading="lazy"
                                allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                                allowFullScreen
                                className="size-full border-0"
                            />
                        )}
                    </div>
                ))}
            </div>

            {many && (
                <>
                    <button
                        type="button"
                        onClick={() => go(Math.max(0, current - 1))}
                        disabled={current === 0}
                        aria-label={t('Previous')}
                        className="absolute start-2 top-1/2 hidden size-8 -translate-y-1/2 items-center justify-center rounded-full bg-background/85 shadow-sm transition-opacity group-hover:flex disabled:opacity-0"
                    >
                        <ChevronLeft className="size-4 rtl:rotate-180" />
                    </button>
                    <button
                        type="button"
                        onClick={() =>
                            go(Math.min(media.length - 1, current + 1))
                        }
                        disabled={current === media.length - 1}
                        aria-label={t('Next')}
                        className="absolute end-2 top-1/2 hidden size-8 -translate-y-1/2 items-center justify-center rounded-full bg-background/85 shadow-sm transition-opacity group-hover:flex disabled:opacity-0"
                    >
                        <ChevronRight className="size-4 rtl:rotate-180" />
                    </button>

                    <div className="pointer-events-none absolute inset-x-0 bottom-2 flex justify-center">
                        <div className="pointer-events-auto flex items-center gap-1.5 rounded-full bg-black/40 px-2 py-1 backdrop-blur-sm">
                            {media.map((item, index) => (
                                <button
                                    key={`${item.type}-${item.url}`}
                                    type="button"
                                    onClick={() => go(index)}
                                    aria-label={t('Show :current of :total', {
                                        current: index + 1,
                                        total: media.length,
                                    })}
                                    aria-current={index === current}
                                    className={cn(
                                        'flex items-center justify-center rounded-full bg-white transition-all',
                                        item.type === 'image'
                                            ? 'size-1.5'
                                            : 'size-3',
                                        index === current
                                            ? 'opacity-100'
                                            : 'opacity-50',
                                        index === current &&
                                            item.type === 'image' &&
                                            'w-4',
                                    )}
                                >
                                    {item.type !== 'image' && (
                                        <Play className="size-2 fill-black text-black" />
                                    )}
                                </button>
                            ))}
                        </div>
                    </div>
                </>
            )}
        </div>
    );
}
