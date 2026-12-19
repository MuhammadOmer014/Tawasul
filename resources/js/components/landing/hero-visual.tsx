import {
    CalendarCheck,
    Globe,
    Mail,
    MessageSquare,
    Phone,
    Star,
    Wifi,
} from 'lucide-react';
import { motion } from 'motion/react';
import { useLayoutEffect, useRef, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { TiltCard } from '@/components/motion/tilt-card';
import { t } from '@/lib/i18n';
import { liteMotion, softBlur } from '@/lib/lite-motion';

const ease = [0.22, 1, 0.36, 1] as const;

/** The size the picture is laid out at; smaller spaces get it scaled down. */
const WIDTH = 520;
const HEIGHT = 624;

/**
 * The hero picture: a Tawasul card tilting in front of the profile it opens,
 * with the kind of notifications that follow. Illustrative, so it is one
 * labelled image to assistive tech rather than a pile of fake controls.
 *
 * Always laid out at 520 × 624 and scaled to fit as a whole: shrinking only
 * the box would leave the text full size, and the card would then cover the
 * phone's buttons on smaller screens.
 */
export function HeroVisual() {
    const frame = useRef<HTMLDivElement>(null);
    const [scale, setScale] = useState(1);

    useLayoutEffect(() => {
        const el = frame.current;

        if (!el) {
            return;
        }

        const fit = () => setScale(Math.min(1, el.clientWidth / WIDTH));
        const observer = new ResizeObserver(fit);

        fit();
        observer.observe(el);

        return () => observer.disconnect();
    }, []);

    return (
        <div
            ref={frame}
            role="img"
            aria-label={t(
                'A Tawasul card in front of a phone showing the profile it opens, with notifications for a new enquiry, a booking and a review.',
            )}
            className="relative mx-auto aspect-[5/6] w-full max-w-[520px] select-none"
        >
            <div
                className="absolute top-0 left-0 origin-top-left"
                style={{
                    width: WIDTH,
                    height: HEIGHT,
                    transform: `scale(${scale})`,
                }}
            >
                {/* A soft halo so the pieces sit on something. */}
                <div
                    aria-hidden
                    className="absolute inset-[8%] rounded-full bg-[radial-gradient(closest-side,color-mix(in_oklab,var(--foreground)_10%,transparent),transparent)] pointer-fine:blur-2xl"
                />

                <motion.div
                    className="absolute end-[4%] top-[2%] w-[58%]"
                    initial={{ opacity: 0, y: 40 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ duration: 1, delay: 0.35, ease }}
                >
                    <PhoneMock />
                </motion.div>

                {/* Below the phone's button row, so nothing on the screen is
                hidden; it only crosses the phone's blank lower edge. */}
                <motion.div
                    className="absolute start-0 bottom-[4%] z-10 w-[64%]"
                    initial={{ opacity: 0, y: 60, rotate: -8 }}
                    animate={{ opacity: 1, y: 0, rotate: -6 }}
                    transition={{ duration: 1.1, delay: 0.15, ease }}
                >
                    <motion.div
                        animate={liteMotion ? undefined : { y: [0, -10, 0] }}
                        transition={{
                            duration: 6,
                            repeat: Infinity,
                            ease: 'easeInOut',
                        }}
                    >
                        <TiltCard className="aspect-[1.586] w-full rounded-2xl">
                            <CardMock />
                        </TiltCard>
                    </motion.div>
                </motion.div>

                <Toast
                    className="start-0 top-[2%] z-20"
                    delay={1.1}
                    icon={MessageSquare}
                    title={t('New enquiry')}
                    text={t('“Do you have time next week?”')}
                />
                <Toast
                    className="end-0 top-[54%] z-20"
                    delay={1.45}
                    icon={CalendarCheck}
                    title={t('Booking confirmed')}
                    text={t('Thu · 10:30 – 11:00')}
                />
                <Toast
                    className="end-0 bottom-0 z-20"
                    delay={1.8}
                    icon={Star}
                    title={t('New review')}
                    text={`★★★★★ ${t('“Quick and friendly.”')}`}
                />
            </div>
        </div>
    );
}

/** The physical card: matte black in light mode, white in dark. */
function CardMock() {
    return (
        <div className="relative flex h-full w-full flex-col justify-between overflow-hidden rounded-2xl bg-foreground p-[7%] text-background shadow-2xl ring-1 ring-foreground/10">
            {/* Fine diagonal sheen, printed into the card. */}
            <div
                aria-hidden
                className="absolute inset-0 bg-[repeating-linear-gradient(135deg,transparent_0_10px,color-mix(in_oklab,var(--background)_4%,transparent)_10px_11px)]"
            />
            <div className="relative flex items-start justify-between">
                <AppLogoIcon className="size-8 fill-current" />
                <Wifi
                    className="size-6 rotate-90 opacity-70"
                    strokeWidth={1.75}
                />
            </div>
            <div className="relative">
                <p className="text-lg font-semibold tracking-tight sm:text-xl">
                    Layla Haddad
                </p>
                <p className="text-xs opacity-60 sm:text-sm">
                    {t('Business Coach · Dubai')}
                </p>
            </div>
        </div>
    );
}

/** The profile the card opens, as a phone screen. */
function PhoneMock() {
    const rows = [
        { icon: Phone, label: 'Call' },
        { icon: Mail, label: 'Email' },
        { icon: Globe, label: 'Website' },
    ];

    return (
        <div className="rounded-[2.2rem] border bg-card p-2 shadow-2xl">
            <div className="overflow-hidden rounded-[1.8rem] border bg-background">
                <div className="h-20 bg-[linear-gradient(135deg,color-mix(in_oklab,var(--foreground)_14%,transparent),color-mix(in_oklab,var(--foreground)_4%,transparent))]" />
                <div className="-mt-8 px-4 pb-5">
                    <div className="flex size-16 items-center justify-center rounded-full border-4 border-background bg-muted text-lg font-semibold">
                        LH
                    </div>
                    <p className="mt-2 text-sm font-semibold">Layla Haddad</p>
                    <p className="text-[11px] text-muted-foreground">
                        {t('Business Coach')}
                    </p>
                    <div className="mt-3 grid grid-cols-3 gap-1.5">
                        {rows.map(({ icon: Icon, label }) => (
                            <div
                                key={label}
                                className="flex flex-col items-center gap-1 rounded-lg border py-2 text-[10px] text-muted-foreground"
                            >
                                <Icon
                                    className="size-3.5 text-foreground"
                                    strokeWidth={1.75}
                                />
                                {t(label)}
                            </div>
                        ))}
                    </div>
                    <div className="mt-3 rounded-lg bg-foreground py-2 text-center text-[11px] font-medium text-background">
                        {t('Book a meeting')}
                    </div>
                    <div className="mt-3 space-y-1.5">
                        {[78, 92, 64].map((w) => (
                            <div
                                key={w}
                                className="h-1.5 rounded-full bg-muted"
                                style={{ width: `${w}%` }}
                            />
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}

function Toast({
    className,
    delay,
    icon: Icon,
    title,
    text,
}: {
    className: string;
    delay: number;
    icon: typeof Star;
    title: string;
    text: string;
}) {
    return (
        <motion.div
            className={`absolute ${className}`}
            initial={{ opacity: 0, scale: 0.9, y: 12, ...softBlur(6) }}
            animate={{ opacity: 1, scale: 1, y: 0, ...softBlur(0) }}
            transition={{ duration: 0.7, delay, ease }}
        >
            <motion.div
                className="flex items-center gap-2.5 rounded-xl border bg-card py-2 ps-2.5 pe-3.5 shadow-lg pointer-fine:bg-card/90 pointer-fine:backdrop-blur"
                animate={liteMotion ? undefined : { y: [0, -5, 0] }}
                transition={{
                    duration: 4 + delay,
                    repeat: Infinity,
                    ease: 'easeInOut',
                    delay,
                }}
            >
                <span className="flex size-7 shrink-0 items-center justify-center rounded-lg bg-foreground text-background">
                    <Icon className="size-3.5" strokeWidth={2} />
                </span>
                <span className="leading-tight">
                    <span className="block text-xs font-semibold">{title}</span>
                    <span className="block text-[11px] whitespace-nowrap text-muted-foreground">
                        {text}
                    </span>
                </span>
            </motion.div>
        </motion.div>
    );
}
