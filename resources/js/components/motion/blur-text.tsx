import { motion } from 'motion/react';
import { softBlur } from '@/lib/lite-motion';
import { cn } from '@/lib/utils';

/**
 * A line of text whose words come into focus one by one. Screen readers get
 * the whole sentence at once; the animated words are hidden from them.
 */
export function BlurText({
    text,
    className,
    delay = 0,
    stagger = 0.07,
}: {
    text: string;
    className?: string;
    delay?: number;
    stagger?: number;
}) {
    const words = text.split(' ');

    return (
        <span className={cn('inline', className)}>
            <span className="sr-only">{text}</span>
            <span aria-hidden>
                {words.map((word, i) => (
                    <motion.span
                        key={`${word}-${i}`}
                        className="inline-block whitespace-pre pointer-fine:will-change-[transform,filter,opacity]"
                        initial={{
                            opacity: 0,
                            y: '0.35em',
                            ...softBlur(10),
                        }}
                        animate={{ opacity: 1, y: 0, ...softBlur(0) }}
                        transition={{
                            duration: 0.8,
                            delay: delay + i * stagger,
                            ease: [0.22, 1, 0.36, 1],
                        }}
                    >
                        {word}
                        {i < words.length - 1 ? ' ' : ''}
                    </motion.span>
                ))}
            </span>
        </span>
    );
}
