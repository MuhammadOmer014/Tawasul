import { Link, router } from '@inertiajs/react';
import {
    Building2,
    Eye,
    FolderTree,
    Globe,
    UserRound,
    Users,
} from 'lucide-react';
import {
    AdminPage,
    EmptyState,
    PageHeader,
    Pagination,
    Panel,
    SearchBox,
    StatCard,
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
import { index, show } from '@/routes/admin/companies';
import { show as showUser } from '@/routes/admin/users';
import type { AdminCompany, Paginated } from '@/types';

type Props = {
    companies: Paginated<AdminCompany>;
    filters: { search: string } & SortState;
    counts: { all: number; members: number; departments: number };
};

export default function CompaniesIndex({ companies, filters, counts }: Props) {
    const list = useListState();

    const visit = (search: string, sort: SortState = filters) =>
        router.get(
            index.url({
                query: {
                    search: search || null,
                    sort: sort.sort || null,
                    direction: sort.sort ? sort.direction : null,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const sortBy = (sort: SortState) => visit(filters.search, sort);

    return (
        <AdminPage title={t('Companies')}>
            <PageHeader
                icon={Building2}
                title={t('Companies')}
                description={t(
                    'Business accounts and the teams that run under them.',
                )}
            />

            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard
                    label={t('Companies')}
                    icon={Building2}
                    value={counts.all}
                />
                <StatCard
                    label={t('Team members')}
                    icon={Users}
                    value={counts.members}
                />
                <StatCard
                    label={t('Departments')}
                    icon={FolderTree}
                    value={counts.departments}
                />
            </div>

            <div className="flex">
                <SearchBox
                    initial={filters.search}
                    placeholder={t('Search company, industry or owner')}
                    onSearch={(search) => visit(search)}
                />
            </div>

            <Panel flush>
                {list.failed ? (
                    <ErrorState onRetry={list.retry} />
                ) : companies.data.length === 0 && !list.loading ? (
                    <EmptyState
                        icon={Building2}
                        title={
                            filters.search
                                ? t('No companies match that search')
                                : t('No companies yet')
                        }
                        description={t(
                            'Companies are created when someone onboards with a business card.',
                        )}
                    />
                ) : (
                    <Table sticky aria-busy={list.loading}>
                        <TableHeader>
                            <TableRow className="hover:bg-transparent">
                                <SortableHead
                                    className="ps-5"
                                    column="name"
                                    label={t('Company')}
                                    state={filters}
                                    onSort={sortBy}
                                />
                                <TableHead>{t('Owner')}</TableHead>
                                <SortableHead
                                    className="text-end"
                                    align="right"
                                    column="members"
                                    label={t('Members')}
                                    state={filters}
                                    onSort={sortBy}
                                />
                                <TableHead className="text-end">
                                    {t('Departments')}
                                </TableHead>
                                <SortableHead
                                    className="text-end"
                                    align="right"
                                    column="profiles"
                                    label={t('Profiles')}
                                    state={filters}
                                    onSort={sortBy}
                                />
                                <SortableHead
                                    column="created"
                                    label={t('Created')}
                                    state={filters}
                                    onSort={sortBy}
                                />
                                <TableHead className="w-12 pe-3">
                                    <span className="sr-only">
                                        {t('Actions')}
                                    </span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {list.loading ? (
                                <TableSkeleton columns={7} />
                            ) : (
                                companies.data.map((company) => (
                                    <TableRow
                                        key={company.id}
                                        className="group cursor-pointer"
                                        onClick={() =>
                                            router.visit(show(company.id))
                                        }
                                    >
                                        <TableCell className="ps-5">
                                            <div className="flex items-center gap-3">
                                                <span className="flex size-9 items-center justify-center rounded-lg border bg-card text-sm font-semibold text-foreground">
                                                    {company.name
                                                        .charAt(0)
                                                        .toUpperCase()}
                                                </span>
                                                <div className="min-w-0">
                                                    <Link
                                                        href={show(company.id)}
                                                        className="block truncate font-medium"
                                                        onClick={(event) =>
                                                            event.stopPropagation()
                                                        }
                                                    >
                                                        {company.name}
                                                    </Link>
                                                    <span className="block truncate text-xs text-muted-foreground">
                                                        {[
                                                            company.industry,
                                                            company.size,
                                                        ]
                                                            .filter(Boolean)
                                                            .join(' · ') || '—'}
                                                    </span>
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <span className="block">
                                                {company.owner?.name ?? '—'}
                                            </span>
                                            <span className="block text-xs text-muted-foreground">
                                                {company.owner?.email}
                                            </span>
                                        </TableCell>
                                        <TableCell className="text-end tabular-nums">
                                            {company.memberCount}
                                        </TableCell>
                                        <TableCell className="text-end tabular-nums">
                                            {company.departmentCount}
                                        </TableCell>
                                        <TableCell className="text-end tabular-nums">
                                            {company.profileCount}
                                        </TableCell>
                                        <TableCell className="text-muted-foreground">
                                            {company.createdAt}
                                        </TableCell>
                                        <TableCell className="pe-3 text-end">
                                            <RowActions
                                                label={company.name}
                                                actions={[
                                                    {
                                                        label: t(
                                                            'View company',
                                                        ),
                                                        icon: Eye,
                                                        href: show(company.id)
                                                            .url,
                                                    },
                                                    company.owner && {
                                                        label: t('View owner'),
                                                        icon: UserRound,
                                                        href: showUser(
                                                            company.owner.id,
                                                        ).url,
                                                    },
                                                    !!company.website && {
                                                        label: t(
                                                            'Open website',
                                                        ),
                                                        icon: Globe,
                                                        external:
                                                            company.website,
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
                <Pagination page={companies} noun="companies" />
            </Panel>
        </AdminPage>
    );
}

CompaniesIndex.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Companies', href: index() },
    ],
};
