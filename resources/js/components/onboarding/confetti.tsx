import { useMemo } from 'react';

const COLORS = [
    'oklch(0.72 0.19 145)',
    'oklch(0.65 0.22 25)',
    'oklch(0.8 0.15 85)',
    'oklch(0.6 0.18 265)',
    'oklch(0.7 0.17 330)',
];

const PIECE_COUNT = 60;

/**
 * Deterministic pseudo-random in [0, 1).
 *
 * Using `Math.random` here would produce different values on re-render and
 * between server and client, so each piece derives its own values from its
 * index instead.
 */
function noise(seed: number): number {
    const value = Math.sin(seed * 12.9898) * 43758.5453;

    return value - Math.floor(value);
}

/**
 * A one-shot burst of falling confetti behind the completion card.
 *
 * Purely decorative: hidden from assistive tech, and skipped entirely when the
 * viewer prefers reduced motion.
 */
export default function Confetti() {
    const pieces = useMemo(
        () =>
            Array.from({ length: PIECE_COUNT }, (_, index) => {
                const left = noise(index + 1) * 100;
                const drift = (noise(index + 41) - 0.5) * 40;
                const delay = noise(index + 83) * 2.5;
                const duration = 3.4 + noise(index + 127) * 2.6;
                const size = 6 + Math.round(noise(index + 211) * 6);

                return {
                    key: index,
                    style: {
                        left: `${left}%`,
                        width: `${size}px`,
                        height: `${size * 1.6}px`,
                        backgroundColor: COLORS[index % COLORS.length],
                        borderRadius: index % 3 === 0 ? '9999px' : '2px',
                        animationDelay: `${delay}s`,
                        animationDuration: `${duration}s`,
                        '--drift': `${drift}vw`,
                        '--spin': `${360 + Math.round(noise(index + 307) * 720)}deg`,
                    } as React.CSSProperties,
                };
            }),
        [],
    );

    return (
        <div
            aria-hidden
            className="pointer-events-none fixed inset-0 overflow-hidden motion-reduce:hidden"
        >
            {pieces.map((piece) => (
                <span
                    key={piece.key}
                    style={piece.style}
                    className="absolute top-0 block [animation-fill-mode:forwards] [animation-name:confetti-fall] [animation-timing-function:cubic-bezier(0.3,0.7,0.4,1)]"
                />
            ))}
        </div>
    );
}
