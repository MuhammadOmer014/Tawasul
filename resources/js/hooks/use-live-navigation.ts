import { useEffect, useMemo, useRef, useState } from 'react';
import { localeCode, t } from '@/lib/i18n';
import { formatDistance, progressOn } from '@/lib/routing';
import type { LatLng, Progress, Route } from '@/lib/routing';

/** Off the route by more than this many metres means a new route. */
const OFF_ROUTE = 50;

/** At most one new route this often, in ms, however lost someone is. */
const REROUTE_EVERY = 10_000;

/** Within this many metres of the destination counts as there. */
const ARRIVED = 30;

/** Say "now" for a turn this close, in metres. */
const TURN_NOW = 80;

type Options = {
    active: boolean;
    route: Route | null;
    /** Ask for a fresh route from here. */
    onReroute: (from: LatLng) => void;
};

export type LiveNavigation = {
    position: LatLng | null;
    progress: Progress | null;
    arrived: boolean;
    lost: string | null;
    voice: boolean;
    setVoice: (on: boolean) => void;
};

/**
 * Turn-by-turn on the page: follows the visitor's position, works out how far
 * is left and the next turn, finds a new route when they go off it (no more
 * than every ten seconds), reads the turns aloud and keeps the screen on.
 */
export function useLiveNavigation({
    active,
    route,
    onReroute,
}: Options): LiveNavigation {
    const [position, setPosition] = useState<LatLng | null>(null);
    const [lost, setLost] = useState<string | null>(null);
    const [voice, setVoice] = useState(true);

    // The watcher's callback outlives renders, so it reads these from refs.
    const routeRef = useRef(route);
    const rerouteRef = useRef(onReroute);
    const lastReroute = useRef(0);

    useEffect(() => {
        routeRef.current = route;
        rerouteRef.current = onReroute;
    }, [route, onReroute]);

    // Follow the visitor while navigating.
    useEffect(() => {
        if (!active || !('geolocation' in navigator)) {
            return;
        }

        lastReroute.current = Date.now();

        const watch = navigator.geolocation.watchPosition(
            (fix) => {
                const here: LatLng = [
                    fix.coords.latitude,
                    fix.coords.longitude,
                ];

                setPosition(here);
                setLost(null);

                const current = routeRef.current;

                if (current === null) {
                    return;
                }

                const progress = progressOn(current, here);
                const due = Date.now() - lastReroute.current > REROUTE_EVERY;

                if (
                    due &&
                    progress.offRoute > OFF_ROUTE &&
                    progress.remaining > ARRIVED
                ) {
                    lastReroute.current = Date.now();
                    rerouteRef.current(here);
                }
            },
            () =>
                setLost(
                    t(
                        'Your location is not coming through. Check that location is on.',
                    ),
                ),
            { enableHighAccuracy: true, maximumAge: 2000, timeout: 20000 },
        );

        return () => navigator.geolocation.clearWatch(watch);
    }, [active]);

    // Keep the screen on while navigating, where the browser allows it.
    useEffect(() => {
        if (!active || !('wakeLock' in navigator)) {
            return;
        }

        let lock: WakeLockSentinel | null = null;

        navigator.wakeLock
            .request('screen')
            .then((sentinel) => {
                lock = sentinel;
            })
            .catch(() => {
                // Not allowed here: the screen just follows its own timeout.
            });

        return () => {
            void lock?.release();
        };
    }, [active]);

    const progress = useMemo(
        () =>
            active && route && position ? progressOn(route, position) : null,
        [active, route, position],
    );
    const arrived = progress !== null && progress.remaining <= ARRIVED;

    // Read each turn aloud: once when it comes up, again just before it.
    const spoken = useRef<string>('');

    useEffect(() => {
        if (
            !active ||
            !voice ||
            progress === null ||
            !('speechSynthesis' in window)
        ) {
            return;
        }

        let key: string;
        let words: string;

        if (arrived) {
            key = 'arrived';
            words = t('You have arrived');
        } else if (progress.next === null) {
            return;
        } else if (progress.toNext <= TURN_NOW) {
            key = `now:${progress.next.pathIndex}`;
            words = progress.next.instruction;
        } else {
            key = `ahead:${progress.next.pathIndex}`;
            words = t('In :distance, :instruction', {
                distance: formatDistance(progress.toNext),
                instruction: progress.next.instruction,
            });
        }

        if (spoken.current === key) {
            return;
        }

        spoken.current = key;
        const utterance = new SpeechSynthesisUtterance(words);
        utterance.lang = localeCode();
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utterance);
    }, [active, voice, progress, arrived]);

    // Stop talking the moment navigation ends or the voice is muted.
    useEffect(() => {
        if ((!active || !voice) && 'speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
    }, [active, voice]);

    return {
        position: active ? position : null,
        progress,
        arrived,
        lost: active ? lost : null,
        voice,
        setVoice,
    };
}
