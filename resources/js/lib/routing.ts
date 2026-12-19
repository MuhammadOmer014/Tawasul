import { locale, localeCode, t } from '@/lib/i18n';

/** A point as [latitude, longitude]. */
export type LatLng = [number, number];

export type TravelMode = 'car' | 'foot' | 'bike';

export type RouteStep = {
    instruction: string;
    distance: number;
    /** What the turn is, for its arrow: turn, roundabout, arrive... */
    kind: string;
    /** Which way: left, slight right, uturn... */
    modifier: string | null;
    /** Where on the route's path the turn happens. */
    pathIndex: number;
};

export type Route = {
    /** Metres. */
    distance: number;
    /** Seconds. */
    duration: number;
    /** The line to draw, as [latitude, longitude] pairs. */
    path: LatLng[];
    steps: RouteStep[];
    /** The main roads it takes, for telling routes apart. */
    via: string;
    /** Metres travelled by each point of the path, from the start. */
    along: number[];
};

/**
 * The free OpenStreetMap routing service run by FOSSGIS, one server per way
 * of travelling. Fair use only: a busy site should run its own or pay for
 * one, and swapping the address here is all it takes.
 */
const ROUTER = 'https://routing.openstreetmap.de';

type OsrmStep = {
    distance: number;
    name: string;
    ref?: string;
    maneuver: {
        type: string;
        modifier?: string;
        exit?: number;
        location: [number, number];
    };
};

type OsrmRoute = {
    distance: number;
    duration: number;
    geometry: { coordinates: [number, number][] };
    legs: { steps: OsrmStep[]; summary?: string }[];
};

/**
 * Up to three ways from one point to another, quickest first.
 */
export async function findRoutes(
    from: LatLng,
    to: LatLng,
    mode: TravelMode,
    signal?: AbortSignal,
): Promise<Route[]> {
    const points = `${from[1]},${from[0]};${to[1]},${to[0]}`;
    const url = `${ROUTER}/routed-${mode}/route/v1/driving/${points}?overview=full&geometries=geojson&alternatives=3&steps=true`;

    const response = await fetch(url, { signal });

    if (!response.ok) {
        throw new Error(`Routing failed: ${response.status}`);
    }

    const data = (await response.json()) as {
        code: string;
        routes?: OsrmRoute[];
    };

    if (data.code !== 'Ok' || !data.routes?.length) {
        return [];
    }

    return data.routes
        .map((route) => {
            const steps = route.legs.flatMap((leg) => leg.steps);
            const path = route.geometry.coordinates.map(
                ([lng, lat]) => [lat, lng] as LatLng,
            );

            return {
                distance: route.distance,
                duration: route.duration,
                path,
                along: cumulative(path),
                steps: steps.map((step) => ({
                    instruction: instruction(step),
                    distance: step.distance,
                    kind: step.maneuver.type,
                    modifier: step.maneuver.modifier ?? null,
                    pathIndex: nearest(path, [
                        step.maneuver.location[1],
                        step.maneuver.location[0],
                    ]).index,
                })),
                via: route.legs[0]?.summary ?? '',
            };
        })
        .sort((a, b) => a.duration - b.duration);
}

/**
 * Where an address is, using OpenStreetMap's own search (fair use: one
 * look-up per page). Null when nothing matches.
 */
export async function findPlace(
    address: string,
    signal?: AbortSignal,
): Promise<LatLng | null> {
    const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(address)}&accept-language=${localeCode()}`;
    const response = await fetch(url, { signal });

    if (!response.ok) {
        return null;
    }

    const results = (await response.json()) as { lat: string; lon: string }[];

    return results[0] ? [Number(results[0].lat), Number(results[0].lon)] : null;
}

/** "1 h 5 min", "12 min", "under a minute". */
export function formatDuration(seconds: number): string {
    const minutes = Math.round(seconds / 60);

    if (minutes < 1) {
        return t('under a minute');
    }

    if (minutes < 60) {
        return t(':minutes min', { minutes });
    }

    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    return rest === 0
        ? t(':hours h', { hours })
        : t(':hours h :minutes min', { hours, minutes: rest });
}

/** "850 m", "12.4 km". */
export function formatDistance(metres: number): string {
    if (metres < 1000) {
        return t(':metres m', { metres: Math.round(metres / 10) * 10 });
    }

    const km = new Intl.NumberFormat(locale(), {
        maximumFractionDigits: metres < 10000 ? 1 : 0,
    }).format(metres / 1000);

    return t(':km km', { km });
}

/** The clock time someone setting off now would arrive. */
export function arrivalTime(seconds: number): string {
    return new Date(Date.now() + seconds * 1000).toLocaleTimeString(locale(), {
        hour: 'numeric',
        minute: '2-digit',
    });
}

const DIRECTIONS: Record<string, string> = {
    left: 'left',
    right: 'right',
    'slight left': 'slightly left',
    'slight right': 'slightly right',
    'sharp left': 'sharp left',
    'sharp right': 'sharp right',
    straight: 'straight on',
    uturn: 'a U-turn',
};

/**
 * One step in words: "Turn left onto Sheikh Zayed Road".
 */
function instruction(step: OsrmStep): string {
    const road = step.name || step.ref || '';
    const way = t(DIRECTIONS[step.maneuver.modifier ?? ''] ?? 'straight on');

    switch (step.maneuver.type) {
        case 'depart':
            return road
                ? t('Start on :road', { road })
                : t('Start towards your destination');
        case 'arrive':
            return t('You have arrived');
        case 'roundabout':
        case 'rotary':
        case 'exit roundabout':
        case 'exit rotary':
            return step.maneuver.exit
                ? t('At the roundabout, take exit :exit', {
                      exit: step.maneuver.exit,
                  })
                : t('Go through the roundabout');
        case 'fork':
        case 'off ramp':
        case 'on ramp':
            return road
                ? t('Keep :way onto :road', { way, road })
                : t('Keep :way', { way });
        case 'merge':
            return road ? t('Merge onto :road', { road }) : t('Merge');
        case 'new name':
        case 'continue':
            return road
                ? t('Continue on :road', { road })
                : t('Continue :way', { way });
        default:
            return road
                ? t('Turn :way onto :road', { way, road })
                : t('Turn :way', { way });
    }
}

/** Metres between two points, along the earth's surface. */
export function distanceBetween(a: LatLng, b: LatLng): number {
    const rad = Math.PI / 180;
    const dLat = (b[0] - a[0]) * rad;
    const dLng = (b[1] - a[1]) * rad;
    const h =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(a[0] * rad) * Math.cos(b[0] * rad) * Math.sin(dLng / 2) ** 2;

    return 6371000 * 2 * Math.asin(Math.sqrt(h));
}

function cumulative(path: LatLng[]): number[] {
    const along = [0];

    for (let index = 1; index < path.length; index++) {
        along.push(
            along[index - 1] + distanceBetween(path[index - 1], path[index]),
        );
    }

    return along;
}

/** The path point closest to a position, and how far off it is. */
function nearest(
    path: LatLng[],
    point: LatLng,
): { index: number; off: number } {
    let best = { index: 0, off: Infinity };

    path.forEach((candidate, index) => {
        const off = distanceBetween(candidate, point);

        if (off < best.off) {
            best = { index, off };
        }
    });

    return best;
}

export type Progress = {
    /** Metres from the route itself: large means off course. */
    offRoute: number;
    /** Metres left to the destination. */
    remaining: number;
    /** Seconds left, at the route's own pace. */
    remainingTime: number;
    /** The next turn still ahead, if any. */
    next: RouteStep | null;
    /** Metres to that turn. */
    toNext: number;
};

/**
 * Where someone is along a route: how far is left, how long it will take,
 * the next turn and how far away it is.
 */
export function progressOn(route: Route, position: LatLng): Progress {
    const { index, off } = nearest(route.path, position);
    const total = route.along[route.along.length - 1] || route.distance;
    const travelled = route.along[index] ?? 0;
    const remaining = Math.max(0, total - travelled);
    const next =
        route.steps.find(
            (step) => step.pathIndex > index && step.kind !== 'depart',
        ) ?? null;

    return {
        offRoute: off,
        remaining,
        remainingTime: total > 0 ? (route.duration * remaining) / total : 0,
        next,
        toNext: next
            ? Math.max(0, (route.along[next.pathIndex] ?? total) - travelled)
            : remaining,
    };
}
