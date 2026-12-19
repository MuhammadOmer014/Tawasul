import { Link } from '@inertiajs/react';
import { CalendarDays, ChevronDown, Package, ShoppingBag } from 'lucide-react';
import { useState } from 'react';
import { listRow, listRowLink } from '@/components/public/list-row';
import MediaGallery from '@/components/public/media-gallery';
import OfferingRow from '@/components/public/offering-row';
import OrderSheet from '@/components/public/order-sheet';
import { t } from '@/lib/i18n';
import { profileRoutes } from '@/lib/public-profile-routes';
import { cn } from '@/lib/utils';
import type {
    OrderPlaced,
    PhoneCountry,
    PublicOffering,
    PublicProfile,
} from '@/types/public-profile';

type Props = {
    profile: PublicProfile;
    offerings: PublicOffering[];
    countries: PhoneCountry[];
    ordered: OrderPlaced | null;
    /** The item whose row was tapped on the home tab, opened on arrival. */
    openId?: number | null;
};

type Filter = 'service' | 'product';

const orderButton =
    'flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90';

/**
 * The profile's services and products.
 *
 * A service is booked through the calendar; a product is ordered from a
 * sheet, and the owner confirms it and arranges payment.
 */
export default function ShopTab({
    profile,
    offerings,
    countries,
    ordered,
    openId = null,
}: Props) {
    const services = offerings.filter((item) => item.type === 'service');
    const products = offerings.filter((item) => item.type === 'product');
    const both = services.length > 0 && products.length > 0;

    const [filter, setFilter] = useState<Filter>(
        offerings.find((item) => item.id === openId)?.type ??
            (services.length > 0 ? 'service' : 'product'),
    );
    // A shop with a single item has nothing to choose between.
    const [open, setOpen] = useState<number | null>(
        openId ?? (offerings.length === 1 ? offerings[0].id : null),
    );
    const [ordering, setOrdering] = useState<PublicOffering | null>(null);

    const shown = filter === 'service' ? services : products;
    const routes = profileRoutes(profile.key);

    return (
        <div className="space-y-4">
            <div className="rounded-xl bg-card p-6 shadow-sm">
                <h1 className="flex items-center gap-2 text-2xl font-bold tracking-tight">
                    <ShoppingBag className="size-6" aria-hidden />
                    {t('Shop')}
                </h1>
                <p className="mt-1 text-sm text-muted-foreground">
                    {both
                        ? t('Book a service or order a product from :name.', {
                              name: profile.name,
                          })
                        : services.length > 0
                          ? t('Book a service with :name.', {
                                name: profile.name,
                            })
                          : t('Order a product from :name.', {
                                name: profile.name,
                            })}
                </p>

                {both && (
                    <div
                        role="tablist"
                        aria-label={t('Shop sections')}
                        className="mt-5 grid grid-cols-2 gap-1 rounded-lg bg-muted p-1"
                    >
                        {(
                            [
                                ['service', t('Services'), services.length],
                                ['product', t('Products'), products.length],
                            ] as const
                        ).map(([key, label, count]) => (
                            <button
                                key={key}
                                type="button"
                                role="tab"
                                aria-selected={filter === key}
                                onClick={() => setFilter(key)}
                                className={cn(
                                    'rounded-md py-2 text-sm font-medium transition-colors',
                                    filter === key
                                        ? 'bg-card shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {label}{' '}
                                <span className="text-muted-foreground">
                                    {count}
                                </span>
                            </button>
                        ))}
                    </div>
                )}
            </div>

            <ul className="space-y-3 rounded-xl bg-card p-4 shadow-sm">
                {shown.map((item) => {
                    const isOpen = open === item.id;

                    return (
                        <li
                            key={item.id}
                            className="overflow-hidden rounded-xl border bg-muted/50"
                        >
                            <h2>
                                <button
                                    type="button"
                                    aria-expanded={isOpen}
                                    aria-controls={`offering-${item.id}`}
                                    onClick={() =>
                                        setOpen(isOpen ? null : item.id)
                                    }
                                    className={cn(
                                        listRow,
                                        listRowLink,
                                        'rounded-none border-0 bg-transparent focus-visible:ring-inset',
                                    )}
                                >
                                    <OfferingRow
                                        item={item}
                                        trailing={
                                            <ChevronDown
                                                aria-hidden
                                                className={cn(
                                                    'size-5 shrink-0 text-muted-foreground transition-transform',
                                                    isOpen && 'rotate-180',
                                                )}
                                            />
                                        }
                                    />
                                </button>
                            </h2>

                            {isOpen && (
                                <div
                                    id={`offering-${item.id}`}
                                    className="border-t"
                                >
                                    <MediaGallery
                                        media={item.media}
                                        name={item.name}
                                    />

                                    <div className="p-4">
                                        {item.description && (
                                            <p className="mb-4 text-sm whitespace-pre-line text-muted-foreground">
                                                {item.description}
                                            </p>
                                        )}

                                        {item.type === 'service' ? (
                                            <Link
                                                href={routes.bookUrl({
                                                    query: { service: item.id },
                                                })}
                                                className={orderButton}
                                            >
                                                <CalendarDays
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                {t('Book now')}
                                            </Link>
                                        ) : (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setOrdering(item)
                                                }
                                                className={orderButton}
                                            >
                                                <Package
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                {t('Order')}
                                            </button>
                                        )}
                                    </div>
                                </div>
                            )}
                        </li>
                    );
                })}
            </ul>

            {ordering && (
                <OrderSheet
                    profile={profile}
                    product={ordering}
                    countries={countries}
                    ordered={ordered}
                    onClose={() => setOrdering(null)}
                />
            )}
        </div>
    );
}
