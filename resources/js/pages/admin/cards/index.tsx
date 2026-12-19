import { Form, Link, router } from '@inertiajs/react';
import {
    Ban,
    Copy,
    CreditCard,
    Eye,
    Mail,
    Plus,
    ShieldCheck,
    UserRound,
} from 'lucide-react';
import { useState } from 'react';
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
    cardTone,
    cardTypeLabel,
    cardTypes,
    selectClass,
    ErrorState,
    SortableHead,
    TableSkeleton,
    useListState,
} from '@/components/admin/admin-ui';
import type { SortState } from '@/components/admin/admin-ui';
import { RowActions } from '@/components/admin/row-actions';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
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
import {
    block,
    index,
    resend,
    show,
    store,
    unblock,
} from '@/routes/admin/cards';
import { show as showUser } from '@/routes/admin/users';
import type { AdminCard, Option, Paginated } from '@/types';

type Props = {
    cards: Paginated<AdminCard>;
    filters: { status: string | null; search: string } & SortState;
    statuses: Option[];
    counts: { all: number; pending: number; active: number; blocked: number };
};

export default function CardsIndex({
    cards,
    filters,
    statuses,
    counts,
}: Props) {
    const [creating, setCreating] = useState(false);

    const list = useListState();

    const visit = (
        status: string | null,
        search: string,
        sort: SortState = filters,
    ) =>
        router.get(
            index.url({
                query: {
                    status,
                    search: search || null,
                    sort: sort.sort || null,
                    direction: sort.sort ? sort.direction : null,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const sortBy = (sort: SortState) =>
        visit(filters.status, filters.search, sort);

    const tabs = [
        { key: null, label: t('All'), count: counts.all },
        ...statuses.map((status) => ({
            key: status.value as string | null,
            label: status.label,
            count: counts[status.value as keyof typeof counts],
        })),
    ];

    return (
        <AdminPage title={t('Cards')}>
            <PageHeader
                icon={CreditCard}
                title={t('Cards')}
                description={t(
                    'Every card the platform has issued, and who holds it.',
                )}
                actions={
                    <Dialog open={creating} onOpenChange={setCreating}>
                        <DialogTrigger asChild>
                            <Button>
                                <Plus className="size-4" />
                                {t('Create card')}
                            </Button>
                        </DialogTrigger>

                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>{t('Create a card')}</DialogTitle>
                                <DialogDescription>
                                    {t(
                                        'The serial and activation code are generated here and emailed to the recipient.',
                                    )}
                                </DialogDescription>
                            </DialogHeader>

                            <Form
                                {...store.form()}
                                onSuccess={() => setCreating(false)}
                                disableWhileProcessing
                                className="grid gap-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="issued_to_name">
                                                {t('Recipient name')}
                                            </Label>
                                            <Input
                                                id="issued_to_name"
                                                name="issued_to_name"
                                                autoComplete="name"
                                                placeholder={t('Optional')}
                                            />
                                            <InputError
                                                message={errors.issued_to_name}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="issued_to_email">
                                                {t('Recipient email')}
                                            </Label>
                                            <Input
                                                id="issued_to_email"
                                                name="issued_to_email"
                                                type="email"
                                                required
                                                autoComplete="email"
                                                placeholder="name@example.com"
                                            />
                                            <InputError
                                                message={errors.issued_to_email}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="type">
                                                {t('Card type')}
                                            </Label>
                                            <select
                                                id="type"
                                                name="type"
                                                defaultValue="solo"
                                                className={selectClass}
                                            >
                                                {cardTypes.map((option) => (
                                                    <option
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {t(option.label)}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError message={errors.type} />
                                        </div>

                                        <Button
                                            type="submit"
                                            className="mt-2 w-full"
                                        >
                                            {processing && (
                                                <Spinner className="size-4" />
                                            )}
                                            {t('Create and send')}
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </DialogContent>
                    </Dialog>
                }
            />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                <FilterTabs
                    tabs={tabs}
                    active={filters.status ?? null}
                    onChange={(status) => visit(status, filters.search)}
                />
                <SearchBox
                    initial={filters.search}
                    placeholder={t('Search serial, name or email')}
                    onSearch={(search) => visit(filters.status, search)}
                />
            </div>

            <Panel flush>
                {list.failed ? (
                    <ErrorState onRetry={list.retry} />
                ) : cards.data.length === 0 && !list.loading ? (
                    <EmptyState
                        icon={CreditCard}
                        title={t('No cards match this view')}
                        description={t(
                            'Try another status, or clear the search.',
                        )}
                    />
                ) : (
                    <Table sticky aria-busy={list.loading}>
                        <TableHeader>
                            <TableRow className="hover:bg-transparent">
                                <SortableHead
                                    className="ps-5"
                                    column="serial"
                                    label={t('Serial')}
                                    state={filters}
                                    onSort={sortBy}
                                />
                                <TableHead>{t('Issued to')}</TableHead>
                                <TableHead>{t('Holder')}</TableHead>
                                <TableHead>{t('Type')}</TableHead>
                                <SortableHead
                                    className="text-end"
                                    align="right"
                                    column="profiles"
                                    label={t('Profiles')}
                                    state={filters}
                                    onSort={sortBy}
                                />
                                <TableHead>{t('Status')}</TableHead>
                                <SortableHead
                                    column="issued"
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
                                <TableSkeleton columns={8} />
                            ) : (
                                cards.data.map((card) => (
                                    <TableRow
                                        key={card.id}
                                        className="group cursor-pointer"
                                        onClick={() =>
                                            router.visit(show(card.id))
                                        }
                                    >
                                        <TableCell className="ps-5">
                                            <Link
                                                href={show(card.id)}
                                                className="font-mono text-sm font-medium"
                                                onClick={(event) =>
                                                    event.stopPropagation()
                                                }
                                            >
                                                {card.serial}
                                            </Link>
                                        </TableCell>
                                        <TableCell>
                                            <span className="block font-medium">
                                                {card.issuedToName ?? '—'}
                                            </span>
                                            <span className="block text-xs text-muted-foreground">
                                                {card.issuedToEmail ?? '—'}
                                            </span>
                                        </TableCell>
                                        <TableCell>
                                            {card.holder ? (
                                                <span className="flex items-center gap-2">
                                                    <PersonAvatar
                                                        name={card.holder.name}
                                                        className="size-7"
                                                    />
                                                    {card.holder.name}
                                                </span>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    {t('Unclaimed')}
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-muted-foreground">
                                            {cardTypeLabel(card.type)}
                                        </TableCell>
                                        <TableCell className="text-end tabular-nums">
                                            {card.profileCount}
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge
                                                tone={cardTone[card.status]}
                                            >
                                                {card.statusLabel}
                                            </StatusBadge>
                                        </TableCell>
                                        <TableCell className="text-muted-foreground">
                                            {card.createdAt}
                                        </TableCell>
                                        <TableCell className="pe-3 text-end">
                                            <RowActions
                                                label={card.serial}
                                                actions={[
                                                    {
                                                        label: t('View card'),
                                                        icon: Eye,
                                                        href: show(card.id).url,
                                                    },
                                                    card.holder && {
                                                        label: t('View holder'),
                                                        icon: UserRound,
                                                        href: showUser(
                                                            card.holder.id,
                                                        ).url,
                                                    },
                                                    {
                                                        label: t('Copy serial'),
                                                        icon: Copy,
                                                        copy: card.serial,
                                                        copied: t(
                                                            'Serial copied',
                                                        ),
                                                    },
                                                    card.status ===
                                                        'pending' && {
                                                        label: t(
                                                            'Resend activation',
                                                        ),
                                                        icon: Mail,
                                                        separated: true,
                                                        visit: resend(card.id),
                                                    },
                                                    card.status === 'blocked'
                                                        ? {
                                                              label: t(
                                                                  'Unblock card',
                                                              ),
                                                              icon: ShieldCheck,
                                                              separated: true,
                                                              visit: unblock(
                                                                  card.id,
                                                              ),
                                                          }
                                                        : {
                                                              label: t(
                                                                  'Block card',
                                                              ),
                                                              icon: Ban,
                                                              destructive: true,
                                                              visit: block(
                                                                  card.id,
                                                              ),
                                                              confirm: {
                                                                  title: t(
                                                                      'Block card :serial?',
                                                                      {
                                                                          serial: card.serial,
                                                                      },
                                                                  ),
                                                                  description:
                                                                      t(
                                                                          'Its profiles stop opening from the card until you unblock it.',
                                                                      ),
                                                                  action: t(
                                                                      'Block card',
                                                                  ),
                                                              },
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
                <Pagination page={cards} noun="cards" />
            </Panel>
        </AdminPage>
    );
}

CardsIndex.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Cards', href: index() },
    ],
};
