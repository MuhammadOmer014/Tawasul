import { Link, router, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BarChart3,
    BellOff,
    BellRing,
    CalendarDays,
    Clock,
    Hourglass,
    MailX,
    Check,
    Copy,
    ExternalLink,
    Gauge,
    IdCard,
    LayoutGrid,
    MessageSquare,
    Newspaper,
    Star,
} from 'lucide-react';
import { toast } from 'sonner';
import {
    AdminPage,
    EmptyState,
    PageHeader,
    Panel,
    PersonAvatar,
    StatCard,
    StatusBadge,
} from '@/components/admin/admin-ui';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useClipboard } from '@/hooks/use-clipboard';
import { locale, t } from '@/lib/i18n';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    index as appointmentsIndex,
    remind,
} from '@/routes/owner/appointments';
import { index as inquiriesIndex } from '@/routes/owner/inquiries';
import { index as pollsIndex } from '@/routes/owner/polls';
import { index as postsIndex } from '@/routes/owner/posts';
import {
    edit as editProfile,
    index as profilesIndex,
} from '@/routes/owner/profiles';
import { index as reviewsIndex } from '@/routes/owner/reviews';

type Reminder = {
    /** awaiting: not confirmed yet; scheduled: goes out at `at`; due: goes
     * out on the next run; sent: went out `at`; no_email: nowhere to send. */
    state: 'awaiting' | 'scheduled' | 'due' | 'sent' | 'no_email';
    at: string | null;
};

type UpcomingAppointment = {
    id: number;
    name: string;
    service: string | null;
    day: string;
    dayNumber: number;
    date: string;
    time: string;
    status: string;
    reminder: Reminder;
    profileId: number;
};

type Props = {
    currentProfile: {
        id: number;
        name: string;
        title: string | null;
        avatarUrl: string | null;
        isActive: boolean;
    } | null;
    publicUrl: string | null;
    stats: {
        profiles: number;
        upcomingAppointments: number;
        unreadInquiries: number;
        inquiries: number;
        reviews: number;
        averageRating: number;
        posts: number;
        polls: number;
    };
    upcoming: UpcomingAppointment[];
    remindersSent: number;
    latestInquiries: {
        id: number;
        name: string;
        message: string;
        isUnread: boolean;
        received: string | null;
    }[];
    latestReviews: {
        id: number;
        author: string;
        rating: number;
        comment: string;
        received: string | null;
    }[];
    hasProfiles: boolean;
    isAdmin: boolean;
};

export default function Dashboard({
    currentProfile,
    publicUrl,
    stats,
    upcoming,
    remindersSent,
    latestInquiries,
    latestReviews,
    isAdmin,
}: Props) {
    const [copied, copy] = useClipboard();
    const { auth } = usePage().props;

    return (
        <AdminPage title={t('Dashboard')}>
            <PageHeader
                icon={LayoutGrid}
                title={greeting(auth.user.name.split(' ')[0])}
                description={t(
                    'Here’s what visitors have been doing across your profiles.',
                )}
                actions={
                    isAdmin && (
                        <Button variant="outline" asChild>
                            <Link href={adminDashboard()}>
                                <Gauge className="size-4" />
                                {t('Admin overview')}
                            </Link>
                        </Button>
                    )
                }
            />

            {/* The card as the world sees it, and the link to share it. */}
            <section className="rounded-xl border bg-card p-5 shadow-xs sm:p-6">
                <div className="flex flex-wrap items-center justify-between gap-5">
                    <div className="flex min-w-0 items-center gap-4">
                        {currentProfile ? (
                            <>
                                <PersonAvatar
                                    name={currentProfile.name}
                                    src={currentProfile.avatarUrl}
                                    className="size-12"
                                />
                                <div className="min-w-0">
                                    <p className="text-[11px] font-medium tracking-[0.08em] text-muted-foreground uppercase">
                                        {t('Current profile')}
                                    </p>
                                    <p className="truncate text-base font-semibold tracking-tight">
                                        {currentProfile.name}
                                    </p>
                                    <p className="truncate text-[13px] text-muted-foreground">
                                        {currentProfile.title ??
                                            t('No title yet')}
                                        {!currentProfile.isActive &&
                                            ` · ${t('hidden from visitors')}`}
                                    </p>
                                </div>
                            </>
                        ) : (
                            <>
                                <span
                                    className="flex size-12 shrink-0 items-center justify-center rounded-xl border border-dashed border-strong"
                                    aria-hidden
                                >
                                    <IdCard
                                        className="size-5 text-muted-foreground"
                                        strokeWidth={1.75}
                                    />
                                </span>
                                <div className="min-w-0">
                                    <p className="text-base font-semibold tracking-tight">
                                        {t('No profile yet')}
                                    </p>
                                    <p className="text-[13px] text-muted-foreground">
                                        {t(
                                            'Create one so your card has something to show.',
                                        )}
                                    </p>
                                </div>
                            </>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {publicUrl && (
                            <>
                                <Button
                                    variant="ghost"
                                    onClick={() => copy(publicUrl)}
                                >
                                    {copied ? (
                                        <Check className="size-4" />
                                    ) : (
                                        <Copy className="size-4" />
                                    )}
                                    {copied ? t('Copied') : t('Copy link')}
                                </Button>
                                <Button variant="outline" asChild>
                                    <a
                                        href={publicUrl}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <ExternalLink className="size-4" />
                                        {t('View my card')}
                                    </a>
                                </Button>
                            </>
                        )}
                        <Button
                            variant={currentProfile ? 'outline' : 'default'}
                            asChild
                        >
                            <Link
                                href={
                                    currentProfile
                                        ? editProfile(currentProfile.id)
                                        : profilesIndex()
                                }
                            >
                                <IdCard className="size-4" />
                                {currentProfile
                                    ? t('Edit profile')
                                    : t('Create profile')}
                            </Link>
                        </Button>
                    </div>
                </div>
            </section>

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label={t('Upcoming bookings')}
                    icon={CalendarDays}
                    value={stats.upcomingAppointments}
                    hint={t('Confirmed, still ahead')}
                    href={appointmentsIndex().url}
                />
                <StatCard
                    label={t('Enquiries')}
                    icon={MessageSquare}
                    value={stats.inquiries}
                    hint={t(':count unread', { count: stats.unreadInquiries })}
                    href={inquiriesIndex().url}
                />
                <StatCard
                    label={t('Reviews')}
                    icon={Star}
                    value={stats.reviews}
                    hint={
                        stats.reviews > 0
                            ? t(':rating average rating', {
                                  rating: stats.averageRating.toLocaleString(
                                      locale(),
                                  ),
                              })
                            : t('None yet')
                    }
                    href={reviewsIndex().url}
                />
                <StatCard
                    label={t('Content')}
                    icon={Newspaper}
                    value={stats.posts}
                    hint={t('posts · :polls polls · :profiles profiles', {
                        polls: stats.polls,
                        profiles: stats.profiles,
                    })}
                    href={postsIndex().url}
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <Panel
                    flush
                    title={t('Upcoming appointments & reminders')}
                    action={<ViewAll href={appointmentsIndex().url} />}
                >
                    {upcoming.length === 0 ? (
                        <EmptyState
                            icon={CalendarDays}
                            title={t('Nothing booked yet')}
                            description={t(
                                "Visitors can book a slot from your card's booking page.",
                            )}
                        />
                    ) : (
                        <>
                            <ul className="divide-y">
                                {upcoming.map((appointment) => (
                                    <UpcomingRow
                                        key={appointment.id}
                                        appointment={appointment}
                                    />
                                ))}
                            </ul>
                            <p className="flex items-center gap-2 border-t px-5 py-3 text-xs text-muted-foreground">
                                <BellRing className="size-3.5" aria-hidden />
                                {remindersSent === 1
                                    ? t(
                                          '1 reminder sent in the last 7 days. Bookers are reminded the day before and again within the hour.',
                                      )
                                    : t(
                                          ':count reminders sent in the last 7 days. Bookers are reminded the day before and again within the hour.',
                                          { count: remindersSent },
                                      )}
                            </p>
                        </>
                    )}
                </Panel>

                <Panel
                    flush
                    title={t('Latest enquiries')}
                    action={<ViewAll href={inquiriesIndex().url} />}
                >
                    {latestInquiries.length === 0 ? (
                        <EmptyState
                            icon={MessageSquare}
                            title={t('No enquiries yet')}
                            description={t(
                                'Messages sent from your card land here.',
                            )}
                        />
                    ) : (
                        <ul className="divide-y">
                            {latestInquiries.map((inquiry) => (
                                <li
                                    key={inquiry.id}
                                    className="flex items-start gap-3 px-5 py-3"
                                >
                                    <PersonAvatar name={inquiry.name} />
                                    <div className="min-w-0 flex-1">
                                        <div className="flex items-center justify-between gap-2">
                                            <p className="truncate text-sm font-medium">
                                                {inquiry.name}
                                            </p>
                                            <span className="shrink-0 text-xs text-muted-foreground">
                                                {inquiry.received}
                                            </span>
                                        </div>
                                        <p className="line-clamp-2 text-sm text-muted-foreground">
                                            {inquiry.message}
                                        </p>
                                    </div>
                                    {inquiry.isUnread && (
                                        <StatusBadge tone="info">
                                            {t('New')}
                                        </StatusBadge>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>

            <Panel
                title={t('Recent reviews')}
                action={<ViewAll href={reviewsIndex().url} />}
            >
                {latestReviews.length === 0 ? (
                    <EmptyState
                        icon={Star}
                        title={t('No reviews yet')}
                        description={t(
                            'Share your card and ask happy clients to leave one.',
                        )}
                    />
                ) : (
                    <div className="grid gap-4 md:grid-cols-3">
                        {latestReviews.map((review) => (
                            <figure
                                key={review.id}
                                className="rounded-lg border bg-muted/30 p-4"
                            >
                                <div
                                    className="flex gap-0.5"
                                    aria-label={t(':rating out of 5', {
                                        rating: review.rating,
                                    })}
                                >
                                    {Array.from({ length: 5 }, (_, i) => (
                                        <Star
                                            key={i}
                                            className={
                                                i < review.rating
                                                    ? 'size-4 fill-primary text-primary'
                                                    : 'size-4 text-muted-foreground/30'
                                            }
                                        />
                                    ))}
                                </div>
                                <blockquote className="mt-2 line-clamp-3 text-sm">
                                    {review.comment}
                                </blockquote>
                                <figcaption className="mt-3 text-xs text-muted-foreground">
                                    {review.author} · {review.received}
                                </figcaption>
                            </figure>
                        ))}
                    </div>
                )}
            </Panel>

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {[
                    {
                        title: t('Write a post'),
                        href: postsIndex().url,
                        icon: Newspaper,
                    },
                    {
                        title: t('Run a poll'),
                        href: pollsIndex().url,
                        icon: BarChart3,
                    },
                    {
                        title: t('Manage profiles'),
                        href: profilesIndex().url,
                        icon: IdCard,
                    },
                    {
                        title: t('See bookings'),
                        href: appointmentsIndex().url,
                        icon: CalendarDays,
                    },
                ].map((action) => (
                    <Link
                        key={action.title}
                        href={action.href}
                        className="group flex items-center gap-3 rounded-xl border bg-card p-4 text-sm font-medium shadow-xs transition-colors hover:border-foreground/20"
                    >
                        <span className="flex size-9 items-center justify-center rounded-lg bg-muted">
                            <action.icon className="size-4 text-muted-foreground" />
                        </span>
                        {action.title}
                        <ArrowRight className="ms-auto size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5" />
                    </Link>
                ))}
            </div>
        </AdminPage>
    );
}

/** A greeting that fits the time of day where the person is. */
function greeting(name: string): string {
    const hour = new Date().getHours();

    if (hour < 12) {
        return t('Good morning, :name', { name });
    }

    return hour < 18
        ? t('Good afternoon, :name', { name })
        : t('Good evening, :name', { name });
}

function ViewAll({ href }: { href: string }) {
    return (
        <Link
            href={href}
            className="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-foreground"
        >
            {t('View all')}
            <ArrowRight className="size-3.5" />
        </Link>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};

const REMINDER_LOOK: Record<
    Reminder['state'],
    { icon: typeof BellRing; className: string }
> = {
    sent: {
        icon: BellRing,
        className: 'bg-success-soft text-success',
    },
    scheduled: {
        icon: Clock,
        className: 'bg-muted text-muted-foreground',
    },
    due: {
        icon: Clock,
        className: 'bg-info-soft text-info',
    },
    awaiting: {
        icon: Hourglass,
        className: 'bg-warning-soft text-warning',
    },
    no_email: {
        icon: MailX,
        className: 'bg-muted text-muted-foreground',
    },
};

function reminderLabel(reminder: Reminder): string {
    switch (reminder.state) {
        case 'sent':
            return t('Reminder sent :when', { when: reminder.at ?? '' });
        case 'scheduled':
            return t('Reminder on :when', { when: reminder.at ?? '' });
        case 'due':
            return t('Reminder going out shortly');
        case 'awaiting':
            return t('Confirm to schedule a reminder');
        default:
            return t('No email to remind');
    }
}

/**
 * One upcoming booking: when, who, and where its reminder stands, with a
 * button to send one now.
 */
function UpcomingRow({ appointment }: { appointment: UpcomingAppointment }) {
    const look = REMINDER_LOOK[appointment.reminder.state];
    const Icon = look.icon;
    const canRemind =
        appointment.status === 'confirmed' &&
        appointment.reminder.state !== 'no_email';

    const sendReminder = () =>
        router.post(
            remind.url(appointment.id),
            {},
            {
                preserveScroll: true,
                onSuccess: (page) => {
                    const flash = page.props.flash as {
                        status?: string | null;
                        error?: string | null;
                    };

                    if (flash.error) {
                        toast.error(flash.error);
                    } else if (flash.status) {
                        toast.success(flash.status);
                    }
                },
            },
        );

    return (
        <li className="flex items-center gap-3 px-5 py-3">
            <div className="flex w-12 shrink-0 flex-col items-center rounded-lg border py-1 text-center">
                <span className="text-[10px] font-medium text-muted-foreground uppercase">
                    {appointment.day}
                </span>
                <span className="text-sm font-semibold">
                    {appointment.dayNumber}
                </span>
            </div>
            <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-medium">
                    {appointment.name}
                    {appointment.service && (
                        <span className="font-normal text-muted-foreground">
                            {' · '}
                            {appointment.service}
                        </span>
                    )}
                </p>
                <p className="text-xs text-muted-foreground">
                    {t(':date at :time', {
                        date: appointment.date,
                        time: appointment.time,
                    })}
                </p>
                <span
                    className={`mt-1 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium ${look.className}`}
                >
                    <Icon className="size-3" aria-hidden />
                    {reminderLabel(appointment.reminder)}
                </span>
            </div>
            {canRemind ? (
                <Tooltip>
                    <TooltipTrigger asChild>
                        <Button
                            size="icon"
                            variant="ghost"
                            className="size-8 shrink-0"
                            onClick={sendReminder}
                            aria-label={t('Send reminder')}
                        >
                            <BellRing className="size-4" />
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>{t('Send reminder now')}</TooltipContent>
                </Tooltip>
            ) : (
                <BellOff
                    className="size-4 shrink-0 text-muted-foreground/50"
                    aria-hidden
                />
            )}
        </li>
    );
}
