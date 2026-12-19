import { Play } from 'lucide-react';
import { useState } from 'react';
import type { MediaKind } from '@/components/public/media-bottom-nav';
import MediaFrame from '@/components/public/media-frame';
import { t } from '@/lib/i18n';
import type { PublicProfileMedium } from '@/types/public-profile';

type Props = {
    media: PublicProfileMedium[];
    /** Chosen from the media tab's own bottom menu. */
    kind: MediaKind;
};

/** Heights cycled through to give the image grid its masonry rhythm. */
const HEIGHTS = [240, 320, 200, 280, 360, 220];

/**
 * Deal items into the given number of columns, shortest column first, so the
 * masonry stays roughly level.
 */
function intoColumns(
    items: PublicProfileMedium[],
    columns: number,
): { item: PublicProfileMedium; height: number }[][] {
    const result: { item: PublicProfileMedium; height: number }[][] =
        Array.from({ length: columns }, () => []);
    const totals = Array.from({ length: columns }, () => 0);

    items.forEach((item, index) => {
        const height = HEIGHTS[index % HEIGHTS.length];
        const shortest = totals.indexOf(Math.min(...totals));

        result[shortest].push({ item, height });
        totals[shortest] += height;
    });

    return result;
}

/**
 * A video behind a play button. Uploads play in place; an entry that only has
 * a still picture shows that.
 */
function VideoTile({ item }: { item: PublicProfileMedium }) {
    const [playing, setPlaying] = useState(false);
    const still =
        item.source === null ||
        /\.(svg|jpe?g|png|webp|gif|avif)$/i.test(item.source);

    if (playing && item.source !== null) {
        return (
            <video
                src={item.source}
                controls
                autoPlay
                playsInline
                className="aspect-video w-full bg-black object-contain"
            />
        );
    }

    const face = (
        <>
            {still ? (
                <MediaFrame
                    source={item.source}
                    alt={item.title}
                    className="aspect-video w-full"
                />
            ) : (
                // Safari only draws a first frame when asked for a moment.
                <video
                    src={`${item.source}#t=0.1`}
                    preload="metadata"
                    muted
                    playsInline
                    aria-hidden
                    tabIndex={-1}
                    className="pointer-events-none aspect-video w-full bg-muted object-cover"
                />
            )}
            <span
                aria-hidden
                className="absolute inset-0 flex items-center justify-center"
            >
                <span className="flex size-12 items-center justify-center rounded-full bg-black/50 text-white">
                    <Play className="size-5 fill-current" />
                </span>
            </span>
            {item.duration && (
                <span className="absolute end-2 bottom-2 rounded bg-black/70 px-2 py-0.5 text-xs text-white">
                    {item.duration}
                </span>
            )}
        </>
    );

    return still ? (
        <div className="relative">{face}</div>
    ) : (
        <button
            type="button"
            onClick={() => setPlaying(true)}
            aria-label={t('Play :name', { name: item.title })}
            className="relative block w-full focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
        >
            {face}
        </button>
    );
}

export default function MediaTab({ media, kind }: Props) {
    const shown = media.filter((item) => item.type === kind);
    const columns = intoColumns(shown, 2);

    return (
        <div>
            {shown.length === 0 && (
                <p className="rounded-xl bg-card p-10 text-center text-sm text-muted-foreground shadow-sm">
                    {t('Nothing here yet.')}
                </p>
            )}

            {kind === 'image' && shown.length > 0 && (
                <div className="flex gap-3">
                    {columns.map((column, index) => (
                        <div key={index} className="flex flex-1 flex-col gap-3">
                            {column.map(({ item, height }) => (
                                <figure
                                    key={item.id}
                                    className="overflow-hidden rounded-lg bg-card shadow-sm"
                                >
                                    <MediaFrame
                                        source={item.source}
                                        alt={item.title}
                                        className="w-full"
                                        // Varying heights give the masonry
                                        // its staggered rhythm.
                                        style={{ height }}
                                    />
                                    <figcaption className="truncate p-3 text-sm font-medium">
                                        {item.title}
                                    </figcaption>
                                </figure>
                            ))}
                        </div>
                    ))}
                </div>
            )}

            {kind === 'video' && shown.length > 0 && (
                <div className="grid grid-cols-2 gap-3">
                    {shown.map((item) => (
                        <figure
                            key={item.id}
                            className="overflow-hidden rounded-lg bg-card shadow-sm"
                        >
                            <VideoTile item={item} />
                            <figcaption className="truncate p-3 text-sm font-medium">
                                {item.title}
                            </figcaption>
                        </figure>
                    ))}
                </div>
            )}

            {kind === 'file' && shown.length > 0 && (
                <ul className="space-y-3">
                    {shown.map((item) => (
                        <li
                            key={item.id}
                            className="flex items-center gap-3 rounded-lg bg-card p-4 shadow-sm"
                        >
                            <span className="flex size-10 shrink-0 items-center justify-center rounded bg-muted text-[10px] font-bold text-muted-foreground">
                                {item.extension ?? t('FILE')}
                            </span>

                            <span className="min-w-0 flex-1">
                                <span className="block truncate text-sm font-medium">
                                    {item.title}
                                </span>
                                {item.fileSize && (
                                    <span className="block text-xs text-muted-foreground">
                                        {item.fileSize}
                                    </span>
                                )}
                            </span>

                            {item.source && (
                                <a
                                    href={item.source}
                                    download
                                    className="shrink-0 text-sm font-medium underline-offset-4 hover:underline"
                                >
                                    {t('Download')}
                                </a>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
