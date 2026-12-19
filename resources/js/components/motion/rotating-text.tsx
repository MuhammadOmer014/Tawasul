import { AnimatePresence, motion, useReducedMotion } from 'motion/react';
import { useEffect, useState } from 'react';
import { softBlur } from '@/lib/lite-motion';
import { cn } from '@/lib/utils';

/**
 * Cycles through a few words in place, each sliding up out of a clipped box.
 * Reduced motion shows the first word only. Screen readers hear the list once.
 */
export function RotatingText({
    words,
    className,
    interval = 2400,
}: {
    words: string[];
    className?: string;
    interval?: number;
}) {
    const [index, setIndex] = useState(0);
    const reduce = useReducedMotion();

    useEffect(() => {
        if (reduce || words.length < 2) {
            return;
        }

        const id = window.setInterval(
            () => setIndex((i) => (i + 1) % words.length),
            interval,
        );

        return () => window.clearInterval(id);
    }, [reduce, words.length, interval]);

    return (
        <span className={cn('relative inline-flex', className)}>
            <span className="sr-only">{words.join(', ')}</span>
            <span
                aria-hidden
                className="relative inline-flex overflow-hidden pb-[0.12em] align-bottom"
            >
                <AnimatePresence mode="popLayout" initial={false}>
                    <motion.span
                        key={words[index]}
                        className="inline-block whitespace-nowrap"
                        initial={{ y: '100%', opacity: 0, ...softBlur(6) }}
                        animate={{ y: 0, opacity: 1, ...softBlur(0) }}
                        exit={{ y: '-100%', opacity: 0, ...softBlur(6) }}
                        transition={{
                            type: 'spring',
                            stiffness: 260,
                            damping: 28,
                        }}
                    >
                        {words[index]}
                    </motion.span>
                </AnimatePresence>
            </span>
        </span>
    );
}
