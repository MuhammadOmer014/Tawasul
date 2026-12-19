import { animate, useInView, useReducedMotion } from 'motion/react';
import { useEffect, useRef, useState } from 'react';
import { locale } from '@/lib/i18n';

/**
 * Counts up to a number the first time it scrolls into view. Non-numeric
 * values are shown as they are, so it is safe to wrap any stat with it.
 * The frames are written straight to the text node, not through state.
 */
export function CountUp({
    value,
    duration = 1.1,
    className,
}: {
    value: number | string;
    duration?: number;
    className?: string;
}) {
    const ref = useRef<HTMLSpanElement>(null);
    const inView = useInView(ref, { once: true });
    const reduce = useReducedMotion();
    const parsed = parse(value);
    const final = parsed ? format(parsed.number, parsed) : String(value);
    // Rendered once; after that the effect owns the text, so React never
    // writes to a node the animation is changing.
    const [first] = useState(() =>
        parsed && !reduce ? format(0, parsed) : final,
    );

    useEffect(() => {
        const el = ref.current;

        if (!el) {
            return;
        }

        if (!parsed || reduce) {
            el.textContent = final;

            return;
        }

        if (!inView) {
            return;
        }

        const controls = animate(0, parsed.number, {
            duration,
            ease: [0.22, 1, 0.36, 1],
            onUpdate: (n) => {
                el.textContent = format(n, parsed);
            },
        });

        return () => controls.stop();
        // `parsed` and `final` are rebuilt every render from `value`.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [inView, reduce, value, duration]);

    return (
        <span ref={ref} className={className}>
            {first}
        </span>
    );
}

type Parsed = {
    number: number;
    prefix: string;
    suffix: string;
    decimals: number;
    grouped: boolean;
};

/** "1,234", "98.5%", "$12k" → the number and what surrounds it. */
function parse(value: number | string): Parsed | null {
    if (typeof value === 'number') {
        return Number.isFinite(value)
            ? {
                  number: value,
                  prefix: '',
                  suffix: '',
                  decimals: decimalsOf(String(value)),
                  grouped: true,
              }
            : null;
    }

    const match = /^([^\d-]*)(-?[\d,]*\.?\d+)(.*)$/.exec(value.trim());

    if (!match) {
        return null;
    }

    const digits = match[2].replace(/,/g, '');
    const number = Number(digits);

    return Number.isFinite(number)
        ? {
              number,
              prefix: match[1],
              suffix: match[3],
              decimals: decimalsOf(digits),
              grouped: match[2].includes(',') || number >= 1000,
          }
        : null;
}

function decimalsOf(text: string): number {
    const dot = text.indexOf('.');

    return dot === -1 ? 0 : text.length - dot - 1;
}

function format(n: number, p: Parsed): string {
    const fixed = n.toLocaleString(locale(), {
        minimumFractionDigits: p.decimals,
        maximumFractionDigits: p.decimals,
        useGrouping: p.grouped,
    });

    return `${p.prefix}${fixed}${p.suffix}`;
}
