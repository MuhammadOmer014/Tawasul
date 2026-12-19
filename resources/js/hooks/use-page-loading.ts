import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/** How long a visit may take before the placeholder shows, in ms. */
const DELAY = 120;

/**
 * Whether the app is moving to another page.
 *
 * Only whole-page visits count: a GET that replaces the page state, such as
 * a sidebar link. Filters, partial reloads, prefetches and form posts keep
 * the page on screen, as they redraw it in place.
 *
 * A short delay keeps quick visits from flashing a placeholder.
 */
export function usePageLoading(): boolean {
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        let timer: ReturnType<typeof setTimeout> | undefined;

        const stop = () => {
            clearTimeout(timer);
            setLoading(false);
        };

        const offStart = router.on('start', (event) => {
            const visit = event.detail.visit;
            const wholePage =
                visit.method === 'get' &&
                !visit.prefetch &&
                visit.only.length === 0 &&
                visit.except.length === 0 &&
                visit.preserveState !== true;

            clearTimeout(timer);

            if (wholePage) {
                timer = setTimeout(() => setLoading(true), DELAY);
            }
        });
        const offFinish = router.on('finish', stop);

        return () => {
            clearTimeout(timer);
            offStart();
            offFinish();
        };
    }, []);

    return loading;
}
