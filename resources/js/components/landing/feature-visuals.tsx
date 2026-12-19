import { Check, MessageSquare, Star } from 'lucide-react';
import { motion } from 'motion/react';
import { useEffect, useState } from 'react';
import { t } from '@/lib/i18n';
import { liteMotion } from '@/lib/lite-motion';

/*
 * Small moving pictures for the feature cards. All decorative: each card's
 * heading and text say what the feature does.
 */

/** Rings pulsing out from a phone, as when a card is tapped. */
export function TapVisual() {
    return (
        <div
            aria-hidden
            className="relative flex h-40 items-center justify-center"
        >
            {[0, 1, 2].map((i) => (
                <motion.span
                    key={i}
                    className="absolute size-24 rounded-full border border-foreground/30"
                    initial={
                        liteMotion
                            ? { scale: 1 + i * 0.4, opacity: 0.6 - i * 0.2 }
                            : { scale: 0.6, opacity: 0 }
                    }
                    animate={
                        liteMotion
                            ? undefined
                            : { scale: [0.6, 1.9], opacity: [0.7, 0] }
                    }
                    transition={{
                        duration: 2.6,
                        repeat: Infinity,
                        delay: i * 0.85,
                        ease: 'easeOut',
                    }}
                />
            ))}
            <div className="relative flex h-24 w-14 flex-col items-center justify-end rounded-xl border-2 border-foreground/80 bg-card pb-2">
                <div className="mt-1.5 mb-auto h-1 w-4 rounded-full bg-foreground/30" />
                <div className="size-6 rounded-full bg-foreground/90" />
            </div>
        </div>
    );
}

const messages = [
    { name: 'Omar K.', text: 'Can we talk about a project?' },
    { name: 'Sara M.', text: 'Are you free on Monday?' },
    { name: 'Yusuf A.', text: 'Loved the workshop, thank you!' },
    { name: 'Hana R.', text: 'Do you ship to Abu Dhabi?' },
];

/** New enquiries dropping into the top of an inbox. */
export function InboxVisual() {
    const [head, setHead] = useState(0);

    useEffect(() => {
        if (liteMotion) {
            return;
        }

        const id = window.setInterval(
            () => setHead((h) => (h + 1) % messages.length),
            2200,
        );

        return () => window.clearInterval(id);
    }, []);

    const shown = [0, 1, 2].map((i) => messages[(head + i) % messages.length]);

    return (
        <div aria-hidden className="relative h-40 overflow-hidden">
            <div className="space-y-2">
                {shown.map((m, i) => (
                    <motion.div
                        key={`${m.name}-${head}`}
                        layout
                        initial={
                            i === 0
                                ? { opacity: 0, y: -24, scale: 0.97 }
                                : false
                        }
                        animate={{ opacity: 1 - i * 0.28, y: 0, scale: 1 }}
                        transition={{
                            type: 'spring',
                            stiffness: 300,
                            damping: 30,
                        }}
                        className="flex items-center gap-2.5 rounded-xl border bg-background px-3 py-2.5"
                    >
                        <span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-muted">
                            <MessageSquare
                                className="size-3.5"
                                strokeWidth={1.75}
                            />
                        </span>
                        <span className="min-w-0 leading-tight">
                            <span className="block text-xs font-semibold">
                                {m.name}
                            </span>
                            <span className="block truncate text-[11px] text-muted-foreground">
                                {t(m.text)}
                            </span>
                        </span>
                        {i === 0 && (
                            <span className="ms-auto size-1.5 shrink-0 rounded-full bg-foreground" />
                        )}
                    </motion.div>
                ))}
            </div>
        </div>
    );
}

/** A week of time slots, one getting booked. */
export function BookingVisual() {
    const slots = ['09:00', '10:30', '12:00', '14:00', '15:30', '17:00'];

    return (
        <div aria-hidden className="grid h-40 grid-cols-3 content-center gap-2">
            {slots.map((slot, i) => (
                <motion.div
                    key={slot}
                    className="relative flex h-10 items-center justify-center rounded-lg border bg-background text-xs tabular-nums"
                    style={
                        liteMotion && i === 1
                            ? {
                                  backgroundColor: 'var(--foreground)',
                                  color: 'var(--background)',
                              }
                            : undefined
                    }
                    animate={
                        i === 1 && !liteMotion
                            ? {
                                  backgroundColor: [
                                      'var(--background)',
                                      'var(--foreground)',
                                      'var(--foreground)',
                                      'var(--background)',
                                  ],
                                  color: [
                                      'var(--foreground)',
                                      'var(--background)',
                                      'var(--background)',
                                      'var(--foreground)',
                                  ],
                              }
                            : undefined
                    }
                    transition={{
                        duration: 4,
                        repeat: Infinity,
                        times: [0, 0.2, 0.8, 1],
                    }}
                >
                    {slot}
                    {i === 1 && (
                        <motion.span
                            className="absolute -end-1.5 -top-1.5 flex size-4 items-center justify-center rounded-full border bg-background text-foreground"
                            animate={
                                liteMotion ? undefined : { scale: [0, 1, 1, 0] }
                            }
                            transition={{
                                duration: 4,
                                repeat: Infinity,
                                times: [0.15, 0.25, 0.8, 0.9],
                            }}
                        >
                            <Check className="size-2.5" strokeWidth={3} />
                        </motion.span>
                    )}
                </motion.div>
            ))}
        </div>
    );
}

/** Five stars filling in, one by one. */
export function ReviewVisual() {
    return (
        <div
            aria-hidden
            className="flex h-40 flex-col items-center justify-center gap-3"
        >
            <div className="flex gap-1.5">
                {[0, 1, 2, 3, 4].map((i) => (
                    <motion.span
                        key={i}
                        initial={{ scale: 0.6, opacity: 0.25 }}
                        whileInView={{ scale: 1, opacity: 1 }}
                        viewport={{ once: true, amount: 0.8 }}
                        transition={{
                            delay: 0.15 + i * 0.12,
                            type: 'spring',
                            stiffness: 400,
                            damping: 14,
                        }}
                    >
                        <Star
                            className="size-7 fill-foreground text-foreground"
                            strokeWidth={1.25}
                        />
                    </motion.span>
                ))}
            </div>
            <p className="text-xs text-muted-foreground">
                {t('Straight to your Google review page')}
            </p>
        </div>
    );
}
