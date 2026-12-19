import { Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarCheck,
    MessageSquare,
    Nfc,
    Plug,
    QrCode,
    Star,
} from 'lucide-react';
import { motion } from 'motion/react';
import type { ComponentProps, ReactNode } from 'react';
import AppWordmark from '@/components/app-wordmark';
import { HeroVisual } from '@/components/landing/hero-visual';
import { LanguageSwitcher } from '@/components/language-switcher';
import { BlurText } from '@/components/motion/blur-text';
import { DotGrid } from '@/components/motion/dot-grid';
import { Marquee } from '@/components/motion/marquee';
import { RotatingText } from '@/components/motion/rotating-text';
import { ThemeToggle } from '@/components/theme-toggle';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useAdminSurface } from '@/hooks/use-admin-surface';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { home } from '@/routes';

const ease = [0.22, 1, 0.36, 1] as const;

/** What the product does, scrolling along the foot of the showcase. */
const highlights = [
    { icon: MessageSquare, text: 'Every enquiry in one inbox' },
    { icon: CalendarCheck, text: 'Bookings on your calendar' },
    { icon: Star, text: 'Reviews you approve' },
    { icon: Plug, text: 'Gmail, Sheets, Slack and more' },
    { icon: Nfc, text: 'Tap to share, no app needed' },
    { icon: QrCode, text: 'A QR code for every card' },
];

/** The kinds of message the showcase's headline cycles through. */
const rotatingWords = ['enquiry', 'booking', 'review', 'lead'];

/**
 * The frame every sign-in screen sits in: the form on the left, and on wide
 * screens a showcase of what the product does, in the landing page's dark
 * style. Uses the same monochrome tokens and Light / Dark / System choice as
 * the signed-in app, so arriving there after signing in does not look like a
 * different product.
 */
export function AuthShell({
    title,
    description,
    children,
    footer,
}: {
    title: string;
    description?: ReactNode;
    children: ReactNode;
    /** Under the form: usually the link to the other of sign in / sign up. */
    footer?: ReactNode;
}) {
    useAdminSurface();
    const { name } = usePage().props;

    return (
        <div className="grid min-h-svh bg-background text-foreground lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
            <div className="relative isolate flex min-h-svh flex-col overflow-hidden px-5 py-5 sm:px-10">
                {/* A soft light from above and a dot grid that fades out
                    towards the form, so the page is not a flat sheet. */}
                <div
                    aria-hidden
                    className="pointer-events-none absolute -top-40 left-1/2 -z-10 h-[420px] w-[720px] -translate-x-1/2 rounded-full bg-[radial-gradient(closest-side,color-mix(in_oklab,var(--foreground)_9%,transparent),transparent)] blur-2xl"
                />
                <DotGrid className="-z-10 [mask-image:radial-gradient(ellipse_at_top,#000_10%,transparent_65%)]" />

                <header className="flex items-center justify-between">
                    <Link
                        href={home()}
                        className="group flex items-center gap-2.5 rounded-lg"
                    >
                        <AppWordmark
                            aria-label={name}
                            className="h-7 dark:brightness-0 dark:invert"
                        />
                    </Link>
                    <div className="flex items-center gap-1">
                        <LanguageSwitcher />
                        <ThemeToggle />
                    </div>
                </header>

                <main className="flex flex-1 flex-col items-center justify-center py-10">
                    <motion.div
                        data-auth-form
                        className="w-full max-w-[460px] sm:rounded-3xl sm:border sm:bg-card/80 sm:p-10 sm:shadow-[0_1px_2px_rgb(0_0_0/0.04),0_24px_48px_-24px_rgb(0_0_0/0.18)] sm:backdrop-blur-md dark:sm:shadow-[0_24px_48px_-24px_rgb(0_0_0/0.8)]"
                        initial={{ opacity: 0, y: 18 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.6, ease }}
                    >
                        <h1 className="text-[30px] leading-10 font-semibold tracking-[-0.025em] sm:text-[34px]">
                            <BlurText text={t(title)} />
                        </h1>
                        {description && (
                            <motion.p
                                className="mt-2 text-[15px] text-muted-foreground"
                                initial={{ opacity: 0 }}
                                animate={{ opacity: 1 }}
                                transition={{ duration: 0.6, delay: 0.25 }}
                            >
                                {typeof description === 'string'
                                    ? t(description)
                                    : description}
                            </motion.p>
                        )}
                        <motion.div
                            className="mt-8"
                            initial={{ opacity: 0, y: 10 }}
                            animate={{ opacity: 1, y: 0 }}
                            transition={{ duration: 0.6, delay: 0.3, ease }}
                        >
                            {children}
                        </motion.div>
                    </motion.div>

                    {footer && (
                        <motion.div
                            className="mt-7 w-full max-w-[460px] text-center text-sm text-muted-foreground"
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            transition={{ duration: 0.6, delay: 0.45 }}
                        >
                            {footer}
                        </motion.div>
                    )}
                </main>

                <footer className="text-xs text-muted-foreground">
                    © {new Date().getFullYear()} {name}
                </footer>
            </div>

            <Showcase />
        </div>
    );
}

/**
 * The right-hand panel: always dark, like the landing page's hero. Marked as
 * a dark admin surface itself so every token inside resolves to its dark
 * value whatever the page's own theme (see data-theme-scope in app.css).
 */
function Showcase() {
    return (
        <aside
            data-surface="admin"
            data-theme-scope
            className="dark sticky top-0 hidden h-svh p-3 ps-0 lg:block"
        >
            <div className="relative isolate flex h-full flex-col overflow-hidden rounded-3xl border bg-background text-foreground">
                <DotGrid className="-z-10 [mask-image:radial-gradient(ellipse_at_center,#000_20%,transparent_75%)]" />
                <div
                    aria-hidden
                    className="pointer-events-none absolute top-1/3 left-1/2 -z-10 size-[560px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-[radial-gradient(closest-side,rgb(255_255_255/0.08),transparent)] blur-2xl"
                />

                <motion.div
                    className="px-10 pt-12 xl:px-14"
                    initial={{ opacity: 0, y: 16 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ duration: 0.7, delay: 0.1, ease }}
                >
                    <span className="inline-flex items-center gap-2 rounded-full border bg-card/60 py-1 ps-1 pe-3 text-xs font-medium backdrop-blur">
                        <span className="rounded-full bg-foreground px-2 py-0.5 text-[11px] text-background">
                            {t('New')}
                        </span>
                        {t('Connect Gmail, Calendar and Sheets in one click')}
                    </span>
                    <p className="mt-5 max-w-md text-[32px] leading-10 font-semibold tracking-[-0.025em]">
                        {t(
                            'One tap shares who you are. Every :word lands here.',
                            {
                                word: (
                                    <RotatingText
                                        words={rotatingWords.map((word) =>
                                            t(word),
                                        )}
                                        className="text-muted-foreground"
                                    />
                                ),
                            },
                        )}
                    </p>
                </motion.div>

                <div className="flex min-h-0 flex-1 items-center justify-center px-10">
                    <div className="w-[min(100%,440px,50vh)]">
                        <HeroVisual />
                    </div>
                </div>

                <Marquee duration={32} className="border-t py-4">
                    {highlights.map(({ icon: Icon, text }) => (
                        <span
                            key={text}
                            className="mx-2 inline-flex shrink-0 items-center gap-2 rounded-full border bg-card/60 px-3.5 py-1.5 text-[13px] whitespace-nowrap text-muted-foreground"
                        >
                            <Icon className="size-3.5" aria-hidden />
                            {t(text)}
                        </span>
                    ))}
                </Marquee>
            </div>
        </aside>
    );
}

/**
 * The main button of a sign-in form: full width, with a spinner while it
 * works, an arrow that nudges forward and a light sweeping across on hover.
 */
export function AuthSubmit({
    processing,
    children,
    className,
    disabled,
    ...props
}: ComponentProps<typeof Button> & {
    processing: boolean;
}) {
    return (
        <Button
            type="submit"
            size="lg"
            {...props}
            disabled={processing || disabled}
            className={cn(
                'group relative h-11 w-full overflow-hidden rounded-xl text-[15px]',
                className,
            )}
        >
            <span
                aria-hidden
                className="pointer-events-none absolute inset-y-0 -left-1/2 w-1/2 -skew-x-12 bg-linear-to-r from-transparent via-primary-foreground/20 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-[320%] motion-reduce:hidden"
            />
            {processing && <Spinner />}
            {children}
            {!processing && (
                <ArrowRight
                    className="transition-transform duration-300 group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5"
                    aria-hidden
                />
            )}
        </Button>
    );
}

/** The quiet link style used across the sign-in screens. */
export const authLinkClass =
    'font-medium text-foreground underline decoration-strong underline-offset-4 transition-colors hover:decoration-foreground';
