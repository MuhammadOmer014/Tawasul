import { Link, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Bell,
    CalendarDays,
    Check,
    ChevronDown,
    ChevronRight,
    Globe,
    HelpCircle,
    Moon,
    Settings,
    Star,
    Sun,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { chooseLocale } from '@/components/language-switcher';
import SignInSheet from '@/components/public/sign-in-sheet';
import VisitorCard from '@/components/public/visitor-card';
import { useAppearance } from '@/hooks/use-appearance';
import { t } from '@/lib/i18n';
import { profileRoutes } from '@/lib/public-profile-routes';
import type { ProfileKey } from '@/lib/public-profile-routes';
import { cn } from '@/lib/utils';
import type { SocialProvider, Visitor } from '@/types/public-profile';

type Props = {
    profileKey: ProfileKey;
    reviewCount: number;
    onOpenReviews: () => void;
};

/** The version shown at the foot of the tab. */
const version = '1.0.0';

type RowProps = {
    icon: LucideIcon;
    tint: string;
    title: string;
    note?: string;
    trailing?: ReactNode;
    onClick?: () => void;
    href?: string;
};

/**
 * One line of the settings list.
 *
 * Renders as a link or button when there is somewhere to go and as plain
 * markup when the row only holds a control, so nothing announces itself as
 * clickable without being so.
 */
function Row({
    icon: Icon,
    tint,
    title,
    note,
    trailing,
    onClick,
    href,
}: RowProps) {
    const body = (
        <>
            <span
                className={cn(
                    'flex size-10 shrink-0 items-center justify-center rounded-full',
                    tint,
                )}
            >
                <Icon className="size-5" aria-hidden />
            </span>

            <span className="min-w-0 flex-1 text-start">
                <span className="block font-medium">{title}</span>
                {note && (
                    <span className="block text-sm text-muted-foreground">
                        {note}
                    </span>
                )}
            </span>

            {trailing}
        </>
    );

    const shape = 'flex w-full items-center gap-3 border-b p-4 last:border-b-0';
    const hover = 'transition-colors hover:bg-accent/50';

    if (href) {
        return (
            <Link href={href} className={cn(shape, hover)}>
                {body}
            </Link>
        );
    }

    return onClick ? (
        <button type="button" onClick={onClick} className={cn(shape, hover)}>
            {body}
        </button>
    ) : (
        <div className={shape}>{body}</div>
    );
}

/** The chevron that marks a row you can follow. */
function Chevron() {
    return (
        <ChevronRight
            className="size-5 shrink-0 text-muted-foreground"
            aria-hidden
        />
    );
}

/** Marks a row whose screen has not been built yet. */
function Soon() {
    return (
        <span className="shrink-0 rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground">
            {t('Soon')}
        </span>
    );
}

export default function MoreTab({
    profileKey,
    reviewCount,
    onOpenReviews,
}: Props) {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const isDark = resolvedAppearance === 'dark';

    const [signingIn, setSigningIn] = useState(false);
    const [languageOpen, setLanguageOpen] = useState(false);

    const { props } = usePage();
    const visitor = props.visitor as Visitor | null;
    const socialProviders = props.socialProviders as SocialProvider[];
    const { i18n } = props;
    const currentLanguage = i18n.available.find(
        (language) => language.code === i18n.locale,
    );

    return (
        <div className="space-y-4">
            <div className="overflow-hidden rounded-xl bg-card shadow-sm">
                <VisitorCard
                    visitor={visitor}
                    onSignIn={() => setSigningIn(true)}
                    className="border-b p-6"
                />

                <Row
                    icon={Globe}
                    tint="bg-blue-100 text-blue-600 dark:bg-blue-950 dark:text-blue-300"
                    title={t('Language')}
                    note={currentLanguage?.label ?? i18n.locale.toUpperCase()}
                    onClick={() => setLanguageOpen((open) => !open)}
                    trailing={
                        <ChevronDown
                            className={cn(
                                'size-5 shrink-0 text-muted-foreground transition-transform',
                                languageOpen && 'rotate-180',
                            )}
                            aria-hidden
                        />
                    }
                />

                {languageOpen && (
                    <ul className="border-b bg-muted/40 px-4 py-2">
                        {i18n.available.map((language) => (
                            <li key={language.code}>
                                <button
                                    type="button"
                                    lang={language.code}
                                    onClick={() => {
                                        if (language.code !== i18n.locale) {
                                            chooseLocale(language.code);
                                        }
                                    }}
                                    className="flex w-full items-center gap-2 py-2 ps-13 text-start text-sm"
                                >
                                    <span className="min-w-0 flex-1">
                                        {language.label}
                                    </span>
                                    {language.code === i18n.locale && (
                                        <Check
                                            className="size-4 shrink-0"
                                            aria-label={t('Selected')}
                                        />
                                    )}
                                </button>
                            </li>
                        ))}
                    </ul>
                )}

                <Row
                    icon={Bell}
                    tint="bg-amber-100 text-amber-600 dark:bg-amber-950 dark:text-amber-300"
                    title={t('Notifications')}
                    note={t('Manage notification settings')}
                    trailing={
                        <>
                            <Soon />
                            <Chevron />
                        </>
                    }
                />

                <Row
                    icon={isDark ? Moon : Sun}
                    tint="bg-indigo-100 text-indigo-600 dark:bg-indigo-950 dark:text-indigo-300"
                    title={t('Dark Mode')}
                    note={
                        isDark
                            ? t('Currently enabled')
                            : t('Currently disabled')
                    }
                    trailing={
                        <label className="relative inline-flex cursor-pointer items-center">
                            <input
                                type="checkbox"
                                role="switch"
                                checked={isDark}
                                onChange={(event) =>
                                    updateAppearance(
                                        event.target.checked ? 'dark' : 'light',
                                    )
                                }
                                className="peer sr-only"
                            />
                            <span
                                aria-hidden
                                className="relative h-6 w-11 rounded-full bg-input transition-colors peer-checked:bg-primary after:absolute after:start-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-background after:shadow-sm after:transition-transform peer-checked:after:translate-x-5 rtl:peer-checked:after:-translate-x-5"
                            />
                            <span className="sr-only">{t('Dark mode')}</span>
                        </label>
                    }
                />
            </div>

            <div className="overflow-hidden rounded-xl bg-card shadow-sm">
                <Row
                    icon={CalendarDays}
                    tint="bg-blue-100 text-blue-600 dark:bg-blue-950 dark:text-blue-300"
                    title={t('Book an Appointment')}
                    href={profileRoutes(profileKey).book().url}
                    trailing={<Chevron />}
                />

                <Row
                    icon={Star}
                    tint="bg-amber-100 text-amber-600 dark:bg-amber-950 dark:text-amber-300"
                    title={t('Reviews')}
                    note={
                        reviewCount === 0
                            ? t('Be the first to leave one')
                            : t(':count published', { count: reviewCount })
                    }
                    onClick={onOpenReviews}
                    trailing={<Chevron />}
                />

                <Row
                    icon={Settings}
                    tint="bg-muted text-muted-foreground"
                    title={t('Settings')}
                    trailing={
                        <>
                            <Soon />
                            <Chevron />
                        </>
                    }
                />

                <Row
                    icon={BarChart3}
                    tint="bg-violet-100 text-violet-600 dark:bg-violet-950 dark:text-violet-300"
                    title={t('Polls')}
                    href={profileRoutes(profileKey).polls().url}
                    trailing={<Chevron />}
                />

                <Row
                    icon={HelpCircle}
                    tint="bg-violet-100 text-violet-600 dark:bg-violet-950 dark:text-violet-300"
                    title={t('Help & Support')}
                    trailing={
                        <>
                            <Soon />
                            <Chevron />
                        </>
                    }
                />
            </div>

            <p className="text-center text-xs text-muted-foreground">
                {t('App Version :version', { version })}
            </p>

            {signingIn && (
                <SignInSheet
                    providers={socialProviders}
                    message={t(
                        'Sign in to comment, review and keep your details with you',
                    )}
                    onClose={() => setSigningIn(false)}
                />
            )}
        </div>
    );
}
