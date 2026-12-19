import {
    motion,
    useMotionValue,
    useReducedMotion,
    useSpring,
} from 'motion/react';
import type { PointerEvent, ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * Pulls its content a little towards the pointer, then springs back.
 * Only on devices with a fine pointer; touch and reduced motion stay still.
 */
export function Magnet({
    children,
    strength = 0.25,
    className,
}: {
    children: ReactNode;
    strength?: number;
    className?: string;
}) {
    const reduce = useReducedMotion();
    const x = useSpring(useMotionValue(0), {
        stiffness: 220,
        damping: 18,
        mass: 0.4,
    });
    const y = useSpring(useMotionValue(0), {
        stiffness: 220,
        damping: 18,
        mass: 0.4,
    });

    const move = (event: PointerEvent<HTMLSpanElement>) => {
        if (reduce || event.pointerType !== 'mouse') {
            return;
        }

        const box = event.currentTarget.getBoundingClientRect();
        x.set((event.clientX - (box.left + box.width / 2)) * strength);
        y.set((event.clientY - (box.top + box.height / 2)) * strength);
    };

    const reset = () => {
        x.set(0);
        y.set(0);
    };

    return (
        <motion.span
            className={cn('inline-flex', className)}
            style={{ x, y }}
            onPointerMove={move}
            onPointerLeave={reset}
        >
            {children}
        </motion.span>
    );
}
