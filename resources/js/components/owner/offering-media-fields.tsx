import { Film, ImagePlus, Link2, Undo2, Upload, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type GalleryImage = { path: string; url: string };
export type OfferingVideo = { type: 'file' | 'embed'; url: string };

/** Pictures after the main one: a product can have this many in all. */
const MAX_PICTURES = 10;

/**
 * More pictures of one product: what is there (tap to drop one), and new ones
 * picked from the device, previewed before saving.
 */
export function GalleryField({
    current,
    hasMain,
    error,
}: {
    current: GalleryImage[];
    hasMain: boolean;
    error?: string;
}) {
    const [removed, setRemoved] = useState<string[]>([]);
    const [added, setAdded] = useState<{ file: File; preview: string }[]>([]);
    const input = useRef<HTMLInputElement>(null);

    // Free the previews when they go.
    useEffect(
        () => () => added.forEach((item) => URL.revokeObjectURL(item.preview)),
        [added],
    );

    const kept = current.length - removed.length;
    const room = Math.max(0, MAX_PICTURES - Number(hasMain) - kept);

    // The real file input carries what is picked, so the form sends it.
    const sync = (items: { file: File }[]) => {
        if (input.current === null) {
            return;
        }

        const transfer = new DataTransfer();
        items.forEach((item) => transfer.items.add(item.file));
        input.current.files = transfer.files;
    };

    const pick = (files: FileList | null) => {
        const picked = Array.from(files ?? [])
            .slice(0, Math.max(0, room - added.length))
            .map((file) => ({ file, preview: URL.createObjectURL(file) }));
        const next = [...added, ...picked];

        setAdded(next);
        sync(next);
    };

    const drop = (index: number) => {
        const next = added.filter((_, at) => at !== index);

        setAdded(next);
        sync(next);
    };

    return (
        <div className="grid gap-2">
            <div className="flex items-baseline justify-between">
                <Label>{t('More pictures')}</Label>
                <span className="text-xs text-muted-foreground">
                    {t(':count of :max', {
                        count: Number(hasMain) + kept + added.length,
                        max: MAX_PICTURES,
                    })}
                </span>
            </div>

            {removed.map((path) => (
                <input
                    key={path}
                    type="hidden"
                    name="remove_gallery[]"
                    value={path}
                />
            ))}

            {/* Hidden: files reach it through sync(), never by its own picker. */}
            <input
                ref={input}
                type="file"
                name="images[]"
                multiple
                accept="image/*"
                className="hidden"
                tabIndex={-1}
                aria-hidden
            />

            <div className="grid grid-cols-4 gap-2">
                {current.map((image) => {
                    const gone = removed.includes(image.path);

                    return (
                        <div
                            key={image.path}
                            className="relative aspect-square overflow-hidden rounded-lg border bg-muted"
                        >
                            <img
                                src={image.url}
                                alt=""
                                className={cn(
                                    'size-full object-cover transition-opacity',
                                    gone && 'opacity-30 grayscale',
                                )}
                            />
                            <button
                                type="button"
                                onClick={() =>
                                    setRemoved((list) =>
                                        gone
                                            ? list.filter(
                                                  (path) => path !== image.path,
                                              )
                                            : [...list, image.path],
                                    )
                                }
                                aria-label={
                                    gone
                                        ? t('Keep this picture')
                                        : t('Remove this picture')
                                }
                                className="absolute end-1 top-1 flex size-6 items-center justify-center rounded-full bg-background/90 shadow-sm"
                            >
                                {gone ? (
                                    <Undo2 className="size-3.5" />
                                ) : (
                                    <X className="size-3.5" />
                                )}
                            </button>
                        </div>
                    );
                })}

                {added.map((item, index) => (
                    <div
                        key={item.preview}
                        className="relative aspect-square overflow-hidden rounded-lg border-2 border-dashed border-primary/50 bg-muted"
                    >
                        <img
                            src={item.preview}
                            alt=""
                            className="size-full object-cover"
                        />
                        <button
                            type="button"
                            onClick={() => drop(index)}
                            aria-label={t('Remove this picture')}
                            className="absolute end-1 top-1 flex size-6 items-center justify-center rounded-full bg-background/90 shadow-sm"
                        >
                            <X className="size-3.5" />
                        </button>
                    </div>
                ))}

                {added.length < room && (
                    <label className="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed text-xs text-muted-foreground transition-colors hover:border-foreground/30 hover:bg-muted/50">
                        <ImagePlus className="size-5" aria-hidden />
                        {t('Add')}
                        <input
                            type="file"
                            multiple
                            accept="image/*"
                            className="sr-only"
                            onChange={(event) => {
                                pick(event.target.files);
                                event.target.value = '';
                            }}
                        />
                    </label>
                )}
            </div>

            <p className="text-xs text-muted-foreground">
                {t(
                    'Shown after the main picture. Visitors swipe through them.',
                )}
            </p>
            <InputError message={error} />
        </div>
    );
}

/**
 * The product video: upload a clip, or paste a YouTube or Vimeo link.
 */
export function VideoField({
    current,
    currentLink,
    error,
}: {
    current: OfferingVideo | null;
    currentLink: string | null;
    error?: string;
}) {
    const [source, setSource] = useState<'upload' | 'link'>(
        current?.type === 'embed' ? 'link' : 'upload',
    );
    const [removed, setRemoved] = useState(false);
    const [picked, setPicked] = useState<string | null>(null);

    return (
        <div className="grid gap-2">
            <Label>{t('Video')}</Label>

            {current && !removed && !picked && (
                <div className="overflow-hidden rounded-lg border">
                    {current.type === 'file' ? (
                        <video
                            src={current.url}
                            controls
                            preload="metadata"
                            className="aspect-video w-full bg-black"
                        />
                    ) : (
                        <iframe
                            src={current.url}
                            title={t('Video')}
                            allowFullScreen
                            className="aspect-video w-full border-0"
                        />
                    )}
                    <button
                        type="button"
                        onClick={() => setRemoved(true)}
                        className="flex w-full items-center justify-center gap-1.5 border-t py-2 text-sm font-medium text-destructive hover:bg-destructive/5"
                    >
                        <X className="size-4" aria-hidden />
                        {t('Remove video')}
                    </button>
                </div>
            )}

            {removed && (
                <>
                    <input type="hidden" name="remove_video" value="1" />
                    <p className="flex items-center justify-between rounded-lg bg-muted px-3 py-2 text-sm">
                        {t('The video will be removed when you save.')}
                        <button
                            type="button"
                            onClick={() => setRemoved(false)}
                            className="font-medium underline"
                        >
                            {t('Undo')}
                        </button>
                    </p>
                </>
            )}

            <div className="grid grid-cols-2 gap-1 rounded-lg bg-muted p-1">
                {(
                    [
                        ['upload', Upload, t('Upload a video')],
                        ['link', Link2, t('YouTube or Vimeo link')],
                    ] as const
                ).map(([key, Icon, label]) => (
                    <button
                        key={key}
                        type="button"
                        onClick={() => setSource(key)}
                        aria-pressed={source === key}
                        className={cn(
                            'flex items-center justify-center gap-1.5 rounded-md py-1.5 text-xs font-medium transition-colors',
                            source === key
                                ? 'bg-background shadow-sm'
                                : 'text-muted-foreground',
                        )}
                    >
                        <Icon className="size-3.5" aria-hidden />
                        {label}
                    </button>
                ))}
            </div>

            {source === 'upload' ? (
                <label className="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed p-3 text-sm transition-colors hover:bg-muted/50">
                    <Film
                        className="size-5 shrink-0 text-muted-foreground"
                        aria-hidden
                    />
                    <span className="min-w-0 flex-1 truncate">
                        {picked ??
                            t('Choose an MP4, WebM or MOV file (up to 50 MB)')}
                    </span>
                    <input
                        type="file"
                        name="video"
                        accept="video/mp4,video/webm,video/quicktime"
                        className="sr-only"
                        onChange={(event) => {
                            setPicked(event.target.files?.[0]?.name ?? null);
                            setRemoved(false);
                        }}
                    />
                </label>
            ) : (
                <Input
                    name="video_url"
                    type="url"
                    defaultValue={currentLink ?? ''}
                    placeholder="https://youtu.be/…"
                    aria-label={t('YouTube or Vimeo link')}
                />
            )}

            <InputError message={error} />
        </div>
    );
}
