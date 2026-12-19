import { CircleAlert, ImageIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ChangeEvent } from 'react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Picked = { url: string; width: number; height: number; name: string };

/**
 * Reads the size of a picture as soon as it is chosen, so a small one can be
 * flagged before it is posted. Nothing is resized: the file goes up as it is.
 */
export function useImageSize() {
    const [picked, setPicked] = useState<Picked | null>(null);

    // Free the preview's memory when it is replaced or the form goes away.
    useEffect(
        () => () => {
            if (picked) {
                URL.revokeObjectURL(picked.url);
            }
        },
        [picked],
    );

    const onChange = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];

        if (!file || !file.type.startsWith('image/')) {
            setPicked(null);

            return;
        }

        const url = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () =>
            setPicked({
                url,
                width: image.naturalWidth,
                height: image.naturalHeight,
                name: file.name,
            });
        image.onerror = () => {
            URL.revokeObjectURL(url);
            setPicked(null);
        };
        image.src = url;
    };

    return { picked, onChange, clear: () => setPicked(null) };
}

/**
 * A preview of the chosen picture with its size, and a warning when it is
 * smaller than `minWidth`, the width it needs to look sharp where it shows.
 */
export function ImageSizeHint({
    picked,
    minWidth,
}: {
    picked: Picked | null;
    minWidth: number;
}) {
    if (!picked) {
        return null;
    }

    const small = picked.width < minWidth;

    return (
        <div
            className="flex items-start gap-3 rounded-lg border p-2.5"
            aria-live="polite"
        >
            <img
                src={picked.url}
                alt=""
                className="size-14 shrink-0 rounded-md border object-cover"
            />
            <div className="min-w-0 text-[13px] leading-snug">
                <p
                    className={cn(
                        'flex items-center gap-1.5 font-medium',
                        small && 'text-danger',
                    )}
                >
                    {small ? (
                        <CircleAlert
                            className="size-3.5 shrink-0"
                            aria-hidden
                        />
                    ) : (
                        <ImageIcon className="size-3.5 shrink-0" aria-hidden />
                    )}
                    <span className="tabular-nums">
                        {picked.width} × {picked.height} px
                    </span>
                    {small && <span>· {t('will look blurry')}</span>}
                </p>
                {small ? (
                    <p className="mt-1 text-muted-foreground">
                        {t(
                            'This picture is small, so it gets stretched to fit and looks soft. Use one at least :width px wide, such as the original photo rather than a saved thumbnail or a screenshot.',
                            { width: minWidth },
                        )}
                    </p>
                ) : (
                    <p className="mt-0.5 truncate text-muted-foreground">
                        {picked.name}
                    </p>
                )}
            </div>
        </div>
    );
}
