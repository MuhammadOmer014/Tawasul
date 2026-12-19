import {
    ArrowUp,
    ArrowUpLeft,
    ArrowUpRight,
    CornerUpLeft,
    CornerUpRight,
    ExternalLink,
    Flag,
    RotateCcw,
    RotateCw,
    Volume2,
    VolumeX,
    X,
} from 'lucide-react';
import { t } from '@/lib/i18n';
import { arrivalTime, formatDistance, formatDuration } from '@/lib/routing';
import type { Progress, RouteStep } from '@/lib/routing';

/** The arrow for a turn. */
function TurnIcon({
    step,
    className,
}: {
    step: RouteStep | null;
    className?: string;
}) {
    const props = { className, 'aria-hidden': true };

    if (step === null || step.kind === 'arrive') {
        return <Flag {...props} />;
    }

    if (step.kind.includes('roundabout') || step.kind.includes('rotary')) {
        return step.modifier?.includes('left') ? (
            <RotateCcw {...props} />
        ) : (
            <RotateCw {...props} />
        );
    }

    switch (step.modifier) {
        case 'left':
        case 'sharp left':
            return <CornerUpLeft {...props} />;
        case 'right':
        case 'sharp right':
            return <CornerUpRight {...props} />;
        case 'slight left':
            return <ArrowUpLeft {...props} />;
        case 'slight right':
            return <ArrowUpRight {...props} />;
        case 'uturn':
            return <RotateCcw {...props} />;
        default:
            return <ArrowUp {...props} />;
    }
}

/**
 * The next turn, big and plain, above the map while navigating.
 */
export function TurnBanner({
    progress,
    arrived,
    name,
}: {
    progress: Progress | null;
    arrived: boolean;
    name: string;
}) {
    if (arrived) {
        return (
            <div
                role="status"
                className="mb-3 flex items-center gap-3 rounded-2xl bg-emerald-600 p-4 text-white shadow-lg"
            >
                <Flag className="size-8 shrink-0" aria-hidden />
                <div>
                    <p className="text-lg font-bold">{t('You have arrived')}</p>
                    <p className="text-sm text-white/85">
                        {t(':name is right here.', { name })}
                    </p>
                </div>
            </div>
        );
    }

    if (progress === null) {
        return (
            <div className="mb-3 rounded-2xl bg-neutral-900 p-4 text-white shadow-lg">
                <p className="text-sm text-white/80">
                    {t('Waiting for your location…')}
                </p>
            </div>
        );
    }

    return (
        <div
            role="status"
            aria-live="polite"
            className="mb-3 flex items-center gap-4 rounded-2xl bg-neutral-900 p-4 text-white shadow-lg"
        >
            <span className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-white/10">
                <TurnIcon step={progress.next} className="size-8" />
            </span>
            <div className="min-w-0">
                <p className="text-2xl leading-tight font-bold">
                    {formatDistance(progress.toNext)}
                </p>
                <p className="line-clamp-2 text-sm text-white/85">
                    {progress.next?.instruction ??
                        t('Head to your destination')}
                </p>
            </div>
        </div>
    );
}

/**
 * Time and distance left, the arrival time, and the controls, below the map
 * while navigating.
 */
export function NavigationBar({
    progress,
    arrived,
    lost,
    rerouting,
    voice,
    onVoice,
    onEnd,
    handOffUrl,
}: {
    progress: Progress | null;
    arrived: boolean;
    lost: string | null;
    rerouting: boolean;
    voice: boolean;
    onVoice: (on: boolean) => void;
    onEnd: () => void;
    handOffUrl: string;
}) {
    return (
        <div className="mt-3 space-y-3">
            {(lost || rerouting) && (
                <p
                    role="status"
                    className="rounded-xl bg-amber-100 px-4 py-2.5 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100"
                >
                    {lost ?? t('Finding a new route…')}
                </p>
            )}

            <div className="flex items-center gap-3 rounded-2xl border bg-card p-4 shadow-sm">
                <div className="min-w-0 flex-1">
                    {progress && !arrived ? (
                        <>
                            <p className="text-2xl font-bold text-emerald-700 dark:text-emerald-400">
                                {formatDuration(progress.remainingTime)}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {formatDistance(progress.remaining)}
                                {' · '}
                                {t('Arrive :time', {
                                    time: arrivalTime(progress.remainingTime),
                                })}
                            </p>
                        </>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            {arrived
                                ? t('Navigation complete.')
                                : t('Getting ready…')}
                        </p>
                    )}
                </div>

                <button
                    type="button"
                    onClick={() => onVoice(!voice)}
                    aria-pressed={voice}
                    aria-label={voice ? t('Mute voice') : t('Turn voice on')}
                    className="flex size-11 shrink-0 items-center justify-center rounded-full border transition-colors hover:bg-accent"
                >
                    {voice ? (
                        <Volume2 className="size-5" />
                    ) : (
                        <VolumeX className="size-5" />
                    )}
                </button>

                <button
                    type="button"
                    onClick={onEnd}
                    className="flex h-11 shrink-0 items-center gap-1.5 rounded-full bg-red-600 px-4 text-sm font-semibold text-white transition-colors hover:bg-red-700"
                >
                    <X className="size-4" aria-hidden />
                    {arrived ? t('Done') : t('End')}
                </button>
            </div>

            <a
                href={handOffUrl}
                target="_blank"
                rel="noreferrer"
                className="flex items-center justify-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-foreground"
            >
                <ExternalLink className="size-4" aria-hidden />
                {t('Open in your maps app')}
            </a>
        </div>
    );
}
