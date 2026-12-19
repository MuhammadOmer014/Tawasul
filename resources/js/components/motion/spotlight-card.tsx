import type { HTMLAttributes, PointerEvent } from 'react';
import { cn } from '@/lib/utils';

/**
 * A card with a soft light that follows the pointer, plus a brighter rim
 * where the light meets the border. Pure CSS variables: no re-renders.
 */
export function SpotlightCard({
    className,
    children,
    onPointerMove,
    ...props
}: HTMLAttributes<HTMLDivElement>) {
    const move = (event: PointerEvent<HTMLDivElement>) => {
        const box = event.currentTarget.getBoundingClientRect();
        event.currentTarget.style.setProperty(
            '--x',
            `${event.clientX - box.left}px`,
        );
        event.currentTarget.style.setProperty(
            '--y',
            `${event.clientY - box.top}px`,
        );
        onPointerMove?.(event);
    };

    return (
        <div
            {...props}
            onPointerMove={move}
            className={cn(
                'group/spot relative isolate overflow-hidden rounded-2xl border bg-card',
                // The glow inside the card.
                'before:pointer-events-none before:absolute before:inset-0 before:-z-10 before:opacity-0 before:transition-opacity before:duration-300 hover:before:opacity-100',
                'before:bg-[radial-gradient(420px_circle_at_var(--x,50%)_var(--y,50%),color-mix(in_oklab,var(--foreground)_7%,transparent),transparent_60%)]',
                // The rim: a masked border that lights up near the pointer.
                'after:pointer-events-none after:absolute after:inset-0 after:rounded-[inherit] after:p-px after:opacity-0 after:transition-opacity after:duration-300 hover:after:opacity-100',
                'after:bg-[radial-gradient(260px_circle_at_var(--x,50%)_var(--y,50%),color-mix(in_oklab,var(--foreground)_45%,transparent),transparent_70%)]',
                'after:[mask:linear-gradient(#000_0_0)_content-box_exclude,linear-gradient(#000_0_0)]',
                'pointer-coarse:before:hidden pointer-coarse:after:hidden',
                className,
            )}
        >
            {children}
        </div>
    );
}
