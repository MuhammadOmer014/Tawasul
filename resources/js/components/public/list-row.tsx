import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/** The raised row projects and products share. */
export const listRow =
    'flex w-full items-center gap-4 rounded-xl border bg-muted/50 p-3.5 text-start';

/** Added when the row leads somewhere. */
export const listRowLink =
    'transition-colors hover:bg-muted focus-visible:ring-3 focus-visible:ring-ring/40 focus-visible:outline-none';

/**
 * The round picture or icon a row starts with, sitting in a wide soft ring.
 */
export function RowBadge({
    colour,
    className,
    children,
}: {
    colour?: string | null;
    className?: string;
    children: ReactNode;
}) {
    return (
        <span
            aria-hidden
            className="shrink-0 rounded-full bg-foreground/10 p-1.5"
        >
            <span
                className={cn(
                    'flex size-10 items-center justify-center overflow-hidden rounded-full text-sm font-semibold',
                    className,
                )}
                style={{ backgroundColor: colour ?? undefined }}
            >
                {children}
            </span>
        </span>
    );
}
