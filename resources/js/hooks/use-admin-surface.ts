import { useLayoutEffect } from 'react';
import { refreshTheme } from '@/hooks/use-appearance';

/**
 * Put the monochrome design system (app.css, [data-surface='admin']) on
 * <html> while this layout is mounted, so dialogs, menus and toasts in
 * portals pick it up too. The Blade shell sets the same attribute for the
 * first paint; this keeps it right across client-side visits.
 */
export function useAdminSurface(): void {
    useLayoutEffect(() => {
        const root = document.documentElement;

        root.dataset.surface = 'admin';
        refreshTheme();

        return () => {
            delete root.dataset.surface;
            refreshTheme();
        };
    }, []);
}
