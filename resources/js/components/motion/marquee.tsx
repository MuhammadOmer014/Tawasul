import type { ReactNode } from 'react';
import { liteMotion } from '@/lib/lite-motion';
import { cn } from '@/lib/utils';

/**
 * An endless row that scrolls sideways, fading out at both edges. It pauses
 * on hover and stands still with reduced motion. On phones it is a plain row
 * to swipe. The copy that makes the
 * loop seamless is hidden from screen readers.
 */
export function Marquee({
    children,
    className,
    duration = 40,
    reverse = false,
}: {
    children: ReactNode;
    className?: string;
    duration?: number;
    reverse?: boolean;
}) {
    if (liteMotion) {
        return (
            <div
                className={cn(
                    'flex [scrollbar-width:none] items-center gap-3 overflow-x-auto px-5 [&::-webkit-scrollbar]:hidden',
                    className,
                )}
            >
                {children}
            </div>
        );
    }

    return (
        <div
            className={cn(
                'group/marquee flex overflow-hidden [mask-image:linear-gradient(to_right,transparent,#000_10%,#000_90%,transparent)]',
                className,
            )}
            style={{ ['--marquee-duration' as string]: `${duration}s` }}
        >
            {[0, 1].map((copy) => (
                <div
                    key={copy}
                    aria-hidden={copy === 1 || undefined}
                    className={cn(
                        'flex shrink-0 items-center gap-3 pe-3 group-hover/marquee:[animation-play-state:paused] motion-safe:animate-marquee',
                        reverse && '[animation-direction:reverse]',
                    )}
                >
                    {children}
                </div>
            ))}
        </div>
    );
}
