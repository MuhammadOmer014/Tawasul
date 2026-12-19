import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    CalendarDays,
    CreditCard,
    Gauge,
    IdCard,
    MessageSquare,
    Newspaper,
    Star,
    Users,
} from 'lucide-react';
import {
    AdminPage,
    EmptyState,
    PageHeader,
    Panel,
    PersonAvatar,
    StatCard,
    StatusBadge,
    cardTone,
} from '@/components/admin/admin-ui';
import { BarChart } from '@/components/admin/bar-chart';
import { Button } from '@/components/ui/button';
import { locale, t } from '@/lib/i18n';
import { dashboard } from '@/routes/admin';
import { index as cardsIndex, show as showCard } from '@/routes/admin/cards';
import { index as companiesIndex } from '@/routes/admin/companies';
import { index as profilesIndex } from '@/routes/admin/profiles';
import { index as usersIndex, show as showUser } from '@/routes/admin/users';

type Props = {
    stats: {
        users: {
            total: number;
            recent: number;
            change: number | null;
            blocked: number;
        };
        cards: {
            total: number;
            pending: number;
            active: number;
            blocked: number;
        };
        profiles: { total: number; live: number };
        companies: { total: number; admins: number };
        engagement: {
            appointments: number;
            inquiries: number;
            reviews: number;
            posts: number;
            averageRating: number;
        };
    };
    signups: { date: string; label: string; count: number }[];
    recentUsers: {
        id: number;
        name: string;
        email: string;
        roleLabel: string;
        isBlocked: boolean;
        joined: string | null;
    }[];
    recentCards: {
        id: number;
        serial: string;
        status: string;
        statusLabel: string;
        recipient: string | null;
        created: string | null;
    }[];
};

export default function AdminDashboard({
    stats,
    signups,
    recentUsers,
    recentCards,
}: Props) {
    const number = new Intl.NumberFormat(locale());
    const { cards } = stats;
    const segments = [
        {
            key: 'active',
            label: t('Active'),
            value: cards.active,
            className: 'bg-foreground',
        },
        {
            key: 'pending',
            label: t('Pending'),
            value: cards.pending,
            className: 'bg-foreground/40',
        },
        {
            key: 'blocked',
            label: t('Blocked'),
            value: cards.blocked,
            className: 'bg-foreground/10 ring-1 ring-foreground/70 ring-inset',
        },
    ];

    return (
        <AdminPage title={t('Admin overview')}>
            <PageHeader
                icon={Gauge}
                title={t('Overview')}
                description={t(
                    'How the platform is doing, and what happened most recently.',
                )}
                actions={
                    <Button asChild>
                        <Link href={cardsIndex()}>
                            <CreditCard className="size-4" />
                            {t('Issue a card')}
                        </Link>
                    </Button>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label={t('Users')}
                    icon={Users}
                    value={number.format(stats.users.total)}
                    change={stats.users.change}
                    hint={t(':count new in 30 days', {
                        count: stats.users.recent,
                    })}
                    href={usersIndex().url}
                />
                <StatCard
                    label={t('Cards issued')}
                    icon={CreditCard}
                    value={number.format(cards.total)}
                    hint={t(':active active · :pending pending', {
                        active: cards.active,
                        pending: cards.pending,
                    })}
                    href={cardsIndex().url}
                />
                <StatCard
                    label={t('Profiles')}
                    icon={IdCard}
                    value={number.format(stats.profiles.total)}
                    hint={t(':count live', { count: stats.profiles.live })}
                    href={profilesIndex().url}
                />
                <StatCard
                    label={t('Companies')}
                    icon={Building2}
                    value={number.format(stats.companies.total)}
                    hint={
                        stats.companies.admins === 1
                            ? t(':count company admin', {
                                  count: stats.companies.admins,
                              })
                            : t(':count company admins', {
                                  count: stats.companies.admins,
                              })
                    }
                    href={companiesIndex().url}
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <Panel
                    className="lg:col-span-2"
                    title={t('New signups')}
                    description={t('Accounts created per day, last 30 days')}
                    action={
                        <span className="text-2xl font-semibold tabular-nums">
                            {stats.users.recent}
                        </span>
                    }
                >
                    <div className="pt-6">
                        <BarChart data={signups} />
                    </div>
                </Panel>

                <Panel
                    title={t('Card status')}
                    description={t('Every card ever issued')}
                >
                    {cards.total === 0 ? (
                        <EmptyState
                            icon={CreditCard}
                            title={t('No cards yet')}
                            description={t(
                                'Cards you issue will show up here.',
                            )}
                        />
                    ) : (
                        <>
                            <div className="flex h-2.5 w-full gap-0.5 overflow-hidden rounded-full bg-muted">
                                {segments
                                    .filter((segment) => segment.value > 0)
                                    .map((segment) => (
                                        <div
                                            key={segment.key}
                                            className={segment.className}
                                            style={{
                                                width: `${(segment.value / cards.total) * 100}%`,
                                            }}
                                            title={`${segment.label}: ${segment.value}`}
                                        />
                                    ))}
                            </div>
                            <ul className="mt-5 space-y-3">
                                {segments.map((segment) => (
                                    <li
                                        key={segment.key}
                                        className="flex items-center justify-between text-sm"
                                    >
                                        <span className="flex items-center gap-2.5">
                                            <span
                                                className={`size-2.5 rounded-full ${segment.className}`}
                                            />
                                            {segment.label}
                                        </span>
                                        <span className="flex items-center gap-3 tabular-nums">
                                            <span className="font-medium">
                                                {segment.value}
                                            </span>
                                            <span className="w-10 text-end text-muted-foreground">
                                                {Math.round(
                                                    (segment.value /
                                                        cards.total) *
                                                        100,
                                                )}
                                                %
                                            </span>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </Panel>
            </div>

            <Panel
                title={t('Engagement')}
                description={t(
                    'Everything visitors have done across every profile',
                )}
            >
                <dl className="grid grid-cols-2 gap-6 md:grid-cols-5">
                    {[
                        {
                            label: t('Appointments'),
                            value: stats.engagement.appointments,
                            icon: CalendarDays,
                        },
                        {
                            label: t('Enquiries'),
                            value: stats.engagement.inquiries,
                            icon: MessageSquare,
                        },
                        {
                            label: t('Reviews'),
                            value: stats.engagement.reviews,
                            icon: Star,
                        },
                        {
                            label: t('Posts'),
                            value: stats.engagement.posts,
                            icon: Newspaper,
                        },
                        {
                            label: t('Avg. rating'),
                            value:
                                stats.engagement.reviews > 0
                                    ? t(':rating / 5', {
                                          rating: number.format(
                                              stats.engagement.averageRating,
                                          ),
                                      })
                                    : '—',
                            icon: Star,
                        },
                    ].map((item) => (
                        <div
                            key={item.label}
                            className="flex items-center gap-3"
                        >
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted">
                                <item.icon className="size-4 text-muted-foreground" />
                            </span>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    {item.label}
                                </dt>
                                <dd className="text-lg font-semibold tabular-nums">
                                    {typeof item.value === 'number'
                                        ? number.format(item.value)
                                        : item.value}
                                </dd>
                            </div>
                        </div>
                    ))}
                </dl>
            </Panel>

            <div className="grid gap-4 lg:grid-cols-2">
                <Panel
                    flush
                    title={t('Newest users')}
                    action={<ViewAll href={usersIndex().url} />}
                >
                    {recentUsers.length === 0 ? (
                        <EmptyState icon={Users} title={t('No users yet')} />
                    ) : (
                        <ul className="divide-y">
                            {recentUsers.map((user) => (
                                <li key={user.id}>
                                    <Link
                                        href={showUser(user.id)}
                                        className="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-muted/50"
                                    >
                                        <PersonAvatar name={user.name} />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">
                                                {user.name}
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground">
                                                {user.email}
                                            </p>
                                        </div>
                                        <div className="flex flex-col items-end gap-1">
                                            {user.isBlocked ? (
                                                <StatusBadge tone="danger">
                                                    {t('Blocked')}
                                                </StatusBadge>
                                            ) : (
                                                <StatusBadge tone="neutral">
                                                    {user.roleLabel}
                                                </StatusBadge>
                                            )}
                                            <span className="text-xs text-muted-foreground">
                                                {user.joined}
                                            </span>
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                <Panel
                    flush
                    title={t('Latest cards')}
                    action={<ViewAll href={cardsIndex().url} />}
                >
                    {recentCards.length === 0 ? (
                        <EmptyState
                            icon={CreditCard}
                            title={t('No cards yet')}
                        />
                    ) : (
                        <ul className="divide-y">
                            {recentCards.map((card) => (
                                <li key={card.id}>
                                    <Link
                                        href={showCard(card.id)}
                                        className="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-muted/50"
                                    >
                                        <span className="flex size-9 items-center justify-center rounded-lg bg-muted">
                                            <CreditCard className="size-4 text-muted-foreground" />
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate font-mono text-sm font-medium">
                                                {card.serial}
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground">
                                                {card.recipient ??
                                                    t('No recipient')}
                                            </p>
                                        </div>
                                        <div className="flex flex-col items-end gap-1">
                                            <StatusBadge
                                                tone={
                                                    cardTone[card.status] ??
                                                    'neutral'
                                                }
                                            >
                                                {card.statusLabel}
                                            </StatusBadge>
                                            <span className="text-xs text-muted-foreground">
                                                {card.created}
                                            </span>
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </AdminPage>
    );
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

AdminDashboard.layout = {
    breadcrumbs: [{ title: 'Admin', href: dashboard() }],
};
