import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BarChart3,
    Building2,
    CalendarCheck,
    ChevronDown,
    FileText,
    IdCard,
    Inbox,
    Nfc,
    Plug,
    Sparkles,
    Star,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import {
    AnimatePresence,
    motion,
    useMotionValueEvent,
    useScroll,
    useSpring,
} from 'motion/react';
import type { ReactNode } from 'react';
import { useRef, useState } from 'react';
import AppWordmark from '@/components/app-wordmark';
import { GoogleMark } from '@/components/connectors/google-connect';
import {
    BookingVisual,
    InboxVisual,
    ReviewVisual,
    TapVisual,
} from '@/components/landing/feature-visuals';
import { HeroVisual } from '@/components/landing/hero-visual';
import { LanguageSwitcher } from '@/components/language-switcher';
import { BlurText } from '@/components/motion/blur-text';
import { CountUp } from '@/components/motion/count-up';
import { DotGrid } from '@/components/motion/dot-grid';
import { Magnet } from '@/components/motion/magnet';
import { Marquee } from '@/components/motion/marquee';
import { Reveal, Stagger, StaggerItem } from '@/components/motion/reveal';
import { RotatingText } from '@/components/motion/rotating-text';
import { SpotlightCard } from '@/components/motion/spotlight-card';
import { ThemeToggle } from '@/components/theme-toggle';
import { useAdminSurface } from '@/hooks/use-admin-surface';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { dashboard, login } from '@/routes';
import { accountType } from '@/routes/onboarding';

const nav = [
    { label: 'Features', href: '#features' },
    { label: 'How it works', href: '#how' },
    { label: 'Connectors', href: '#connectors' },
    { label: 'FAQ', href: '#faq' },
];

/** From the categories people pick when they set up a profile. */
const audiences = [
    'Consultants',
    'Real estate agents',
    'Business coaches',
    'Photographers',
    'Clinics',
    'Lawyers',
    'Restaurants & cafés',
    'Fitness trainers',
    'Designers',
    'Accountants',
    'Sales teams',
    'Content creators',
];

const google = [
    'Gmail',
    'Google Calendar',
    'Google Meet',
    'Google Sheets',
    'Google Docs',
    'Google Drive',
    'Google Contacts',
    'Google Tasks',
    'Google Chat',
];

const others = [
    'Slack',
    'Microsoft Teams',
    'Outlook',
    'Zoom',
    'Discord',
    'Zapier',
    'Make',
    'Webhooks',
];

const steps = [
    {
        icon: UserRound,
        title: 'Create your account',
        text: 'Pick a username and whether it’s just you or a company. It takes a couple of minutes.',
    },
    {
        icon: IdCard,
        title: 'Build your profile',
        text: 'Add your photo, contact details and links, then switch on bookings, reviews, posts and polls.',
    },
    {
        icon: Nfc,
        title: 'Activate your card and tap',
        text: 'Claim your Tawasul card. One tap on any phone opens your profile, no app needed.',
    },
];

const faqs = [
    {
        q: 'Do the people I meet need an app?',
        a: 'No. Tapping your card opens your profile as a normal web page in their phone’s browser.',
    },
    {
        q: 'Can I share my profile without the card?',
        a: 'Yes. Your profile has its own link, so you can send it in a message, an email signature or on social media.',
    },
    {
        q: 'Can I have more than one profile?',
        a: 'Yes. You can keep a personal profile and a company one, and switch between them from your dashboard.',
    },
    {
        q: 'Where do enquiries and bookings go?',
        a: 'Into your Tawasul inbox. You can also send them on to Gmail, Google Calendar, Sheets, Slack, Teams and more with connectors.',
    },
    {
        q: 'Can my whole team use it?',
        a: 'Yes. A company account lets you invite your team, so everyone has a card that matches.',
    },
];

export default function Welcome() {
    useAdminSurface();

    const { props } = usePage();
    const user = props.auth.user;
    const start = user ? dashboard() : accountType();
    const startLabel = user ? t('Go to dashboard') : t('Get started');

    const headlineEndings = [
        t('books meetings.'),
        t('collects reviews.'),
        t('captures leads.'),
        t('shares your story.'),
    ];
    // These lines never wrap, so a language with longer phrases (German) gets
    // a smaller headline instead of one that runs off the screen.
    const longHeadline = headlineEndings.some((line) => line.length > 19);

    return (
        <>
            <Head title={t('Your business card, one tap away')} />

            <div className="min-h-svh overflow-x-clip bg-background text-foreground">
                <SiteHeader signedIn={!!user} />

                <main>
                    {/* Hero */}
                    <section className="relative isolate px-5 pt-32 pb-20 sm:px-8 lg:pt-40 lg:pb-28">
                        <DotGrid />
                        <div className="mx-auto grid max-w-6xl grid-cols-1 items-center gap-14 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)] lg:gap-10">
                            <div className="text-center lg:text-start">
                                <motion.a
                                    href="#connectors"
                                    initial={{ opacity: 0, y: 10 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    transition={{ duration: 0.6 }}
                                    className="group inline-flex items-center gap-2 rounded-full border bg-card/70 py-1 ps-1 pe-3 text-xs font-medium shadow-xs transition-colors hover:border-strong pointer-fine:backdrop-blur"
                                >
                                    <span className="rounded-full bg-foreground px-2 py-0.5 text-[11px] text-background">
                                        {t('New')}
                                    </span>
                                    {t(
                                        'Connect Gmail, Calendar and Sheets in one click',
                                    )}
                                    <ArrowRight className="size-3 transition-transform group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5" />
                                </motion.a>

                                <h1
                                    className={cn(
                                        'mt-6 leading-[1.05] font-semibold tracking-[-0.035em] text-balance',
                                        longHeadline
                                            ? 'text-[min(7.6vw,2.6rem)] sm:text-5xl lg:text-[min(3.9vw,3.1rem)]'
                                            : 'text-[min(10.6vw,2.6rem)] sm:text-6xl lg:text-[min(5.4vw,4.2rem)]',
                                    )}
                                >
                                    <BlurText
                                        text={t('The business card that')}
                                    />
                                    <br />
                                    <RotatingText
                                        className="text-muted-foreground"
                                        words={headlineEndings}
                                    />
                                </h1>

                                <motion.p
                                    initial={{ opacity: 0, y: 12 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    transition={{ duration: 0.7, delay: 0.5 }}
                                    className="mx-auto mt-6 max-w-xl text-base leading-relaxed text-pretty text-muted-foreground sm:text-lg lg:mx-0"
                                >
                                    {t(
                                        'Tap a Tawasul card on any phone and your profile opens: contact details, a booking page, your posts and a review link. Every enquiry lands in one inbox.',
                                    )}
                                </motion.p>

                                <motion.div
                                    initial={{ opacity: 0, y: 12 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    transition={{ duration: 0.7, delay: 0.65 }}
                                    className="mt-9 flex flex-col items-center gap-3 sm:flex-row sm:justify-center lg:justify-start"
                                >
                                    <Magnet>
                                        <Link
                                            href={start}
                                            className="group inline-flex h-12 items-center gap-2 rounded-full bg-foreground px-7 text-[15px] font-medium text-background shadow-lg transition-shadow hover:shadow-xl"
                                        >
                                            {startLabel}
                                            <ArrowRight className="size-4 transition-transform group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5" />
                                        </Link>
                                    </Magnet>
                                    <a
                                        href="#how"
                                        className="inline-flex h-12 items-center rounded-full border bg-card/70 px-6 text-[15px] font-medium transition-colors hover:border-strong hover:bg-accent pointer-fine:backdrop-blur"
                                    >
                                        {t('See how it works')}
                                    </a>
                                </motion.div>

                                <motion.p
                                    initial={{ opacity: 0 }}
                                    animate={{ opacity: 1 }}
                                    transition={{ duration: 0.8, delay: 0.9 }}
                                    className="mt-6 text-[13px] text-muted-foreground"
                                >
                                    {t(
                                        'Free to start · No app for the people you meet',
                                    )}
                                </motion.p>
                            </div>

                            <HeroVisual />
                        </div>
                    </section>

                    {/* Who it's for */}
                    <section
                        aria-label={t('Who uses Tawasul')}
                        className="border-y bg-muted/30 py-6"
                    >
                        <Marquee duration={45}>
                            {audiences.map((a) => (
                                <span
                                    key={a}
                                    className="flex items-center gap-3 text-sm font-medium whitespace-nowrap text-muted-foreground"
                                >
                                    <Sparkles
                                        className="size-3.5"
                                        strokeWidth={1.75}
                                        aria-hidden
                                    />
                                    {t(a)}
                                </span>
                            ))}
                        </Marquee>
                    </section>

                    {/* Features */}
                    <section
                        id="features"
                        className="scroll-mt-24 px-5 py-24 sm:px-8 lg:py-32"
                    >
                        <div className="mx-auto max-w-6xl">
                            <SectionHeading
                                kicker="Features"
                                title="Everything that happens after “nice to meet you”"
                                text="Your card is the start. Tawasul handles what follows: the follow-up, the meeting, the review."
                            />

                            <Stagger
                                className="mt-14 grid gap-4 md:grid-cols-6"
                                gap={0.08}
                            >
                                <Feature
                                    className="md:col-span-3"
                                    icon={Nfc}
                                    title="Your profile, one tap away"
                                    text="Tap the card or open your link. Visitors save your contact, call, email or visit your site in a single step."
                                    visual={<TapVisual />}
                                />
                                <Feature
                                    className="md:col-span-3"
                                    icon={Inbox}
                                    title="One inbox for every enquiry"
                                    text="Messages from your profile arrive in one place, so nothing gets lost in a pile of DMs."
                                    visual={<InboxVisual />}
                                />
                                <Feature
                                    className="md:col-span-2"
                                    icon={CalendarCheck}
                                    title="Bookings without the back-and-forth"
                                    text="Visitors pick a free slot and you both get it in your calendar."
                                    visual={<BookingVisual />}
                                />
                                <Feature
                                    className="md:col-span-2"
                                    icon={Star}
                                    title="Reviews where they count"
                                    text="A card can send happy customers straight to your Google review page."
                                    visual={<ReviewVisual />}
                                />
                                <Feature
                                    className="md:col-span-2"
                                    icon={FileText}
                                    title="Posts, polls and pages"
                                    text="Keep your profile fresh with updates, quick polls and pages of your own."
                                    visual={
                                        <MiniList
                                            icons={[
                                                FileText,
                                                BarChart3,
                                                IdCard,
                                            ]}
                                        />
                                    }
                                />
                                <Feature
                                    className="md:col-span-6"
                                    icon={Building2}
                                    title="Built for teams, too"
                                    text="A company account lets you invite your team, keep every profile on brand and see enquiries across the business."
                                    wide
                                />
                            </Stagger>
                        </div>
                    </section>

                    {/* Numbers */}
                    <section
                        aria-label={t('Tawasul in numbers')}
                        className="px-5 sm:px-8"
                    >
                        <Stagger
                            className="mx-auto grid max-w-6xl grid-cols-2 divide-x divide-y rounded-2xl border md:grid-cols-4 md:divide-y-0"
                            gap={0.1}
                        >
                            {[
                                {
                                    value: 1,
                                    label: 'tap to share your profile',
                                },
                                { value: 3, label: 'steps to get set up' },
                                {
                                    value: google.length,
                                    label: 'Google apps to connect',
                                },
                                {
                                    value: google.length + others.length,
                                    label: 'tools in all',
                                },
                            ].map((stat) => (
                                <StaggerItem
                                    key={stat.label}
                                    className="px-6 py-8 text-center"
                                >
                                    <CountUp
                                        value={stat.value}
                                        className="block text-4xl font-semibold tracking-tight tabular-nums sm:text-5xl"
                                    />
                                    <span className="mt-2 block text-sm text-muted-foreground">
                                        {t(stat.label)}
                                    </span>
                                </StaggerItem>
                            ))}
                        </Stagger>
                    </section>

                    <HowItWorks />

                    {/* Connectors */}
                    <section
                        id="connectors"
                        className="scroll-mt-24 overflow-hidden py-24 lg:py-32"
                    >
                        <div className="mx-auto max-w-6xl px-5 sm:px-8">
                            <SectionHeading
                                kicker="Connectors"
                                title="Send it where you already work"
                                text="Every enquiry, booking and review can go straight to the tools your team uses. Google apps connect with one sign-in."
                            />
                        </div>
                        <div className="mt-14 space-y-4">
                            <Marquee duration={50}>
                                {google.map((name) => (
                                    <ToolPill key={name} name={name} google />
                                ))}
                            </Marquee>
                            <Marquee duration={50} reverse>
                                {others.map((name) => (
                                    <ToolPill key={name} name={name} />
                                ))}
                            </Marquee>
                        </div>
                    </section>

                    <Faq />

                    {/* Closing call to action */}
                    <section className="px-5 pb-24 sm:px-8">
                        <Reveal className="relative isolate mx-auto max-w-6xl overflow-hidden rounded-3xl border bg-card px-6 py-20 text-center shadow-sm sm:px-12">
                            <DotGrid />
                            <h2 className="mx-auto max-w-2xl text-3xl font-semibold tracking-[-0.03em] text-balance sm:text-5xl">
                                {t('Make your next introduction count')}
                            </h2>
                            <p className="mx-auto mt-4 max-w-md text-muted-foreground">
                                {t(
                                    'Set up your profile today and have it ready for the next handshake.',
                                )}
                            </p>
                            <div className="mt-9 flex justify-center">
                                <Magnet>
                                    <Link
                                        href={start}
                                        className="group inline-flex h-12 items-center gap-2 rounded-full bg-foreground px-7 text-[15px] font-medium text-background shadow-lg transition-shadow hover:shadow-xl"
                                    >
                                        {startLabel}
                                        <ArrowRight className="size-4 transition-transform group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5" />
                                    </Link>
                                </Magnet>
                            </div>
                        </Reveal>
                    </section>
                </main>

                <footer className="border-t px-5 py-10 sm:px-8">
                    <div className="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 text-sm text-muted-foreground sm:flex-row">
                        <AppWordmark className="h-6 dark:brightness-0 dark:invert" />
                        <nav aria-label={t('Footer')} className="flex gap-6">
                            {nav.map((item) => (
                                <a
                                    key={item.href}
                                    href={item.href}
                                    className="hover:text-foreground"
                                >
                                    {t(item.label)}
                                </a>
                            ))}
                        </nav>
                        <span>© {new Date().getFullYear()} Tawasul</span>
                    </div>
                </footer>
            </div>
        </>
    );
}

/** Floats over the page; gains a border and blur once the page scrolls. */
function SiteHeader({ signedIn }: { signedIn: boolean }) {
    const { scrollY } = useScroll();
    const [scrolled, setScrolled] = useState(false);

    useMotionValueEvent(scrollY, 'change', (y) => setScrolled(y > 24));

    return (
        <header className="fixed inset-x-0 top-0 z-50 px-3 pt-3 sm:px-6">
            <motion.div
                initial={{ y: -20, opacity: 0 }}
                animate={{ y: 0, opacity: 1 }}
                transition={{ duration: 0.6 }}
                className={cn(
                    'mx-auto flex h-14 max-w-6xl items-center justify-between rounded-full border px-3 transition-[background-color,border-color,box-shadow] duration-300 sm:px-4',
                    scrolled
                        ? 'border-border bg-background/95 shadow-sm pointer-fine:bg-background/75 pointer-fine:backdrop-blur-xl'
                        : 'border-transparent bg-transparent',
                )}
            >
                <Link href="/" className="flex shrink-0 items-center ps-1">
                    <AppWordmark className="h-6 sm:h-7 dark:brightness-0 dark:invert" />
                </Link>

                <nav
                    aria-label={t('Main')}
                    className="hidden items-center gap-1 lg:flex"
                >
                    {nav.map((item) => (
                        <a
                            key={item.href}
                            href={item.href}
                            className="rounded-full px-3.5 py-2 text-sm text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                        >
                            {t(item.label)}
                        </a>
                    ))}
                </nav>

                <div className="flex shrink-0 items-center gap-1 sm:gap-1.5">
                    <LanguageSwitcher compact />
                    <ThemeToggle />
                    {signedIn ? (
                        <Link
                            href={dashboard()}
                            className="inline-flex h-9 items-center rounded-full bg-foreground px-4 text-sm font-medium text-background"
                        >
                            {t('Dashboard')}
                        </Link>
                    ) : (
                        <>
                            <Link
                                href={login()}
                                className="hidden h-9 items-center rounded-full px-4 text-sm font-medium hover:bg-accent sm:inline-flex"
                            >
                                {t('Log in')}
                            </Link>
                            <Link
                                href={accountType()}
                                className="inline-flex h-9 items-center rounded-full bg-foreground px-3 text-[13px] font-medium whitespace-nowrap text-background sm:px-4 sm:text-sm"
                            >
                                {t('Get started')}
                            </Link>
                        </>
                    )}
                </div>
            </motion.div>
        </header>
    );
}

function SectionHeading({
    kicker,
    title,
    text,
}: {
    kicker: string;
    title: string;
    text: string;
}) {
    return (
        <Reveal className="mx-auto max-w-2xl text-center">
            <p className="text-xs font-medium tracking-[0.14em] text-muted-foreground uppercase">
                {t(kicker)}
            </p>
            <h2 className="mt-3 text-3xl font-semibold tracking-[-0.03em] text-balance sm:text-[2.75rem] sm:leading-[1.1]">
                {t(title)}
            </h2>
            <p className="mt-4 text-pretty text-muted-foreground sm:text-lg">
                {t(text)}
            </p>
        </Reveal>
    );
}

function Feature({
    className,
    icon: Icon,
    title,
    text,
    visual,
    wide = false,
}: {
    className?: string;
    icon: LucideIcon;
    title: string;
    text: string;
    visual?: ReactNode;
    wide?: boolean;
}) {
    return (
        <StaggerItem className={className}>
            <SpotlightCard
                className={cn(
                    'flex h-full flex-col p-6 sm:p-7',
                    wide && 'md:flex-row md:items-center md:gap-10',
                )}
            >
                {visual && <div className="mb-6">{visual}</div>}
                <div
                    className={cn(
                        wide && 'md:flex md:flex-1 md:items-center md:gap-6',
                    )}
                >
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-background">
                        <Icon
                            className="size-[18px]"
                            strokeWidth={1.75}
                            aria-hidden
                        />
                    </span>
                    <div className={cn('mt-4', wide && 'md:mt-0')}>
                        <h3 className="font-semibold tracking-tight">
                            {t(title)}
                        </h3>
                        <p className="mt-1.5 text-sm leading-relaxed text-muted-foreground">
                            {t(text)}
                        </p>
                    </div>
                </div>
                {wide && (
                    <div aria-hidden className="mt-6 flex -space-x-2 md:mt-0">
                        {['LH', 'OK', 'SM', 'YA', 'HR'].map((initials, i) => (
                            <motion.span
                                key={initials}
                                initial={{ opacity: 0, x: -8 }}
                                whileInView={{ opacity: 1, x: 0 }}
                                viewport={{ once: true }}
                                transition={{ delay: 0.2 + i * 0.08 }}
                                className="flex size-10 items-center justify-center rounded-full border-2 border-card bg-muted text-xs font-semibold"
                            >
                                {initials}
                            </motion.span>
                        ))}
                    </div>
                )}
            </SpotlightCard>
        </StaggerItem>
    );
}

/** Three content rows that shimmer in, for "posts, polls and pages". */
function MiniList({ icons }: { icons: LucideIcon[] }) {
    return (
        <div aria-hidden className="flex h-40 flex-col justify-center gap-2">
            {icons.map((Icon, i) => (
                <motion.div
                    key={i}
                    initial={{ opacity: 0, x: 16 }}
                    whileInView={{ opacity: 1, x: 0 }}
                    viewport={{ once: true }}
                    transition={{ delay: 0.15 + i * 0.12, duration: 0.5 }}
                    className="flex items-center gap-2.5 rounded-xl border bg-background px-3 py-2.5"
                >
                    <Icon className="size-3.5 shrink-0" strokeWidth={1.75} />
                    <span
                        className="h-1.5 flex-1 rounded-full bg-muted"
                        style={{ maxWidth: `${80 - i * 18}%` }}
                    />
                </motion.div>
            ))}
        </div>
    );
}

function ToolPill({
    name,
    google: isGoogle = false,
}: {
    name: string;
    google?: boolean;
}) {
    return (
        <span className="flex h-11 items-center gap-2.5 rounded-full border bg-card px-5 text-sm font-medium whitespace-nowrap shadow-xs">
            {isGoogle ? (
                <GoogleMark className="size-4" aria-hidden />
            ) : (
                <Plug
                    className="size-4 text-muted-foreground"
                    strokeWidth={1.75}
                    aria-hidden
                />
            )}
            {name}
        </span>
    );
}

/** Three steps joined by a line that fills in as you scroll past. */
function HowItWorks() {
    const ref = useRef<HTMLOListElement>(null);
    const { scrollYProgress } = useScroll({
        target: ref,
        offset: ['start 75%', 'end 55%'],
    });
    const fill = useSpring(scrollYProgress, { stiffness: 120, damping: 30 });

    return (
        <section id="how" className="scroll-mt-24 px-5 py-24 sm:px-8 lg:py-32">
            <div className="mx-auto max-w-6xl">
                <SectionHeading
                    kicker="How it works"
                    title="Ready before your next meeting"
                    text="Three steps from sign-up to your first tap."
                />

                <ol ref={ref} className="relative mx-auto mt-16 max-w-2xl">
                    <div
                        aria-hidden
                        className="absolute start-[19px] top-2 bottom-2 w-px bg-border"
                    >
                        <motion.div
                            className="h-full w-full origin-top bg-foreground"
                            style={{ scaleY: fill }}
                        />
                    </div>
                    {steps.map((step, i) => (
                        <Reveal
                            as="li"
                            key={step.title}
                            delay={i * 0.05}
                            className="relative flex gap-6 pb-12 last:pb-0"
                        >
                            <span className="relative z-10 flex size-10 shrink-0 items-center justify-center rounded-full border bg-background shadow-xs">
                                <step.icon
                                    className="size-[18px]"
                                    strokeWidth={1.75}
                                    aria-hidden
                                />
                            </span>
                            <div className="pt-1.5">
                                <p className="text-xs font-medium text-muted-foreground tabular-nums">
                                    {t('Step :number', { number: i + 1 })}
                                </p>
                                <h3 className="mt-1 text-lg font-semibold tracking-tight">
                                    {t(step.title)}
                                </h3>
                                <p className="mt-1.5 leading-relaxed text-muted-foreground">
                                    {t(step.text)}
                                </p>
                            </div>
                        </Reveal>
                    ))}
                </ol>
            </div>
        </section>
    );
}

function Faq() {
    const [open, setOpen] = useState<number | null>(0);

    return (
        <section id="faq" className="scroll-mt-24 px-5 pb-24 sm:px-8 lg:pb-32">
            <div className="mx-auto max-w-3xl">
                <SectionHeading
                    kicker="FAQ"
                    title="Questions, answered"
                    text="The things people ask before they order their first card."
                />
                <Stagger
                    as="ul"
                    className="mt-12 divide-y rounded-2xl border bg-card"
                >
                    {faqs.map((item, i) => {
                        const isOpen = open === i;

                        return (
                            <StaggerItem as="li" key={item.q}>
                                <h3>
                                    <button
                                        type="button"
                                        id={`faq-q-${i}`}
                                        aria-expanded={isOpen}
                                        aria-controls={`faq-a-${i}`}
                                        onClick={() =>
                                            setOpen(isOpen ? null : i)
                                        }
                                        className="flex w-full items-center justify-between gap-4 px-6 py-5 text-start font-medium"
                                    >
                                        {t(item.q)}
                                        <motion.span
                                            animate={{
                                                rotate: isOpen ? 180 : 0,
                                            }}
                                            transition={{ duration: 0.25 }}
                                        >
                                            <ChevronDown
                                                className="size-4 text-muted-foreground"
                                                aria-hidden
                                            />
                                        </motion.span>
                                    </button>
                                </h3>
                                <AnimatePresence initial={false}>
                                    {isOpen && (
                                        <motion.div
                                            id={`faq-a-${i}`}
                                            role="region"
                                            aria-labelledby={`faq-q-${i}`}
                                            initial={{ height: 0, opacity: 0 }}
                                            animate={{
                                                height: 'auto',
                                                opacity: 1,
                                            }}
                                            exit={{ height: 0, opacity: 0 }}
                                            transition={{
                                                duration: 0.3,
                                                ease: [0.22, 1, 0.36, 1],
                                            }}
                                            className="overflow-hidden"
                                        >
                                            <p className="px-6 pb-5 leading-relaxed text-muted-foreground">
                                                {t(item.a)}
                                            </p>
                                        </motion.div>
                                    )}
                                </AnimatePresence>
                            </StaggerItem>
                        );
                    })}
                </Stagger>
            </div>
        </section>
    );
}
