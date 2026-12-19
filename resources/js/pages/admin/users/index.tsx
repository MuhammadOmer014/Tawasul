import { Link, router } from '@inertiajs/react';
import { Ban, Copy, ExternalLink, Eye, ShieldCheck, Users } from 'lucide-react';
import {
    AdminPage,
    EmptyState,
    ErrorState,
    FilterTabs,
    PageHeader,
    Pagination,
    Panel,
    PersonAvatar,
    SearchBox,
    SortableHead,
    StatusBadge,
    TableSkeleton,
    selectClass,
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
import { block, index, show, unblock } from '@/routes/admin/users';
import type { Option, Paginated } from '@/types';

type AdminUser = {
    id: number;
    name: string;
    email: string;
    username: string | null;
    role: string;
    roleLabel: string;
    isBlocked: boolean;
    isSuperAdmin: boolean;
    cardCount: number;
    profileCount: number;
    joinedAt: string | null;
};

type Filters = {
    role: string | null;
    state: string;
    search: string;
} & SortState;

type Props = {
    users: Paginated<AdminUser>;
    filters: Filters;
    roles: Option[];
    counts: { all: number; blocked: number };
};

export default function UsersIndex({ users, filters, roles, counts }: Props) {
    const list = useListState();

    const apply = (next: Partial<Filters>) => {
        const merged = { ...filters, ...next };

        router.get(
            index.url({
                query: {
                    role: merged.role || null,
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

    return (
        <AdminPage title={t('Users')}>
            <PageHeader
                icon={Users}
                title={t('Users')}
                description={t(
                    ':count accounts on the platform · :blocked blocked',
                    {
                        count: counts.all,
                        blocked: counts.blocked,
                    },
                )}
            />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                <FilterTabs
                    tabs={[
                        { key: '', label: t('Everyone'), count: counts.all },
                        {
                            key: 'active',
                            label: t('Active'),
                            count: counts.all - counts.blocked,
                        },
                        {
                            key: 'blocked',
                            label: t('Blocked'),
                            count: counts.blocked,
                        },
                    ]}
                    active={filters.state}
                    onChange={(state) => apply({ state })}
                />

                <select
                    value={filters.role ?? ''}
                    onChange={(event) =>
                        apply({ role: event.target.value || null })
                    }
                    aria-label={t('Filter by role')}
                    className={selectClass}
                >
                    <option value="">{t('All roles')}</option>
                    <option value="super_admin">{t('Super admin')}</option>
                    {roles.map((role) => (
                        <option key={role.value} value={role.value}>
                            {role.label}
                        </option>
                    ))}
                </select>

                <SearchBox
                    initial={filters.search}
                    placeholder={t('Search name, email or handle')}
                    onSearch={(search) => apply({ search })}
                />
            </div>

            <Panel flush>
                {list.failed ? (
                    <ErrorState onRetry={list.retry} />
                ) : users.data.length === 0 && !list.loading ? (
                    <EmptyState
                        icon={Users}
                        title={t('Nobody matches this view')}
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
                                    label={t('User')}
                                    state={filters}
                                    onSort={apply}
                                />
                                <TableHead>{t('Role')}</TableHead>
                                <SortableHead
                                    className="text-end"
                                    align="right"
                                    column="cards"
                                    label={t('Cards')}
                                    state={filters}
                                    onSort={apply}
                                />
                                <SortableHead
                                    className="text-end"
                                    align="right"
                                    column="profiles"
                                    label={t('Profiles')}
                                    state={filters}
                                    onSort={apply}
                                />
                                <TableHead>{t('Status')}</TableHead>
                                <SortableHead
                                    column="joined"
                                    label={t('Joined')}
                                    state={filters}
                                    onSort={apply}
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
                                users.data.map((user) => (
                                    <TableRow
                                        key={user.id}
                                        className="group cursor-pointer"
                                        onClick={() =>
                                            router.visit(show(user.id))
                                        }
                                    >
                                        <TableCell className="ps-5">
                                            <div className="flex items-center gap-3">
                                                <PersonAvatar
                                                    name={user.name}
                                                />
                                                <div className="min-w-0">
                                                    <Link
                                                        href={show(user.id)}
                                                        className="block truncate font-medium"
                                                        onClick={(event) =>
                                                            event.stopPropagation()
                                                        }
                                                    >
                                                        {user.name}
                                                    </Link>
                                                    <span className="block truncate text-xs text-muted-foreground">
                                                        {user.email}
                                                        {user.username &&
                                                            ` · @${user.username}`}
                                                    </span>
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge
                                                tone={
                                                    user.isSuperAdmin
                                                        ? 'info'
                                                        : 'neutral'
                                                }
                                            >
                                                {user.roleLabel}
                                            </StatusBadge>
                                        </TableCell>
                                        <TableCell className="text-end tabular-nums">
                                            {user.cardCount}
                                        </TableCell>
                                        <TableCell className="text-end tabular-nums">
                                            {user.profileCount}
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge
                                                tone={
                                                    user.isBlocked
                                                        ? 'danger'
                                                        : 'success'
                                                }
                                            >
                                                {user.isBlocked
                                                    ? t('Blocked')
                                                    : t('Active')}
                                            </StatusBadge>
                                        </TableCell>
                                        <TableCell className="text-muted-foreground">
                                            {user.joinedAt}
                                        </TableCell>
                                        <TableCell className="pe-3 text-end">
                                            <RowActions
                                                label={user.name}
                                                actions={[
                                                    {
                                                        label: t(
                                                            'View details',
                                                        ),
                                                        icon: Eye,
                                                        href: show(user.id).url,
                                                    },
                                                    !!user.username && {
                                                        label: t(
                                                            'Open public page',
                                                        ),
                                                        icon: ExternalLink,
                                                        external: `/@${user.username}`,
                                                    },
                                                    {
                                                        label: t('Copy email'),
                                                        icon: Copy,
                                                        copy: user.email,
                                                        copied: t(
                                                            'Email copied',
                                                        ),
                                                    },
                                                    !user.isSuperAdmin &&
                                                        (user.isBlocked
                                                            ? {
                                                                  label: t(
                                                                      'Unblock user',
                                                                  ),
                                                                  icon: ShieldCheck,
                                                                  separated: true,
                                                                  visit: unblock(
                                                                      user.id,
                                                                  ),
                                                              }
                                                            : {
                                                                  label: t(
                                                                      'Block user',
                                                                  ),
                                                                  icon: Ban,
                                                                  destructive: true,
                                                                  visit: block(
                                                                      user.id,
                                                                  ),
                                                                  confirm: {
                                                                      title: t(
                                                                          'Block :name?',
                                                                          {
                                                                              name: user.name,
                                                                          },
                                                                      ),
                                                                      description:
                                                                          t(
                                                                              'They will be signed out and unable to sign in until you unblock them.',
                                                                          ),
                                                                      action: t(
                                                                          'Block user',
                                                                      ),
                                                                  },
                                                              }),
                                                ]}
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                )}
                <Pagination page={users} noun="users" />
            </Panel>
        </AdminPage>
    );
}

UsersIndex.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Users', href: index() },
    ],
};
