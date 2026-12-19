import { Head, Link, router } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    AlertTriangle,
    ArrowDown,
    ArrowDownRight,
    ArrowUp,
    ArrowUpDown,
    ArrowUpRight,
    Check,
    Circle,
    Clock3,
    Dot,
    RotateCw,
    Search,
    X,
} from 'lucide-react';
import { motion } from 'motion/react';
import { useEffect, useId, useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import { CountUp } from '@/components/motion/count-up';
import { SpotlightCard } from '@/components/motion/spotlight-card';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import { TableCell, TableHead, TableRow } from '@/components/ui/table';
import { useInitials } from '@/hooks/use-initials';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Option, Paginated } from '@/types';

/*
 * The admin UI kit. Every piece here is built from the design tokens in
 * app.css (bg-card, text-muted-foreground, bg-primary, bg-muted…),
 * never raw colours, so it is right in both themes without dark: variants.
 */

/**
 * Translate a label that may be plain text or already-built markup. Text
 * passed in as English is looked up; anything else is drawn as given.
 */
function translated(node: ReactNode): ReactNode {
    return typeof node === 'string' ? t(node) : node;
}

/**
 * The frame every admin screen sits in: a document title, a roomy padded
 * column, and flash messages surfaced as toasts rather than inline banners.
 */
export function AdminPage({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    useEffect(
        () =>
            router.on('success', (event) => {
                const flash = event.detail.page.props.flash as
                    | { status?: string | null; error?: string | null }
                    | undefined;

                if (flash?.status) {
                    toast.success(flash.status);
                }

                if (flash?.error) {
                    toast.error(flash.error);
                }
            }),
        [],
    );

    return (
        <>
            <Head title={t(title)} />
            <motion.div
                initial={{ opacity: 0, y: 8 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.35, ease: [0.22, 1, 0.36, 1] }}
                className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 px-4 py-6 sm:px-6 lg:gap-8 lg:px-10 lg:py-10"
            >
                {children}
            </motion.div>
        </>
    );
}

/**
 * Title, one line of context, and the screen's primary actions. The icon
 * prop is still accepted from every page but no longer drawn: the title
 * carries the page on its own.
 */
export function PageHeader({
    title,
    description,
    actions,
    meta,
}: {
    title: ReactNode;
    description?: ReactNode;
    icon?: LucideIcon;
    actions?: ReactNode;
    meta?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
            <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2.5">
                    <h1 className="truncate text-[28px] leading-9 font-semibold tracking-[-0.02em] text-foreground">
                        {translated(title)}
                    </h1>
                    {meta}
                </div>
                {description && (
                    <p className="mt-1 text-sm text-muted-foreground">
                        {translated(description)}
                    </p>
                )}
            </div>
            {actions && (
                <div className="flex flex-wrap items-center gap-2">
                    {actions}
                </div>
            )}
        </div>
    );
}

/** A bordered, raised surface with an optional titled header row. */
export function Panel({
    title,
    description,
    action,
    children,
    className,
    flush = false,
}: {
    title?: ReactNode;
    description?: ReactNode;
    action?: ReactNode;
    children: ReactNode;
    className?: string;
    /** Drop the body padding, for tables and lists that run edge to edge. */
    flush?: boolean;
}) {
    return (
        <section
            className={cn(
                'overflow-hidden rounded-xl border bg-card text-card-foreground shadow-xs',
                className,
            )}
        >
            {(title || action) && (
                <header className="flex min-h-14 items-center justify-between gap-3 border-b px-5 py-3.5">
                    <div className="min-w-0">
                        {title && (
                            <h2 className="text-sm font-semibold tracking-tight">
                                {translated(title)}
                            </h2>
                        )}
                        {description && (
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {translated(description)}
                            </p>
                        )}
                    </div>
                    {action}
                </header>
            )}
            <div className={cn(!flush && 'p-5')}>{children}</div>
        </section>
    );
}

/** One headline number with what it means and, optionally, its direction. */
export function StatCard({
    label,
    value,
    icon: Icon,
    hint,
    change,
    href,
}: {
    label: string;
    value: ReactNode;
    icon: LucideIcon;
    hint?: ReactNode;
    change?: number | null;
    href?: string;
}) {
    const body = (
        <>
            <div className="flex items-start justify-between gap-3">
                <span className="text-[13px] font-medium text-muted-foreground">
                    {t(label)}
                </span>
                <Icon
                    className="size-[18px] shrink-0 text-muted-foreground"
                    strokeWidth={1.75}
                    aria-hidden
                />
            </div>
            <div className="mt-auto pt-6 text-[28px] leading-none font-semibold tracking-[-0.02em] text-foreground tabular-nums">
                {typeof value === 'number' || typeof value === 'string' ? (
                    <CountUp value={value} />
                ) : (
                    value
                )}
            </div>
            <div className="mt-2.5 flex min-h-4 items-center gap-2 text-xs text-muted-foreground">
                {change !== undefined && change !== null && (
                    <span
                        className={cn(
                            'inline-flex items-center gap-0.5 rounded-md border px-1.5 py-px font-medium text-foreground tabular-nums',
                            change < 0 && 'border-dashed',
                        )}
                    >
                        {change >= 0 ? (
                            <ArrowUpRight className="size-3" aria-hidden />
                        ) : (
                            <ArrowDownRight className="size-3" aria-hidden />
                        )}
                        <span className="sr-only">
                            {change >= 0 ? t('Up') : t('Down')}
                        </span>
                        {Math.abs(change)}%
                    </span>
                )}
                {translated(hint)}
            </div>
        </>
    );

    const className =
        'flex h-full flex-col rounded-xl p-5 shadow-xs transition-[border-color,box-shadow,translate] duration-200';

    return href ? (
        <SpotlightCard className="h-full rounded-xl transition-[translate,box-shadow] duration-200 hover:-translate-y-0.5 hover:shadow-sm">
            <Link href={href} className={cn(className, 'shadow-none')} prefetch>
                {body}
            </Link>
        </SpotlightCard>
    ) : (
        <SpotlightCard className="h-full rounded-xl">
            <div className={cn(className, 'shadow-none')}>{body}</div>
        </SpotlightCard>
    );
}

export type Tone = 'success' | 'warning' | 'danger' | 'neutral' | 'info';

/*
 * Status colour by priority, always with an icon so it never rests on hue:
 *   danger   red, with a cross (blocked, failed, errors)
 *   warning  amber, with a clock (pending)
 *   info     blue, with a dot
 *   success  green, with a check
 *   neutral  muted, with a hollow circle
 */
const tones: Record<Tone, string> = {
    success: 'border-success/25 bg-success-soft text-success',
    info: 'border-info/25 bg-info-soft text-info',
    warning: 'border-warning/30 bg-warning-soft text-warning',
    danger: 'border-danger/30 bg-danger-soft text-danger',
    neutral: 'border-transparent bg-muted text-muted-foreground',
};

const toneIcons: Record<Tone, LucideIcon> = {
    success: Check,
    info: Dot,
    warning: Clock3,
    danger: X,
    neutral: Circle,
};

/** A state in words with a shape and an icon: never colour alone. */
export function StatusBadge({
    tone,
    children,
}: {
    tone: Tone;
    children: ReactNode;
}) {
    const Icon = toneIcons[tone];

    return (
        <span
            className={cn(
                'inline-flex h-5.5 items-center gap-1 rounded-full border px-2 text-xs font-medium whitespace-nowrap',
                tones[tone],
            )}
        >
            <Icon
                className={cn(
                    'shrink-0',
                    tone === 'info' ? '-mx-1 size-4' : 'size-3',
                    tone === 'neutral' && 'size-2.5',
                )}
                strokeWidth={tone === 'info' ? 4 : 2.5}
                aria-hidden
            />
            {translated(children)}
        </span>
    );
}

/** The tone each card status wears, everywhere it appears. */
export const cardTone: Record<string, Tone> = {
    pending: 'warning',
    active: 'success',
    blocked: 'danger',
};

/** The kinds of card the platform issues. */
export const cardTypes: Option[] = [
    { value: 'solo', label: 'Solo' },
    { value: 'company', label: 'Business' },
    { value: 'employee', label: 'Employee' },
    { value: 'souvenir', label: 'Souvenir' },
    { value: 'google_review', label: 'Google review' },
];

/** A card type's name in the interface language. Call it while rendering. */
export const cardTypeLabel = (type: string): string => {
    const label = cardTypes.find((option) => option.value === type)?.label;

    return label ? t(label) : type;
};

/** Initials in a circle, or the picture when there is one. */
export function PersonAvatar({
    name,
    src,
    className,
}: {
    name: string;
    src?: string | null;
    className?: string;
}) {
    const getInitials = useInitials();

    return (
        <Avatar className={cn('size-9', className)}>
            {src && <AvatarImage src={src} alt={name} />}
            <AvatarFallback className="border bg-muted text-xs font-semibold text-foreground">
                {getInitials(name)}
            </AvatarFallback>
        </Avatar>
    );
}

/** A segmented control with a count on each, for switching between subsets. */
export function FilterTabs<K extends string | null>({
    tabs,
    active,
    onChange,
}: {
    tabs: { key: K; label: string; count?: number }[];
    active: K;
    onChange: (key: K) => void;
}) {
    const pill = useId();

    return (
        <div
            className="inline-flex flex-wrap items-center gap-1 rounded-lg border bg-muted/60 p-1"
            role="group"
            aria-label={t('Filter')}
        >
            {tabs.map((tab) => {
                const isActive = active === tab.key;

                return (
                    <button
                        key={tab.label}
                        type="button"
                        onClick={() => onChange(tab.key)}
                        aria-pressed={isActive}
                        className={cn(
                            'relative inline-flex h-8 items-center gap-1.5 rounded-md px-3 text-[13px] font-medium transition-colors duration-150',
                            isActive
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {isActive && (
                            <motion.span
                                layoutId={pill}
                                aria-hidden
                                className="absolute inset-0 -z-0 rounded-md bg-card shadow-xs ring-1 ring-border"
                                transition={{
                                    type: 'spring',
                                    stiffness: 420,
                                    damping: 34,
                                }}
                            />
                        )}
                        <span className="relative">{t(tab.label)}</span>
                        {tab.count !== undefined && (
                            <span
                                className={cn(
                                    'relative rounded-full px-1.5 text-xs tabular-nums',
                                    isActive
                                        ? 'bg-foreground text-background'
                                        : 'bg-background text-muted-foreground ring-1 ring-border',
                                )}
                            >
                                {tab.count}
                            </span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}

/** A search box that submits on Enter. */
export function SearchBox({
    initial,
    placeholder,
    onSearch,
}: {
    initial: string;
    placeholder: string;
    onSearch: (value: string) => void;
}) {
    const [value, setValue] = useState(initial);

    return (
        <form
            role="search"
            onSubmit={(event) => {
                event.preventDefault();
                onSearch(value);
            }}
            className="relative w-full sm:ms-auto sm:w-72"
        >
            <Search
                className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden
            />
            <Input
                type="search"
                value={value}
                onChange={(event) => setValue(event.target.value)}
                placeholder={t(placeholder)}
                aria-label={t(placeholder)}
                className="bg-card ps-9"
            />
        </form>
    );
}

/** What to show where a list would be, when there is nothing in it. */
export function EmptyState({
    icon: Icon,
    title,
    description,
    action,
}: {
    icon: LucideIcon;
    title: string;
    description?: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center justify-center px-6 py-10 text-center">
            <div
                className="flex size-10 items-center justify-center rounded-lg border bg-card shadow-xs"
                aria-hidden
            >
                <Icon
                    className="size-[18px] text-muted-foreground"
                    strokeWidth={1.75}
                />
            </div>
            <p className="mt-3 text-sm font-medium">{t(title)}</p>
            {description && (
                <p className="mt-0.5 max-w-sm text-[13px] text-muted-foreground">
                    {t(description)}
                </p>
            )}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}

/** What to show when a list could not be loaded, with a way to try again. */
export function ErrorState({
    title = 'This list could not be loaded',
    description = 'Check your connection and try again.',
    onRetry,
}: {
    title?: string;
    description?: string;
    onRetry?: () => void;
}) {
    return (
        <div
            className="flex flex-col items-center justify-center px-6 py-10 text-center"
            role="alert"
        >
            <div
                className="flex size-10 items-center justify-center rounded-lg border border-danger/30 bg-danger-soft text-danger"
                aria-hidden
            >
                <AlertTriangle className="size-[18px]" strokeWidth={1.75} />
            </div>
            <p className="mt-3 text-sm font-semibold">{t(title)}</p>
            <p className="mt-0.5 max-w-sm text-[13px] text-muted-foreground">
                {t(description)}
            </p>
            {onRetry && (
                <Button
                    variant="outline"
                    size="sm"
                    className="mt-4"
                    onClick={onRetry}
                >
                    <RotateCw className="size-3.5" />
                    {t('Try again')}
                </Button>
            )}
        </div>
    );
}

/**
 * Whether a list on this screen is reloading (a filter, search, sort or page
 * change), and whether the last reload failed. Visits that leave the page,
 * like opening a row, do not count, so the table never flickers to a
 * skeleton on the way out.
 */
export function useListState(): {
    loading: boolean;
    failed: boolean;
    retry: () => void;
} {
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        const samePage = (url: URL) =>
            url.pathname === window.location.pathname;

        const offStart = router.on('start', (event) => {
            if (
                event.detail.visit.method === 'get' &&
                samePage(event.detail.visit.url)
            ) {
                setLoading(true);
                setFailed(false);
            }
        });
        const offFinish = router.on('finish', () => setLoading(false));
        const offNetwork = router.on('networkError', () => setFailed(true));
        const offHttp = router.on('httpException', () => setFailed(true));

        return () => {
            offStart();
            offFinish();
            offNetwork();
            offHttp();
        };
    }, []);

    return {
        loading,
        failed,
        retry: () => router.reload(),
    };
}

/** Placeholder rows shaped like the table they stand in for. */
export function TableSkeleton({
    rows = 6,
    columns,
}: {
    rows?: number;
    columns: number;
}) {
    return (
        <>
            {Array.from({ length: rows }, (_, row) => (
                <TableRow
                    key={row}
                    className="hover:bg-transparent"
                    aria-hidden
                >
                    {Array.from({ length: columns }, (_, column) => (
                        <TableCell
                            key={column}
                            className={column === 0 ? 'ps-5' : undefined}
                        >
                            {column === 0 ? (
                                <div className="flex items-center gap-3">
                                    <Skeleton className="size-9 rounded-full" />
                                    <div className="space-y-1.5">
                                        <Skeleton className="h-3.5 w-32" />
                                        <Skeleton className="h-3 w-44" />
                                    </div>
                                </div>
                            ) : (
                                <Skeleton className="h-3.5 w-16" />
                            )}
                        </TableCell>
                    ))}
                </TableRow>
            ))}
        </>
    );
}

export type SortState = { sort: string | null; direction: 'asc' | 'desc' };

/**
 * A column heading that sorts the list. The server does the sorting, so it
 * covers every page, not just the rows on screen; aria-sort tells assistive
 * tech which way the column runs.
 */
export function SortableHead({
    column,
    label,
    state,
    onSort,
    className,
    align = 'left',
}: {
    column: string;
    label: string;
    state: SortState;
    onSort: (next: SortState) => void;
    className?: string;
    align?: 'left' | 'right';
}) {
    const active = state.sort === column;
    const Icon = !active
        ? ArrowUpDown
        : state.direction === 'asc'
          ? ArrowUp
          : ArrowDown;

    return (
        <TableHead
            className={className}
            aria-sort={
                active
                    ? state.direction === 'asc'
                        ? 'ascending'
                        : 'descending'
                    : 'none'
            }
        >
            <button
                type="button"
                onClick={() =>
                    onSort({
                        sort: column,
                        direction:
                            active && state.direction === 'asc'
                                ? 'desc'
                                : 'asc',
                    })
                }
                className={cn(
                    '-mx-1.5 inline-flex items-center gap-1 rounded px-1.5 py-1 hover:text-foreground',
                    align === 'right' && 'flex-row-reverse',
                    active && 'text-foreground',
                )}
            >
                {t(label)}
                <Icon
                    className={cn(
                        'size-3.5',
                        active ? 'text-foreground' : 'opacity-40',
                    )}
                    aria-hidden
                />
            </button>
        </TableHead>
    );
}

/** What a paginated list holds, one sentence for one and one for many. */
type PaginationNoun = 'cards' | 'companies' | 'profiles' | 'users';

/*
 * English literals only: the footer translates them as it draws, since the
 * translations may not be loaded yet when this module is.
 */
const totals: Record<PaginationNoun, { one: string; other: string }> = {
    cards: { one: ':count card', other: ':count cards' },
    companies: { one: ':count company', other: ':count companies' },
    profiles: { one: ':count profile', other: ':count profiles' },
    users: { one: ':count user', other: ':count users' },
};

/** The footer under a paginated table. */
export function Pagination<T>({
    page,
    noun,
}: {
    page: Paginated<T>;
    noun: PaginationNoun;
}) {
    if (page.total === 0) {
        return null;
    }

    const count = (
        <span className="font-medium text-foreground tabular-nums">
            {page.total}
        </span>
    );

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 border-t px-5 py-3 text-sm text-muted-foreground">
            <span>
                {t(page.total === 1 ? totals[noun].one : totals[noun].other, {
                    count,
                })}
                {page.last_page > 1 && (
                    <>
                        {' · '}
                        {t('Page :page of :pages', {
                            page: page.current_page,
                            pages: page.last_page,
                        })}
                    </>
                )}
            </span>
            {page.last_page > 1 && (
                <nav
                    className="flex flex-wrap gap-1"
                    aria-label={t('Pagination')}
                >
                    {page.links.map((link, i) => (
                        <Link
                            key={`${link.label}-${i}`}
                            href={link.url ?? '#'}
                            preserveScroll
                            preserveState
                            aria-current={link.active ? 'page' : undefined}
                            aria-disabled={!link.url || undefined}
                            className={cn(
                                'min-w-8 rounded-md border px-2.5 py-1 text-center tabular-nums transition-colors',
                                link.active
                                    ? 'border-foreground bg-foreground font-medium text-background'
                                    : 'bg-card hover:bg-accent hover:text-foreground',
                                !link.url && 'pointer-events-none opacity-40',
                            )}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </nav>
            )}
        </div>
    );
}

/** One labelled fact in a definition list. */
export function Fact({
    label,
    value,
}: {
    label: string;
    value: ReactNode | null | undefined;
}) {
    return (
        <div className="min-w-0">
            <dt className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {t(label)}
            </dt>
            <dd className="mt-1 truncate text-sm font-medium">
                {value ?? <span className="text-muted-foreground">—</span>}
            </dd>
        </div>
    );
}

/** The native select, styled to match the inputs around it. */
export const selectClass =
    'h-10 rounded-lg border border-input bg-card px-3 text-sm text-foreground shadow-xs transition-[border-color,box-shadow] hover:border-strong disabled:cursor-not-allowed disabled:opacity-50';
