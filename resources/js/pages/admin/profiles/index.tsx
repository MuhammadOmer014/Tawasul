import { Link, router } from '@inertiajs/react';
import {
    Copy,
    CreditCard,
    ExternalLink,
    Eye,
    EyeOff,
    IdCard,
    UserRound,
} from 'lucide-react';
import {
    AdminPage,
    EmptyState,
    FilterTabs,
    PageHeader,
    Pagination,
    Panel,
    PersonAvatar,
    SearchBox,
    StatusBadge,
    ErrorState,
    SortableHead,
    TableSkeleton,
    useListState,
} from '@/components/admin/admin-ui';
import type { SortState } from '@/components/admin/admin-ui';
import { RowActions } from '@/components/admin/row-actions';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { t } from '@/lib/i18n';
import { dashboard } from '@/routes/admin';
import { show as showCard } from '@/routes/admin/cards';
import { index, toggle } from '@/routes/admin/profiles';
import { show as showUser } from '@/routes/admin/users';
import type { AdminProfile, Paginated } from '@/types';

type Filters = { state: string; search: string } & SortState;

type Props = {
    profiles: Paginated<AdminProfile>;
    filters: Filters;
    counts: { all: number; live: number; hidden: number };
};

export default function ProfilesIndex({ profiles, filters, counts }: Props) {
    const list = useListState();

    const apply = (next: Partial<Filters>) => {
        const merged = { ...filters, ...next };

        router.get(
            index.url({
                query: {
                    state: merged.state || null,
                    search: merged.search || null,
                    sort: merged.sort || null,
                    direction: merged.sort ? merged.direction : null,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const sortBy = (sort: SortState) => apply(sort);

    return (
        <AdminPage title={t('Profiles')}>
            <PageHeader
                icon={IdCard}
                title={t('Profiles')}
                description={t(
                    'Every profile on the platform. Hiding one takes its public page down without touching the account.',
                )}
            />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                <FilterTabs
                    tabs={[
                        { key: '', label: t('All'), count: counts.all },
                        { key: 'live', label: t('Live'), count: counts.live },
                        {
                            key: 'hidden',
                            label: t('Hidden'),
                            count: counts.hidden,
                        },
                    ]}
                    active={filters.state}
                    onChange={(state) => apply({ state })}
                />
                <SearchBox
                    initial={filters.search}
                    placeholder={t('Search name, title, email or code')}
                    onSearch={(search) => apply({ search })}
                />
            </div>

            <Panel flush>
                {list.failed ? (
                    <ErrorState onRetry={list.retry} />
                ) : profiles.data.length === 0 && !list.loading ? (
                    <EmptyState
                        icon={IdCard}
                        title={t('No profiles match this view')}
                        description={t(
                            'Try another filter, or clear the search.',
                        )}
                    />
                ) : (
                    <Table sticky aria-busy={list.loading}>
                        <TableHeader>
                            <TableRow className="hover:bg-transparent">
                                <SortableHead
                                    className="ps-5"
                                    column="name"
                                    label={t('Profile')}
                                    state={filters}
                                    onSort={sortBy}
                                />
                                <TableHead>{t('Owner')}</TableHead>
                                <TableHead>{t('Card')}</TableHead>
                                <SortableHead
                                    className="text-end"
                                    align="right"
                                    column="reviews"
                                    label={t('Reviews')}
                                    state={filters}
                                    onSort={sortBy}
                                />
                                <SortableHead
                                    className="text-end"
                                    align="right"
                                    column="inquiries"
                                    label={t('Enquiries')}
                                    state={filters}
                                    onSort={sortBy}
                                />
                                <TableHead className="text-end">
                                    {t('Bookings')}
                                </TableHead>
                                <TableHead>{t('Status')}</TableHead>
                                <TableHead className="w-12 pe-3">
                                    <span className="sr-only">
                                        {t('Actions')}
                                    </span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {list.loading ? (
                                <TableSkeleton columns={8} />
                            ) : (
                                profiles.data.map((profile) => (
                                    <TableRow key={profile.id}>
                                        <TableCell className="ps-5">
                                            <div className="flex items-center gap-3">
                                                <PersonAvatar
                                                    name={profile.name}
                                                    src={profile.avatarUrl}
                                                />
                                                <div className="min-w-0">
                                                    <span className="flex items-center gap-2">
                                                        <span className="truncate font-medium">
                                                            {profile.name}
                                                        </span>
                                                        <a
                                                            href={
                                                                profile.publicUrl
                                                            }
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            title={t(
                                                                'Open the short link',
                                                            )}
                                                            className="font-mono text-[11px] text-muted-foreground hover:text-foreground hover:underline"
                                                        >
                                                            /P/{profile.code}
                                                        </a>
                                                    </span>
                                                    <span className="block truncate text-xs text-muted-foreground">
                                                        {[
                                                            profile.title,
                                                            profile.company,
                                                        ]
                                                            .filter(Boolean)
                                                            .join(' · ') ||
                                                            (profile.type ===
                                                            'business'
                                                                ? t('Business')
                                                                : profile.type ===
                                                                    'personal'
                                                                  ? t(
                                                                        'Personal',
                                                                    )
                                                                  : profile.type)}
                                                    </span>
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {profile.owner ? (
                                                <Link
                                                    href={showUser(
                                                        profile.owner.id,
                                                    )}
                                                    className="hover:underline"
                                                >
                                                    {profile.owner.name}
                                                </Link>
                                            ) : (
                                                '—'
                                            )}
                                            {profile.owner?.username && (
                                                <span className="block text-xs text-muted-foreground">
                                                    @{profile.owner.username}
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {profile.card ? (
                                                <Link
                                                    href={showCard(
                                                        profile.card.id,
                                                    )}
                                                    className="font-mono text-xs hover:underline"
                                                >
                                                    {profile.card.serial}
                                                </Link>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-end tabular-nums">
                                            {profile.reviewCount}
                                        </TableCell>
                                        <TableCell className="text-end tabular-nums">
                                            {profile.inquiryCount}
                                        </TableCell>
                                        <TableCell className="text-end tabular-nums">
                                            {profile.appointmentCount}
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge
                                                tone={
                                                    profile.isActive
                                                        ? 'success'
                                                        : 'neutral'
                                                }
                                            >
                                                {profile.isActive
                                                    ? t('Live')
                                                    : t('Hidden')}
                                            </StatusBadge>
                                        </TableCell>
                                        <TableCell className="pe-3 text-end">
                                            <RowActions
                                                label={profile.name}
                                                actions={[
                                                    {
                                                        label: t(
                                                            'Open public page',
                                                        ),
                                                        icon: ExternalLink,
                                                        external:
                                                            profile.publicUrl,
                                                    },
                                                    {
                                                        label: t('Copy link'),
                                                        icon: Copy,
                                                        copy: profile.publicUrl,
                                                        copied: t(
                                                            'Link copied',
                                                        ),
                                                    },
                                                    profile.owner && {
                                                        label: t('View owner'),
                                                        icon: UserRound,
                                                        separated: true,
                                                        href: showUser(
                                                            profile.owner.id,
                                                        ).url,
                                                    },
                                                    profile.card && {
                                                        label: t('View card'),
                                                        icon: CreditCard,
                                                        href: showCard(
                                                            profile.card.id,
                                                        ).url,
                                                    },
                                                    profile.isActive
                                                        ? {
                                                              label: t(
                                                                  'Hide profile',
                                                              ),
                                                              icon: EyeOff,
                                                              destructive: true,
                                                              visit: toggle(
                                                                  profile.id,
                                                              ),
                                                              confirm: {
                                                                  title: t(
                                                                      'Hide :name?',
                                                                      {
                                                                          name: profile.name,
                                                                      },
                                                                  ),
                                                                  description:
                                                                      t(
                                                                          'Its public page stops working until you restore it.',
                                                                      ),
                                                                  action: t(
                                                                      'Hide profile',
                                                                  ),
                                                              },
                                                          }
                                                        : {
                                                              label: t(
                                                                  'Restore profile',
                                                              ),
                                                              icon: Eye,
                                                              separated: true,
                                                              visit: toggle(
                                                                  profile.id,
                                                              ),
                                                          },
                                                ]}
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                )}
                <Pagination page={profiles} noun="profiles" />
            </Panel>
        </AdminPage>
    );
}

ProfilesIndex.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Profiles', href: index() },
    ],
};
