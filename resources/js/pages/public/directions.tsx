import { Head, Link } from '@inertiajs/react';
import {
    Bike,
    Car,
    ChevronDown,
    ChevronLeft,
    Crosshair,
    ExternalLink,
    Footprints,
    LocateFixed,
    Navigation,
    Share2,
    UserPlus,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import MediaFrame from '@/components/public/media-frame';
import {
    NavigationBar,
    TurnBanner,
} from '@/components/public/navigation-panel';
import PublicShell from '@/components/public/public-shell';
import RouteMap from '@/components/public/route-map';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useLiveNavigation } from '@/hooks/use-live-navigation';
import { t } from '@/lib/i18n';
import { profileRoutes } from '@/lib/public-profile-routes';
import type { ProfileKey } from '@/lib/public-profile-routes';
import {
    arrivalTime,
    findPlace,
    findRoutes,
    formatDistance,
    formatDuration,
} from '@/lib/routing';
import type { LatLng, Route, TravelMode } from '@/lib/routing';
import { cn } from '@/lib/utils';

type Props = {
    profile: {
        name: string;
        title: string | null;
        key: ProfileKey;
        avatarUrl: string | null;
        avatarBackground: string | null;
        vcardUrl: string;
    };
    destination: {
        latitude: number | null;
        longitude: number | null;
        address: string | null;
        pinned: boolean;
    };
    links: { google: string; apple: string };
    shareUrl: string;
};

const MODES: { key: TravelMode; label: string; icon: typeof Car }[] = [
    { key: 'car', label: 'Drive', icon: Car },
    { key: 'foot', label: 'Walk', icon: Footprints },
    { key: 'bike', label: 'Cycle', icon: Bike },
];

/** How each maps app names the way of travelling. */
const GOOGLE_MODE: Record<TravelMode, string> = {
    car: 'driving',
    foot: 'walking',
    bike: 'bicycling',
};
const APPLE_MODE: Record<TravelMode, string> = {
    car: 'd',
    foot: 'w',
    bike: 'd',
};

const prefersApple =
    typeof navigator !== 'undefined' &&
    /iPhone|iPad|iPod|Macintosh/.test(navigator.userAgent);

/** Where the visitor is starting from, and how we know. */
type Start =
    | { state: 'locating' }
    | { state: 'found'; point: LatLng; typed: boolean }
    | { state: 'unavailable'; reason: string };

/** The routes found for one start, destination and way of travelling. */
type Result = {
    key: string;
    routes: Route[];
    failed: boolean;
};

/**
 * The way to the owner: the visitor's position, the owner's pin and the
 * routes between them on a map, with travel times, distances and the turns.
 *
 * The visitor's position stays in their browser: it goes straight to the
 * routing service and never to this site's server.
 */
export default function Directions({
    profile,
    destination,
    links,
    shareUrl,
}: Props) {
    const routes = profileRoutes(profile.key);

    const [target, setTarget] = useState<LatLng | null>(
        destination.latitude !== null && destination.longitude !== null
            ? [destination.latitude, destination.longitude]
            : null,
    );
    const [targetMissing, setTargetMissing] = useState(false);
    const [start, setStart] = useState<Start>({ state: 'locating' });
    const [mode, setMode] = useState<TravelMode>('car');
    const [result, setResult] = useState<Result | null>(null);
    const [selected, setSelected] = useState(0);
    const [showSteps, setShowSteps] = useState(false);
    const [typedStart, setTypedStart] = useState('');
    const [searching, setSearching] = useState(false);
    const [navigating, setNavigating] = useState(false);

    // Without an exact pin, find the written address once.
    useEffect(() => {
        if (target !== null || destination.address === null) {
            return;
        }

        const controller = new AbortController();

        findPlace(destination.address, controller.signal)
            .then((point) =>
                point ? setTarget(point) : setTargetMissing(true),
            )
            .catch(() => {
                if (!controller.signal.aborted) {
                    setTargetMissing(true);
                }
            });

        return () => controller.abort();
    }, [target, destination.address]);

    const locate = () => {
        if (!('geolocation' in navigator) || !window.isSecureContext) {
            setStart({
                state: 'unavailable',
                reason: t(
                    'This browser cannot share your location. Type where you are starting from instead.',
                ),
            });

            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) =>
                setStart({
                    state: 'found',
                    point: [
                        position.coords.latitude,
                        position.coords.longitude,
                    ],
                    typed: false,
                }),
            () =>
                setStart({
                    state: 'unavailable',
                    reason: t(
                        'Location access was not allowed. Type where you are starting from, or allow location and try again.',
                    ),
                }),
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 },
        );
    };

    const relocate = () => {
        setStart({ state: 'locating' });
        locate();
    };

    // Ask for the visitor's position once, as the page opens. Deferred a
    // tick so any answer lands outside the effect itself.
    useEffect(() => {
        const timer = setTimeout(locate, 0);

        return () => clearTimeout(timer);
    }, []);

    const from = start.state === 'found' ? start.point : null;
    const requestKey =
        from && target ? `${from.join(',')}|${target.join(',')}|${mode}` : null;

    // Work the routes out whenever the start, destination or mode changes.
    useEffect(() => {
        if (requestKey === null || from === null || target === null) {
            return;
        }

        const controller = new AbortController();

        findRoutes(from, target, mode, controller.signal)
            .then((found) => {
                setResult({ key: requestKey, routes: found, failed: false });
                setSelected(0);
            })
            .catch(() => {
                if (!controller.signal.aborted) {
                    setResult({ key: requestKey, routes: [], failed: true });
                }
            });

        return () => controller.abort();
        // The key already captures from, target and mode.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [requestKey]);

    const current =
        result !== null && result.key === requestKey ? result : null;
    const loadingRoutes = requestKey !== null && current === null;
    // While navigating, keep showing the last route until a new one arrives.
    const found = current?.routes ?? (navigating ? (result?.routes ?? []) : []);
    const route = found[selected] ?? null;
    const rerouting = navigating && loadingRoutes;

    const nav = useLiveNavigation({
        active: navigating,
        route,
        onReroute: (point) => setStart({ state: 'found', point, typed: false }),
    });

    const startNavigating = () => {
        if (route === null) {
            toast.error(t('Wait a moment for a route first.'));

            return;
        }

        setShowSteps(false);
        setNavigating(true);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const startFromTyped = async () => {
        if (typedStart.trim() === '') {
            return;
        }

        setSearching(true);
        const point = await findPlace(typedStart).catch(() => null);
        setSearching(false);

        if (point === null) {
            toast.error(t('That place could not be found.'));

            return;
        }

        setStart({ state: 'found', point, typed: true });
    };

    const navigateUrl = prefersApple
        ? `${links.apple}&dirflg=${APPLE_MODE[mode]}`
        : `${links.google}&travelmode=${GOOGLE_MODE[mode]}`;

    const saveLocation = async () => {
        if (navigator.share) {
            try {
                await navigator.share({
                    title: t('Directions to :name', { name: profile.name }),
                    text: destination.address ?? profile.name,
                    url: shareUrl,
                });
            } catch {
                // The share sheet was closed: nothing to do.
            }

            return;
        }

        await navigator.clipboard?.writeText(shareUrl);
        toast.success(
            t('Link copied. Paste it anywhere to find the way later.'),
        );
    };

    return (
        <>
            <Head title={t('Directions to :name', { name: profile.name })} />

            <PublicShell>
                <main className="mx-auto flex w-full max-w-md flex-col px-4 py-4 pb-10">
                    <header className="mb-4 flex items-center gap-3">
                        <Link
                            href={routes.show()}
                            aria-label={t('Back to profile')}
                            className="shrink-0 text-muted-foreground transition-colors hover:text-foreground"
                        >
                            <ChevronLeft className="size-6" />
                        </Link>
                        <span
                            className="size-10 shrink-0 overflow-hidden rounded-full bg-muted"
                            style={
                                profile.avatarBackground
                                    ? { background: profile.avatarBackground }
                                    : undefined
                            }
                        >
                            <MediaFrame
                                source={profile.avatarUrl}
                                alt={profile.name}
                                className="size-full"
                            />
                        </span>
                        <div className="min-w-0">
                            <h1 className="truncate text-lg font-bold">
                                {t('Directions to :name', {
                                    name: profile.name,
                                })}
                            </h1>
                            {destination.address && (
                                <p className="truncate text-sm text-muted-foreground">
                                    {destination.address}
                                </p>
                            )}
                        </div>
                    </header>

                    {navigating && (
                        <TurnBanner
                            progress={nav.progress}
                            arrived={nav.arrived}
                            name={profile.name}
                        />
                    )}

                    <RouteMap
                        follow={nav.position}
                        from={from}
                        to={target}
                        routes={found}
                        selected={selected}
                        onSelect={setSelected}
                        name={profile.name}
                    />

                    {navigating ? (
                        <NavigationBar
                            progress={nav.progress}
                            arrived={nav.arrived}
                            lost={nav.lost}
                            rerouting={rerouting}
                            voice={nav.voice}
                            onVoice={nav.setVoice}
                            onEnd={() => setNavigating(false)}
                            handOffUrl={navigateUrl}
                        />
                    ) : (
                        <>
                            <div
                                role="tablist"
                                aria-label={t('How are you travelling?')}
                                className="mt-4 grid grid-cols-3 gap-1 rounded-xl bg-muted p-1"
                            >
                                {MODES.map(({ key, label, icon: Icon }) => (
                                    <button
                                        key={key}
                                        type="button"
                                        role="tab"
                                        aria-selected={mode === key}
                                        onClick={() => setMode(key)}
                                        className={cn(
                                            'flex items-center justify-center gap-1.5 rounded-lg py-2 text-sm font-medium transition-colors',
                                            mode === key
                                                ? 'bg-card shadow-sm'
                                                : 'text-muted-foreground hover:text-foreground',
                                        )}
                                    >
                                        <Icon className="size-4" aria-hidden />
                                        {t(label)}
                                    </button>
                                ))}
                            </div>

                            <section
                                className="mt-4 space-y-3"
                                aria-live="polite"
                            >
                                {targetMissing && (
                                    <Notice>
                                        {t(
                                            'This address could not be placed on the map. Open it in your maps app instead.',
                                        )}
                                    </Notice>
                                )}

                                {start.state === 'locating' && (
                                    <Notice>
                                        <Spinner className="size-4" />
                                        {t('Finding your location…')}
                                    </Notice>
                                )}

                                {start.state === 'unavailable' && (
                                    <div className="rounded-xl border bg-card p-4">
                                        <p className="text-sm text-muted-foreground">
                                            {start.reason}
                                        </p>
                                        <div className="mt-3 flex gap-2">
                                            <Input
                                                value={typedStart}
                                                onChange={(event) =>
                                                    setTypedStart(
                                                        event.target.value,
                                                    )
                                                }
                                                onKeyDown={(event) => {
                                                    if (event.key === 'Enter') {
                                                        void startFromTyped();
                                                    }
                                                }}
                                                placeholder={t(
                                                    'Your starting point, e.g. Dubai Mall',
                                                )}
                                                aria-label={t('Starting point')}
                                            />
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    void startFromTyped()
                                                }
                                                disabled={searching}
                                                className="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-primary px-3 text-sm font-medium text-primary-foreground disabled:opacity-60"
                                            >
                                                {searching && (
                                                    <Spinner className="size-4" />
                                                )}
                                                {t('Go')}
                                            </button>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={relocate}
                                            className="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-primary"
                                        >
                                            <Crosshair
                                                className="size-4"
                                                aria-hidden
                                            />
                                            {t('Use my location')}
                                        </button>
                                    </div>
                                )}

                                {start.state === 'found' && start.typed && (
                                    <button
                                        type="button"
                                        onClick={relocate}
                                        className="inline-flex items-center gap-1.5 text-sm font-medium text-primary"
                                    >
                                        <LocateFixed
                                            className="size-4"
                                            aria-hidden
                                        />
                                        {t('Start from my location instead')}
                                    </button>
                                )}

                                {loadingRoutes && (
                                    <Notice>
                                        <Spinner className="size-4" />
                                        {t('Working out the best routes…')}
                                    </Notice>
                                )}

                                {current && current.routes.length === 0 && (
                                    <Notice>
                                        {current.failed
                                            ? t(
                                                  'Routes could not be loaded right now. Your maps app can still take you there.',
                                              )
                                            : t(
                                                  'No route was found this way. Try another way of travelling.',
                                              )}
                                    </Notice>
                                )}

                                {found.map((option, index) => (
                                    <button
                                        key={index}
                                        type="button"
                                        onClick={() => setSelected(index)}
                                        aria-pressed={selected === index}
                                        className={cn(
                                            'flex w-full items-center gap-3 rounded-xl border bg-card p-4 text-start transition-colors',
                                            selected === index
                                                ? 'border-sky-600 ring-1 ring-sky-600'
                                                : 'hover:bg-accent',
                                        )}
                                    >
                                        <span
                                            className={cn(
                                                'size-3 shrink-0 rounded-full',
                                                selected === index
                                                    ? 'bg-sky-600'
                                                    : 'bg-muted-foreground/40',
                                            )}
                                            aria-hidden
                                        />
                                        <div className="min-w-0 flex-1">
                                            <p className="flex items-baseline gap-2">
                                                <span className="text-lg font-bold">
                                                    {formatDuration(
                                                        option.duration,
                                                    )}
                                                </span>
                                                <span className="text-sm text-muted-foreground">
                                                    {formatDistance(
                                                        option.distance,
                                                    )}
                                                </span>
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground">
                                                {option.via
                                                    ? t('via :road', {
                                                          road: option.via,
                                                      })
                                                    : t('Route :number', {
                                                          number: index + 1,
                                                      })}
                                            </p>
                                        </div>
                                        <div className="shrink-0 text-end">
                                            {index === 0 && (
                                                <span className="mb-1 inline-block rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-medium text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">
                                                    {t('Fastest')}
                                                </span>
                                            )}
                                            <p className="text-xs text-muted-foreground">
                                                {t('Arrive :time', {
                                                    time: arrivalTime(
                                                        option.duration,
                                                    ),
                                                })}
                                            </p>
                                        </div>
                                    </button>
                                ))}
                            </section>

                            <button
                                type="button"
                                onClick={startNavigating}
                                disabled={route === null}
                                className="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-primary py-3 font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:opacity-50"
                            >
                                <Navigation className="size-5" aria-hidden />
                                {t('Start navigation')}
                            </button>
                            <a
                                href={navigateUrl}
                                target="_blank"
                                rel="noreferrer"
                                className="mt-2 flex items-center justify-center gap-1.5 py-1 text-sm font-medium text-muted-foreground hover:text-foreground"
                            >
                                <ExternalLink className="size-4" aria-hidden />
                                {t('Open in your maps app')}
                            </a>

                            <div className="mt-3 grid grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    onClick={() => void saveLocation()}
                                    className="flex items-center justify-center gap-2 rounded-xl border bg-card py-3 text-sm font-medium transition-colors hover:bg-accent"
                                >
                                    <Share2 className="size-4" aria-hidden />
                                    {t('Save location')}
                                </button>
                                <a
                                    href={profile.vcardUrl}
                                    className="flex items-center justify-center gap-2 rounded-xl border bg-card py-3 text-sm font-medium transition-colors hover:bg-accent"
                                >
                                    <UserPlus className="size-4" aria-hidden />
                                    {t('Save contact')}
                                </a>
                            </div>

                            {route && route.steps.length > 0 && (
                                <section className="mt-5 rounded-xl border bg-card">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setShowSteps((open) => !open)
                                        }
                                        aria-expanded={showSteps}
                                        className="flex w-full items-center justify-between px-4 py-3 text-sm font-semibold"
                                    >
                                        {t('Step by step (:count)', {
                                            count: route.steps.length,
                                        })}
                                        <ChevronDown
                                            className={cn(
                                                'size-4 transition-transform',
                                                showSteps && 'rotate-180',
                                            )}
                                            aria-hidden
                                        />
                                    </button>
                                    {showSteps && (
                                        <ol className="divide-y border-t">
                                            {route.steps.map((step, index) => (
                                                <li
                                                    key={index}
                                                    className="flex items-start gap-3 px-4 py-2.5 text-sm"
                                                >
                                                    <span className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-muted text-[11px] font-semibold">
                                                        {index + 1}
                                                    </span>
                                                    <span className="flex-1">
                                                        {step.instruction}
                                                    </span>
                                                    {step.distance > 0 && (
                                                        <span className="shrink-0 text-xs text-muted-foreground">
                                                            {formatDistance(
                                                                step.distance,
                                                            )}
                                                        </span>
                                                    )}
                                                </li>
                                            ))}
                                        </ol>
                                    )}
                                </section>
                            )}
                        </>
                    )}

                    <p className="mt-6 text-center text-[11px] text-muted-foreground">
                        {t(
                            'Times are estimates from OpenStreetMap and do not include live traffic.',
                        )}
                    </p>
                </main>
            </PublicShell>
        </>
    );
}

function Notice({ children }: { children: ReactNode }) {
    return (
        <p className="flex items-center gap-2 rounded-xl bg-muted/70 p-4 text-sm text-muted-foreground">
            {children}
        </p>
    );
}
