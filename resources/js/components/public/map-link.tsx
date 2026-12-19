import { MapPin, Navigation } from 'lucide-react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { MapUrls } from '@/types/public-profile';

/**
 * Whether this device would rather open Apple Maps.
 *
 * Read once at module load: it cannot change while the page is open, and a
 * hook would only add a render for an answer that never moves.
 */
const prefersApple =
    typeof navigator !== 'undefined' &&
    /iPhone|iPad|iPod|Macintosh/.test(navigator.userAgent);

/** The map a tap should open on this device. */
export function mapHref(maps: MapUrls): string {
    return prefersApple ? maps.apple : maps.google;
}

type Props = {
    maps: MapUrls;
    address: string;
    className?: string;
};

/**
 * An address a visitor can tap to get directions.
 *
 * Apple devices open Apple Maps, everything else opens Google. Both links come
 * from the server, so the choice is made where the device is known.
 */
export default function MapLink({ maps, address, className }: Props) {
    return (
        <a
            href={mapHref(maps)}
            target="_blank"
            rel="noreferrer"
            className={cn(
                'group flex items-start gap-2 text-start transition-colors hover:text-foreground',
                className,
            )}
        >
            <MapPin
                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                aria-hidden
            />
            <span className="min-w-0 flex-1 whitespace-pre-line">
                {address}
            </span>
            <Navigation
                className="mt-0.5 size-4 shrink-0 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100"
                aria-hidden
            />
            <span className="sr-only">{t('Open in maps')}</span>
        </a>
    );
}
