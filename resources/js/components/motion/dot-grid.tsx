import { useEffect, useRef } from 'react';
import { liteMotion } from '@/lib/lite-motion';
import { cn } from '@/lib/utils';

/**
 * A field of faint dots with a brighter patch that follows the pointer
 * across the whole section. Decorative only, so it is hidden from screen
 * readers and never catches clicks.
 */
export function DotGrid({ className }: { className?: string }) {
    const ref = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const el = ref.current;
        const host = el?.parentElement;

        if (!el || !host || liteMotion) {
            return;
        }

        let frame = 0;
        const move = (event: PointerEvent) => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const box = host.getBoundingClientRect();
                el.style.setProperty('--x', `${event.clientX - box.left}px`);
                el.style.setProperty('--y', `${event.clientY - box.top}px`);
            });
        };

        host.addEventListener('pointermove', move);

        return () => {
            cancelAnimationFrame(frame);
            host.removeEventListener('pointermove', move);
        };
    }, []);

    return (
        <div
            ref={ref}
            aria-hidden
            className={cn(
                // Two masked layers the size of the section: too heavy for phones.
                'pointer-events-none absolute inset-0 -z-10 hidden pointer-fine:block',
                className,
            )}
        >
            {/* The resting grid, fading out towards the bottom. */}
            <div className="absolute inset-0 bg-[radial-gradient(circle,color-mix(in_oklab,var(--foreground)_16%,transparent)_1px,transparent_1.5px)] [mask-image:radial-gradient(ellipse_80%_70%_at_50%_30%,#000_30%,transparent_80%)] bg-size-[22px_22px]" />
            {/* The lit patch under the pointer. */}
            <div className="absolute inset-0 bg-[radial-gradient(circle,color-mix(in_oklab,var(--foreground)_55%,transparent)_1px,transparent_1.6px)] [mask-image:radial-gradient(220px_circle_at_var(--x,50%)_var(--y,-30%),#000,transparent)] bg-size-[22px_22px]" />
        </div>
    );
}
