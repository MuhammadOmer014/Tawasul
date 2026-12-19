import {
    motion,
    useMotionTemplate,
    useMotionValue,
    useReducedMotion,
    useSpring,
    useTransform,
} from 'motion/react';
import type { PointerEvent, ReactNode } from 'react';
import { liteMotion } from '@/lib/lite-motion';
import { cn } from '@/lib/utils';

/**
 * Tilts in 3D towards the pointer with a glare that slides across it.
 * Touch and reduced motion get a still card.
 */
export function TiltCard({
    children,
    className,
    max = 12,
}: {
    children: ReactNode;
    className?: string;
    max?: number;
}) {
    const reduce = useReducedMotion();
    const px = useMotionValue(0.5);
    const py = useMotionValue(0.5);
    const spring = { stiffness: 160, damping: 18, mass: 0.6 };
    const rotateX = useSpring(useTransform(py, [0, 1], [max, -max]), spring);
    const rotateY = useSpring(useTransform(px, [0, 1], [-max, max]), spring);
    const gx = useTransform(px, [0, 1], ['0%', '100%']);
    const gy = useTransform(py, [0, 1], ['0%', '100%']);
    const glare = useMotionTemplate`radial-gradient(circle at ${gx} ${gy}, rgb(255 255 255 / 0.22), transparent 55%)`;

    const move = (event: PointerEvent<HTMLDivElement>) => {
        if (reduce || event.pointerType !== 'mouse') {
            return;
        }

        const box = event.currentTarget.getBoundingClientRect();
        px.set((event.clientX - box.left) / box.width);
        py.set((event.clientY - box.top) / box.height);
    };

    const reset = () => {
        px.set(0.5);
        py.set(0.5);
    };

    if (liteMotion) {
        return <div className={className}>{children}</div>;
    }

    return (
        <div
            className={cn('[perspective:1000px]', className)}
            onPointerMove={move}
            onPointerLeave={reset}
        >
            <motion.div
                className="relative h-full w-full [transform-style:preserve-3d]"
                style={{ rotateX, rotateY }}
            >
                {children}
                <motion.div
                    aria-hidden
                    className="pointer-events-none absolute inset-0 rounded-[inherit] mix-blend-overlay"
                    style={{ background: glare, borderRadius: 'inherit' }}
                />
            </motion.div>
        </div>
    );
}
