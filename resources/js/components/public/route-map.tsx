import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { MapPin } from 'lucide-react';
import { useEffect, useMemo, useRef } from 'react';
import { t } from '@/lib/i18n';
import type { LatLng, Route } from '@/lib/routing';
import { cn } from '@/lib/utils';

type Props = {
    from: LatLng | null;
    to: LatLng | null;
    routes: Route[];
    selected: number;
    onSelect: (index: number) => void;
    name: string;
    /** Navigating: the visitor's live position, kept in view up close. */
    follow?: LatLng | null;
};

const startIcon = L.divIcon({
    className: '',
    html: '<span class="relative flex size-5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-sky-400 opacity-60"></span><span class="relative inline-flex size-5 rounded-full border-[3px] border-white bg-sky-600 shadow-md"></span></span>',
    iconSize: [20, 20],
    iconAnchor: [10, 10],
});

const endIcon = L.divIcon({
    className: '',
    html: '<span class="flex size-9 rotate-45 items-center justify-center rounded-full rounded-br-none border-[3px] border-white bg-neutral-900 shadow-lg"><span class="size-2.5 -rotate-45 rounded-full bg-white"></span></span>',
    iconSize: [36, 36],
    iconAnchor: [18, 36],
});

/**
 * The directions map: OpenStreetMap tiles, a blue dot for the visitor, a pin
 * for the owner, the chosen route in blue and the others in grey (tap one to
 * pick it).
 */
export default function RouteMap({
    from,
    to,
    routes,
    selected,
    onSelect,
    name,
    follow = null,
}: Props) {
    const element = useRef<HTMLDivElement>(null);
    const map = useRef<L.Map | null>(null);
    const layer = useRef<L.LayerGroup | null>(null);

    useEffect(() => {
        if (element.current === null || map.current !== null) {
            return;
        }

        const instance = L.map(element.current, {
            zoomControl: false,
        }).setView([25.2, 55.27], 11);

        L.control.zoom({ position: 'bottomright' }).addTo(instance);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(instance);

        layer.current = L.layerGroup().addTo(instance);
        map.current = instance;

        return () => {
            instance.remove();
            map.current = null;
        };
    }, []);

    // Alternatives first, so the chosen route is drawn on top of them.
    const order = useMemo(
        () =>
            routes
                .map((route, index) => ({ route, index }))
                .sort(
                    (a, b) =>
                        Number(a.index === selected) -
                        Number(b.index === selected),
                ),
        [routes, selected],
    );

    useEffect(() => {
        const instance = map.current;
        const group = layer.current;

        if (instance === null || group === null) {
            return;
        }

        group.clearLayers();

        for (const { route, index } of order) {
            const chosen = index === selected;

            if (chosen) {
                // A white casing keeps the line readable on any background.
                L.polyline(route.path, {
                    color: '#ffffff',
                    weight: 9,
                    opacity: 0.9,
                }).addTo(group);
            }

            L.polyline(route.path, {
                color: chosen ? '#0284c7' : '#94a3b8',
                weight: chosen ? 6 : 5,
                opacity: chosen ? 1 : 0.8,
            })
                .on('click', () => onSelect(index))
                .addTo(group);
        }

        const here = follow ?? from;

        if (here) {
            L.marker(here, { icon: startIcon, keyboard: false })
                .bindTooltip(t('You are here'))
                .addTo(group);
        }

        if (to) {
            L.marker(to, { icon: endIcon, keyboard: false })
                .bindTooltip(name, { direction: 'top', offset: [0, -34] })
                .addTo(group);
        }

        // Navigating: stay close behind the visitor rather than showing it all.
        if (follow) {
            instance.setView(follow, Math.max(instance.getZoom(), 17), {
                animate: true,
            });

            return;
        }

        const points: LatLng[] = [
            ...(from ? [from] : []),
            ...(to ? [to] : []),
            ...(routes[selected]?.path ?? []),
        ];

        if (points.length > 1) {
            instance.fitBounds(L.latLngBounds(points), { padding: [36, 36] });
        } else if (points.length === 1) {
            instance.setView(points[0], 15);
        }
    }, [order, from, to, routes, selected, onSelect, name, follow]);

    return (
        <div
            className={cn(
                'relative isolate z-0 overflow-hidden rounded-2xl border bg-muted transition-[height]',
                follow ? 'h-[62svh]' : 'h-[48svh] min-h-72',
            )}
        >
            <div ref={element} className="size-full" />
            {to === null && (
                <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <MapPin
                        className="size-8 animate-bounce text-muted-foreground"
                        aria-hidden
                    />
                </div>
            )}
        </div>
    );
}
