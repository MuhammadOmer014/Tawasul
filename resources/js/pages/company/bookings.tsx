import { Head, router, usePage } from '@inertiajs/react';
import {
    BellRing,
    CalendarCheck,
    CalendarClock,
    CalendarPlus,
    Check,
    CheckCheck,
    Hourglass,
    Mail,
    MoreHorizontal,
    Phone,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import CompanyHeader from '@/components/company/company-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index, remind, update } from '@/routes/company/bookings';

type View = 'upcoming' | 'pending' | 'today' | 'past' | 'all';

type TeamBooking = {
    id: number;
    date: string;
    time: string;
    isPast: boolean;
    status: string;
    name: string | null;
    email: string | null;
    phone: string | null;
    service: string | null;
    member: {
        id: number;
        name: string;
        title: string | null;
        avatarUrl: string | null;
        avatarBackground: string | null;
        department: string | null;
    };
    googleCalendarUrl: string;
};

type Props = {
    company: { name: string; logoUrl: string | null };
    filters: { view: View; profile: number | null; department: number | null };
    stats: { today: number; pending: number; week: number };
    appointments: TeamBooking[];
    people: { id: number; name: string }[];
    departments: { id: number; name: string }[];
};

const VIEWS: { key: View; label: string }[] = [
    { key: 'upcoming', label: 'Upcoming' },
    { key: 'pending', label: 'Awaiting confirmation' },
    { key: 'today', label: 'Today' },
    { key: 'past', label: 'Past' },
    { key: 'all', label: 'All' },
];

const tone: Record<string, string> = {
    pending: 'bg-warning-soft text-warning',
    confirmed: 'bg-success-soft text-success',
    cancelled: 'bg-danger-soft text-danger',
    completed: 'bg-muted text-muted-foreground',
};

const STATUS_LABELS: Record<string, string> = {
    pending: 'Awaiting confirmation',
    confirmed: 'Confirmed',
    cancelled: 'Cancelled',
    completed: 'Completed',
};

const selectClasses =
    'h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

function setStatus(id: number, status: string): void {
    router.patch(update.url(id), { status }, { preserveScroll: true });
}

function Stat({
    icon: Icon,
    label,
    value,
    onClick,
}: {
    icon: LucideIcon;
    label: string;
    value: number;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className="flex items-center gap-3 rounded-2xl border bg-card p-4 text-start shadow-xs transition-colors hover:bg-accent/50"
        >
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted">
                <Icon className="size-5 text-muted-foreground" aria-hidden />
            </span>
            <span>
                <span className="block text-2xl font-semibold tabular-nums">
                    {value}
                </span>
                <span className="block text-sm text-muted-foreground">
                    {label}
                </span>
            </span>
        </button>
    );
}

export default function TeamBookings({
    company,
    filters,
    stats,
    appointments,
    people,
    departments,
}: Props) {
    const { props } = usePage();
    const flash = props.flash as {
        status?: string | null;
        error?: string | null;
    };

    const visit = (changes: Partial<Props['filters']>) => {
        const next = { ...filters, ...changes };

        router.get(
            index.url({
                query: {
                    view: next.view === 'upcoming' ? undefined : next.view,
                    profile: next.profile ?? undefined,
                    department: next.department ?? undefined,
                },
            }),
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    return (
        <>
            <Head title={t('Team bookings')} />

            <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <CompanyHeader
                    name={company.name}
                    logoUrl={company.logoUrl}
                    subtitle={t(
                        'Every appointment booked on your team’s cards, in one place.',
                    )}
                    active="bookings"
                />

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-lg border bg-card p-3 text-sm font-medium shadow-xs"
                    >
                        {flash.status}
                    </div>
                )}

                {flash.error && (
                    <div
                        role="alert"
                        className="rounded-lg border border-destructive/40 bg-card p-3 text-sm font-medium text-destructive"
                    >
                        {flash.error}
                    </div>
                )}

                <div className="grid gap-3 sm:grid-cols-3">
                    <Stat
                        icon={CalendarCheck}
                        label={t('Today')}
                        value={stats.today}
                        onClick={() => visit({ view: 'today' })}
                    />
                    <Stat
                        icon={Hourglass}
                        label={t('Awaiting confirmation')}
                        value={stats.pending}
                        onClick={() => visit({ view: 'pending' })}
                    />
                    <Stat
                        icon={CalendarClock}
                        label={t('Next 7 days')}
                        value={stats.week}
                        onClick={() => visit({ view: 'upcoming' })}
                    />
                </div>

                <div className="flex flex-wrap items-center gap-3">
                    <div className="flex flex-wrap gap-1 rounded-lg bg-muted p-1">
                        {VIEWS.map((view) => (
                            <button
                                key={view.key}
                                type="button"
                                aria-pressed={filters.view === view.key}
                                onClick={() => visit({ view: view.key })}
                                className={cn(
                                    'rounded-md px-3 py-1.5 text-sm font-medium transition-colors',
                                    filters.view === view.key
                                        ? 'bg-card shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {t(view.label)}
                            </button>
                        ))}
                    </div>

                    <select
                        aria-label={t('Team member')}
                        value={filters.profile ?? ''}
                        onChange={(event) =>
                            visit({
                                profile: event.target.value
                                    ? Number(event.target.value)
                                    : null,
                            })
                        }
                        className={selectClasses}
                    >
                        <option value="">{t('Everyone')}</option>
                        {people.map((person) => (
                            <option key={person.id} value={person.id}>
                                {person.name}
                            </option>
                        ))}
                    </select>

                    {departments.length > 0 && (
                        <select
                            aria-label={t('Department')}
                            value={filters.department ?? ''}
                            onChange={(event) =>
                                visit({
                                    department: event.target.value
                                        ? Number(event.target.value)
                                        : null,
                                })
                            }
                            className={selectClasses}
                        >
                            <option value="">{t('All departments')}</option>
                            {departments.map((department) => (
                                <option
                                    key={department.id}
                                    value={department.id}
                                >
                                    {department.name}
                                </option>
                            ))}
                        </select>
                    )}
                </div>

                <div className="overflow-hidden rounded-2xl border bg-card shadow-xs">
                    {appointments.length === 0 ? (
                        <p className="p-10 text-center text-sm text-muted-foreground">
                            {t('No bookings here.')}
                        </p>
                    ) : (
                        <ul className="divide-y">
                            {appointments.map((booking) => {
                                const open =
                                    booking.status === 'pending' ||
                                    booking.status === 'confirmed';

                                return (
                                    <li
                                        key={booking.id}
                                        className={cn(
                                            'flex flex-wrap items-center gap-4 p-4',
                                            booking.isPast && 'opacity-60',
                                        )}
                                    >
                                        <div className="w-44 shrink-0">
                                            <p className="text-sm font-medium">
                                                {booking.time}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {booking.date}
                                            </p>
                                        </div>

                                        <div className="flex min-w-48 flex-1 items-center gap-3">
                                            <span
                                                className="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted text-sm font-semibold text-muted-foreground"
                                                style={{
                                                    backgroundColor:
                                                        booking.member
                                                            .avatarBackground ??
                                                        undefined,
                                                }}
                                            >
                                                {booking.member.avatarUrl ? (
                                                    <img
                                                        src={
                                                            booking.member
                                                                .avatarUrl
                                                        }
                                                        alt=""
                                                        className="size-full object-cover"
                                                    />
                                                ) : (
                                                    booking.member.name
                                                        .charAt(0)
                                                        .toUpperCase()
                                                )}
                                            </span>
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-medium">
                                                    {booking.member.name}
                                                </p>
                                                <p className="truncate text-xs text-muted-foreground">
                                                    {[
                                                        booking.member.title,
                                                        booking.member
                                                            .department,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </p>
                                            </div>
                                        </div>

                                        <div className="min-w-48 flex-1">
                                            <p className="text-sm">
                                                {booking.name ?? t('Guest')}
                                                {booking.service && (
                                                    <span className="ms-2 rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground">
                                                        {booking.service}
                                                    </span>
                                                )}
                                            </p>
                                            <p className="flex flex-wrap gap-x-3 text-xs text-muted-foreground">
                                                {booking.email && (
                                                    <a
                                                        href={`mailto:${booking.email}`}
                                                        className="inline-flex items-center gap-1 hover:text-foreground"
                                                    >
                                                        <Mail
                                                            className="size-3"
                                                            aria-hidden
                                                        />
                                                        {booking.email}
                                                    </a>
                                                )}
                                                {booking.phone && (
                                                    <a
                                                        href={`tel:${booking.phone}`}
                                                        className="inline-flex items-center gap-1 hover:text-foreground"
                                                    >
                                                        <Phone
                                                            className="size-3"
                                                            aria-hidden
                                                        />
                                                        {booking.phone}
                                                    </a>
                                                )}
                                            </p>
                                        </div>

                                        <Badge
                                            className={cn(
                                                'shrink-0',
                                                tone[booking.status],
                                            )}
                                        >
                                            {t(
                                                STATUS_LABELS[booking.status] ??
                                                    booking.status,
                                            )}
                                        </Badge>

                                        <div className="flex shrink-0 items-center gap-1">
                                            {booking.status === 'pending' &&
                                                !booking.isPast && (
                                                    <Button
                                                        size="sm"
                                                        onClick={() =>
                                                            setStatus(
                                                                booking.id,
                                                                'confirmed',
                                                            )
                                                        }
                                                    >
                                                        <Check className="size-4" />
                                                        {t('Confirm')}
                                                    </Button>
                                                )}

                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        aria-label={t(
                                                            'Actions for :name',
                                                            {
                                                                name:
                                                                    booking.name ??
                                                                    t('Guest'),
                                                            },
                                                        )}
                                                    >
                                                        <MoreHorizontal className="size-4" />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    <DropdownMenuItem asChild>
                                                        <a
                                                            href={
                                                                booking.googleCalendarUrl
                                                            }
                                                            target="_blank"
                                                            rel="noreferrer"
                                                        >
                                                            <CalendarPlus className="size-4" />
                                                            {t(
                                                                'Add to Google Calendar',
                                                            )}
                                                        </a>
                                                    </DropdownMenuItem>
                                                    {open && (
                                                        <>
                                                            <DropdownMenuSeparator />
                                                            {booking.status ===
                                                                'pending' && (
                                                                <DropdownMenuItem
                                                                    onSelect={() =>
                                                                        setStatus(
                                                                            booking.id,
                                                                            'confirmed',
                                                                        )
                                                                    }
                                                                >
                                                                    <Check className="size-4" />
                                                                    {t(
                                                                        'Confirm',
                                                                    )}
                                                                </DropdownMenuItem>
                                                            )}
                                                            {booking.status ===
                                                                'confirmed' &&
                                                                !booking.isPast &&
                                                                booking.email && (
                                                                    <DropdownMenuItem
                                                                        onSelect={() =>
                                                                            router.post(
                                                                                remind.url(
                                                                                    booking.id,
                                                                                ),
                                                                                {},
                                                                                {
                                                                                    preserveScroll: true,
                                                                                },
                                                                            )
                                                                        }
                                                                    >
                                                                        <BellRing className="size-4" />
                                                                        {t(
                                                                            'Send reminder',
                                                                        )}
                                                                    </DropdownMenuItem>
                                                                )}
                                                            <DropdownMenuItem
                                                                onSelect={() =>
                                                                    setStatus(
                                                                        booking.id,
                                                                        'completed',
                                                                    )
                                                                }
                                                            >
                                                                <CheckCheck className="size-4" />
                                                                {t(
                                                                    'Mark as completed',
                                                                )}
                                                            </DropdownMenuItem>
                                                            <DropdownMenuItem
                                                                variant="destructive"
                                                                onSelect={() => {
                                                                    if (
                                                                        window.confirm(
                                                                            t(
                                                                                'Cancel this booking? The booker is told by email.',
                                                                            ),
                                                                        )
                                                                    ) {
                                                                        setStatus(
                                                                            booking.id,
                                                                            'cancelled',
                                                                        );
                                                                    }
                                                                }}
                                                            >
                                                                <X className="size-4" />
                                                                {t(
                                                                    'Cancel booking',
                                                                )}
                                                            </DropdownMenuItem>
                                                        </>
                                                    )}
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}
