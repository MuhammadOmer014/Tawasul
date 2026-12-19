import { Head, Link, router, usePage } from '@inertiajs/react';
import { Check, CheckCheck, Mail, Phone, ShoppingBag, X } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { formatPrice } from '@/lib/money';
import { cn } from '@/lib/utils';
import { index, update } from '@/routes/owner/orders';
import { index as shopIndex } from '@/routes/owner/shop';

type Order = {
    id: number;
    item: string;
    quantity: number;
    unitPrice: string | null;
    total: string | null;
    currency: string | null;
    name: string;
    email: string;
    phone: string | null;
    note: string | null;
    status: 'new' | 'confirmed' | 'completed' | 'cancelled';
    date: string | null;
    ago: string | null;
};

const tone: Record<Order['status'], string> = {
    new: 'bg-warning-soft text-warning',
    confirmed: 'bg-success-soft text-success',
    completed: 'bg-muted text-muted-foreground',
    cancelled: 'bg-danger-soft text-danger',
};

const label: Record<Order['status'], string> = {
    new: 'Awaiting confirmation',
    confirmed: 'Confirmed',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

type Filter = 'open' | 'all';

export default function Orders({ orders }: { orders: Order[] }) {
    const { props } = usePage();
    const flash = props.flash as { status?: string | null };
    const [filter, setFilter] = useState<Filter>('open');
    const [busy, setBusy] = useState<number | null>(null);

    const open = orders.filter(
        (order) => order.status === 'new' || order.status === 'confirmed',
    );
    const shown = filter === 'open' ? open : orders;

    const setStatus = (order: Order, status: Order['status']) =>
        router.patch(
            update.url(order.id),
            { status },
            {
                preserveScroll: true,
                onStart: () => setBusy(order.id),
                onFinish: () => setBusy(null),
            },
        );

    return (
        <>
            <Head title={t('Orders')} />

            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {t('Orders')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'Order requests for your products. Confirming or cancelling emails the buyer.',
                        )}
                    </p>
                </div>

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-lg border bg-card p-3 text-sm font-medium shadow-xs"
                    >
                        {flash.status}
                    </div>
                )}

                <div className="flex gap-1 self-start rounded-lg bg-muted p-1">
                    {(
                        [
                            ['open', t('Open'), open.length],
                            ['all', t('All'), orders.length],
                        ] as const
                    ).map(([key, text, count]) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => setFilter(key)}
                            aria-pressed={filter === key}
                            className={cn(
                                'rounded-md px-3 py-1.5 text-sm font-medium transition-colors',
                                filter === key
                                    ? 'bg-card shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {text}{' '}
                            <span className="text-muted-foreground">
                                {count}
                            </span>
                        </button>
                    ))}
                </div>

                {shown.length === 0 && (
                    <div className="rounded-2xl border bg-card p-10 text-center">
                        <ShoppingBag
                            className="mx-auto size-8 text-muted-foreground"
                            aria-hidden
                        />
                        <p className="mt-3 text-sm text-muted-foreground">
                            {orders.length === 0
                                ? t('No orders yet.')
                                : t('No open orders.')}
                        </p>
                        {orders.length === 0 && (
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="mt-4"
                            >
                                <Link href={shopIndex()}>
                                    {t('Add products to your shop')}
                                </Link>
                            </Button>
                        )}
                    </div>
                )}

                <ul className="grid gap-4">
                    {shown.map((order) => (
                        <li
                            key={order.id}
                            className={cn(
                                'rounded-2xl border bg-card p-5 shadow-xs',
                                (order.status === 'completed' ||
                                    order.status === 'cancelled') &&
                                    'opacity-70',
                            )}
                        >
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <p className="font-semibold">
                                        {order.quantity} × {order.item}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {order.date}
                                        {order.ago && ` · ${order.ago}`}
                                    </p>
                                </div>
                                <div className="flex items-center gap-3">
                                    {order.total && (
                                        <span className="text-lg font-bold">
                                            {formatPrice(
                                                order.total,
                                                order.currency,
                                            )}
                                        </span>
                                    )}
                                    <Badge
                                        variant="secondary"
                                        className={tone[order.status]}
                                    >
                                        {t(label[order.status])}
                                    </Badge>
                                </div>
                            </div>

                            <div className="mt-4 grid gap-1 text-sm">
                                <p className="font-medium">{order.name}</p>
                                <a
                                    href={`mailto:${order.email}`}
                                    className="flex items-center gap-2 text-muted-foreground hover:text-foreground"
                                >
                                    <Mail className="size-4" aria-hidden />
                                    {order.email}
                                </a>
                                {order.phone && (
                                    <a
                                        href={`tel:${order.phone.replace(/\s/g, '')}`}
                                        className="flex items-center gap-2 text-muted-foreground hover:text-foreground"
                                    >
                                        <Phone className="size-4" aria-hidden />
                                        {order.phone}
                                    </a>
                                )}
                            </div>

                            {order.note && (
                                <p className="mt-3 rounded-lg bg-muted/60 p-3 text-sm whitespace-pre-line">
                                    {order.note}
                                </p>
                            )}

                            {(order.status === 'new' ||
                                order.status === 'confirmed') && (
                                <div className="mt-4 flex flex-wrap gap-2 border-t pt-4">
                                    {order.status === 'new' ? (
                                        <Button
                                            size="sm"
                                            disabled={busy === order.id}
                                            onClick={() =>
                                                setStatus(order, 'confirmed')
                                            }
                                        >
                                            <Check className="size-4" />
                                            {t('Confirm and email buyer')}
                                        </Button>
                                    ) : (
                                        <Button
                                            size="sm"
                                            disabled={busy === order.id}
                                            onClick={() =>
                                                setStatus(order, 'completed')
                                            }
                                        >
                                            <CheckCheck className="size-4" />
                                            {t('Mark as completed')}
                                        </Button>
                                    )}
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        disabled={busy === order.id}
                                        onClick={() => {
                                            if (
                                                window.confirm(
                                                    t(
                                                        'Cancel this order? The buyer will get an email.',
                                                    ),
                                                )
                                            ) {
                                                setStatus(order, 'cancelled');
                                            }
                                        }}
                                        className="text-destructive"
                                    >
                                        <X className="size-4" />
                                        {t('Cancel order')}
                                    </Button>
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            </div>
        </>
    );
}

Orders.layout = {
    breadcrumbs: [{ title: 'Orders', href: index() }],
};
