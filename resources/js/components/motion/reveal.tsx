import { motion } from 'motion/react';
import type { ReactNode } from 'react';
import { softBlur } from '@/lib/lite-motion';
import { cn } from '@/lib/utils';

const ease = [0.22, 1, 0.36, 1] as const;

/**
 * Fades content up into place the first time it scrolls into view.
 * With reduced motion on, it simply appears.
 */
export function Reveal({
    children,
    className,
    delay = 0,
    y = 16,
    as = 'div',
}: {
    children: ReactNode;
    className?: string;
    delay?: number;
    y?: number;
    as?: 'div' | 'section' | 'li' | 'span';
}) {
    const Tag = motion[as];

    return (
        <Tag
            className={className}
            initial={{ opacity: 0, y, ...softBlur(6) }}
            whileInView={{ opacity: 1, y: 0, ...softBlur(0) }}
            viewport={{ once: true, margin: '0px 0px -10% 0px' }}
            transition={{ duration: 0.7, delay, ease }}
        >
            {children}
        </Tag>
    );
}

/** A list whose children (StaggerItem) arrive one after another. */
export function Stagger({
    children,
    className,
    gap = 0.06,
    as = 'div',
}: {
    children: ReactNode;
    className?: string;
    gap?: number;
    as?: 'div' | 'ul';
}) {
    const Tag = motion[as];

    return (
        <Tag
            className={className}
            initial="hidden"
            whileInView="shown"
            viewport={{ once: true, margin: '0px 0px -10% 0px' }}
            variants={{ shown: { transition: { staggerChildren: gap } } }}
        >
            {children}
        </Tag>
    );
}

export function StaggerItem({
    children,
    className,
    as = 'div',
}: {
    children: ReactNode;
    className?: string;
    as?: 'div' | 'li';
}) {
    const Tag = motion[as];

    return (
        <Tag
            className={cn(className)}
            variants={{
                hidden: { opacity: 0, y: 14 },
                shown: {
                    opacity: 1,
                    y: 0,
                    transition: { duration: 0.55, ease },
                },
            }}
        >
            {children}
        </Tag>
    );
}
