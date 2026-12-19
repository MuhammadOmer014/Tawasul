import { ChevronDown, ChevronUp, Move } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Props = {
    src: string;
    onCancel: () => void;
    onSave: (blob: Blob) => void;
    /**
     * Width over height of the crop. Leave out for the round profile-picture
     * crop; pass e.g. 3 for a wide, rectangular cover crop.
     */
    aspect?: number;
    title?: string;
};

/** Height of the working area, in pixels. */
const STAGE_HEIGHT = 256;

/** Diameter of the circular crop, in pixels. */
const CROP = 160;
/**
 * The saved picture's size in pixels. The crop circle is 160 px on screen,
 * but avatars show larger than that and on high-density screens, so the
 * picture is drawn from the original photo at four times the size.
 */
const OUTPUT = 640;

/** Widest a rectangular crop is drawn on screen, and its saved width. */
const WIDE_CROP = 480;
const WIDE_OUTPUT = 1500;

const MIN_SCALE = 0.1;
const MAX_SCALE = 3;

/**
 * Drag-to-position, zoom-to-fit cropper for an uploaded profile photo.
 *
 * The on-screen geometry is computed in plain pixels rather than CSS
 * transforms so the canvas export can reuse exactly the same numbers.
 */
export default function ImageCropper({
    src,
    onCancel,
    onSave,
    aspect,
    title,
}: Props) {
    const round = aspect === undefined;
    const ratio = aspect ?? 1;

    const stageRef = useRef<HTMLDivElement>(null);
    const dragFrom = useRef<{ x: number; y: number } | null>(null);

    const [stageWidth, setStageWidth] = useState(0);
    const [natural, setNatural] = useState<{ w: number; h: number } | null>(
        null,
    );
    const [scale, setScale] = useState(1);
    const [offset, setOffset] = useState({ x: 0, y: 0 });

    // Width follows the card, which changes with the viewport.
    useEffect(() => {
        const stage = stageRef.current;

        if (stage === null) {
            return;
        }

        const observer = new ResizeObserver(([entry]) =>
            setStageWidth(entry.contentRect.width),
        );

        observer.observe(stage);

        return () => observer.disconnect();
    }, []);

    // Natural dimensions decide the "contain" baseline everything scales from.
    useEffect(() => {
        const image = new Image();

        image.onload = () =>
            setNatural({ w: image.naturalWidth, h: image.naturalHeight });
        image.src = src;

        return () => {
            image.onload = null;
        };
    }, [src]);

    // The crop frame on screen, and the saved picture's size.
    const cropWidth = round
        ? CROP
        : Math.min(WIDE_CROP, Math.max(stageWidth - 32, 0));
    const cropHeight = round ? CROP : cropWidth / ratio;
    const outputWidth = round ? OUTPUT : WIDE_OUTPUT;
    const outputHeight = round ? OUTPUT : Math.round(WIDE_OUTPUT / ratio);

    const geometry =
        natural === null || stageWidth === 0
            ? null
            : (() => {
                  // Round: the whole photo fits the stage. Wide: the photo
                  // starts out filling the frame, so 100% leaves no gaps.
                  const fit = round
                      ? Math.min(
                            stageWidth / natural.w,
                            STAGE_HEIGHT / natural.h,
                        )
                      : Math.max(cropWidth / natural.w, cropHeight / natural.h);
                  const width = natural.w * fit * scale;
                  const height = natural.h * fit * scale;

                  return {
                      width,
                      height,
                      left: stageWidth / 2 - width / 2 + offset.x,
                      top: STAGE_HEIGHT / 2 - height / 2 + offset.y,
                  };
              })();

    const startDrag = (event: React.PointerEvent) => {
        dragFrom.current = { x: event.clientX, y: event.clientY };
        event.currentTarget.setPointerCapture(event.pointerId);
    };

    const drag = (event: React.PointerEvent) => {
        const from = dragFrom.current;

        if (from === null) {
            return;
        }

        const dx = event.clientX - from.x;
        const dy = event.clientY - from.y;

        dragFrom.current = { x: event.clientX, y: event.clientY };
        setOffset((current) => ({ x: current.x + dx, y: current.y + dy }));
    };

    const endDrag = () => {
        dragFrom.current = null;
    };

    const zoomBy = (amount: number) =>
        setScale((current) =>
            Math.min(MAX_SCALE, Math.max(MIN_SCALE, current + amount)),
        );

    const save = () => {
        if (geometry === null) {
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.width = outputWidth;
        canvas.height = outputHeight;

        const context = canvas.getContext('2d');

        if (context === null) {
            return;
        }

        // Everything below is in on-screen crop units; this scales it up.
        context.scale(outputWidth / cropWidth, outputHeight / cropHeight);
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';

        const image = new Image();

        image.onload = () => {
            // Where the image sits relative to the crop circle's bounding box.
            const originX = geometry.left - (stageWidth / 2 - cropWidth / 2);
            const originY = geometry.top - (STAGE_HEIGHT / 2 - cropHeight / 2);

            if (round) {
                context.beginPath();
                context.arc(CROP / 2, CROP / 2, CROP / 2, 0, Math.PI * 2);
                context.closePath();
                context.clip();
            } else {
                // A photo with transparency would otherwise save with holes.
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, cropWidth, cropHeight);
            }

            context.drawImage(
                image,
                originX,
                originY,
                geometry.width,
                geometry.height,
            );

            // A wide photo is far smaller as JPEG; the round crop needs PNG
            // for its transparent corners.
            canvas.toBlob(
                (blob) => {
                    if (blob !== null) {
                        onSave(blob);
                    }
                },
                round ? 'image/png' : 'image/jpeg',
                0.9,
            );
        };

        image.src = src;
    };

    return (
        <div>
            <p className="mb-3 text-sm font-semibold">
                {title ?? t('Edit profile picture')}
            </p>

            <div
                ref={stageRef}
                onPointerDown={startDrag}
                onPointerMove={drag}
                onPointerUp={endDrag}
                onPointerCancel={endDrag}
                style={{ height: STAGE_HEIGHT }}
                className="relative touch-none overflow-hidden rounded-xl bg-muted select-none"
            >
                {geometry && (
                    <img
                        src={src}
                        alt=""
                        draggable={false}
                        style={{
                            position: 'absolute',
                            left: geometry.left,
                            top: geometry.top,
                            width: geometry.width,
                            height: geometry.height,
                            maxWidth: 'none',
                        }}
                    />
                )}

                <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <div
                        style={{
                            width: cropWidth,
                            height: cropHeight,
                            boxShadow: '0 0 0 9999px rgb(0 0 0 / 0.45)',
                        }}
                        className={cn(
                            'border-2 border-white/90',
                            round ? 'rounded-full' : 'rounded-md',
                        )}
                    />
                    <Move
                        className="absolute size-7 text-white/70"
                        aria-hidden
                    />
                </div>
            </div>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-2 text-sm">
                    <span className="text-muted-foreground">{t('Zoom')}</span>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        className="size-7 rounded-full"
                        onClick={() => zoomBy(-0.1)}
                        aria-label={t('Zoom out')}
                    >
                        <ChevronDown className="size-4" />
                    </Button>
                    <span className="w-12 text-center tabular-nums">
                        {Math.round(scale * 100)}%
                    </span>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        className="size-7 rounded-full"
                        onClick={() => zoomBy(0.1)}
                        aria-label={t('Zoom in')}
                    >
                        <ChevronUp className="size-4" />
                    </Button>
                </div>

                <span className="text-xs text-muted-foreground">
                    {t('Drag to position')}
                </span>
            </div>

            <div className="mt-4 flex justify-end gap-2">
                <Button
                    type="button"
                    variant="outline"
                    className="rounded-lg"
                    onClick={onCancel}
                >
                    {t('Cancel')}
                </Button>
                <Button
                    type="button"
                    className="rounded-lg"
                    onClick={save}
                    disabled={geometry === null}
                >
                    {t('Save')}
                </Button>
            </div>
        </div>
    );
}
