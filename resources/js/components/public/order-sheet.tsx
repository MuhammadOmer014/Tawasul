import { Form, usePage } from '@inertiajs/react';
import { Check, Minus, Package, Plus, X } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { formatPrice } from '@/lib/money';
import { profileRoutes } from '@/lib/public-profile-routes';
import type {
    OrderPlaced,
    PhoneCountry,
    PublicOffering,
    PublicProfile,
    Visitor,
} from '@/types/public-profile';

type Props = {
    profile: PublicProfile;
    product: PublicOffering;
    countries: PhoneCountry[];
    ordered: OrderPlaced | null;
    onClose: () => void;
};

const fieldClasses =
    'rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

/**
 * Ordering one product: how many, and how to reach the buyer.
 *
 * Nothing is paid here. The order waits for the owner, who confirms it by
 * email and arranges payment and delivery.
 */
export default function OrderSheet({
    profile,
    product,
    countries,
    ordered,
    onClose,
}: Props) {
    const { props } = usePage();
    const visitor = props.visitor as Visitor | null;

    const [quantity, setQuantity] = useState(1);
    const [sent, setSent] = useState(false);

    const unit = product.price === null ? null : Number(product.price);
    const total =
        unit === null ? null : formatPrice(unit * quantity, product.currency);
    const firstName = profile.name.split(' ')[0];

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={t('Order :item', { item: product.name })}
            className="fixed inset-0 z-50 flex items-end justify-center bg-black/50 sm:items-center sm:p-4"
            onClick={onClose}
        >
            <div
                className="max-h-[92vh] w-full max-w-md overflow-y-auto rounded-t-2xl bg-card p-6 sm:rounded-2xl"
                onClick={(event) => event.stopPropagation()}
            >
                <button
                    type="button"
                    onClick={onClose}
                    aria-label={t('Close')}
                    className="float-end text-muted-foreground transition-colors hover:text-foreground"
                >
                    <X className="size-5" />
                </button>

                {sent && ordered ? (
                    <div className="pt-4 text-center">
                        <span className="mx-auto flex size-16 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-950">
                            <Check
                                className="size-8 text-emerald-600 dark:text-emerald-400"
                                aria-hidden
                            />
                        </span>
                        <h2 className="mt-4 text-xl font-bold">
                            {t('Order request sent!')}
                        </h2>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {t(
                                'You asked for :quantity × :item. :name will confirm it by email at :email and arrange payment and delivery with you.',
                                {
                                    quantity: ordered.quantity,
                                    item: ordered.item,
                                    name: firstName,
                                    email: ordered.email,
                                },
                            )}
                        </p>
                        <button
                            type="button"
                            onClick={onClose}
                            className="mt-6 w-full rounded-lg bg-primary px-4 py-3 font-medium text-primary-foreground transition-opacity hover:opacity-90"
                        >
                            {t('Done')}
                        </button>
                    </div>
                ) : (
                    <>
                        <h2 className="text-xl font-bold">{t('Order')}</h2>

                        <div className="mt-4 flex items-center gap-3 rounded-xl bg-muted/60 p-3">
                            <span className="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted">
                                {product.imageUrl ? (
                                    <img
                                        src={product.imageUrl}
                                        alt=""
                                        className="size-full object-cover"
                                    />
                                ) : (
                                    <Package
                                        className="size-6 text-muted-foreground"
                                        aria-hidden
                                    />
                                )}
                            </span>
                            <div className="min-w-0">
                                <p className="truncate font-medium">
                                    {product.name}
                                </p>
                                {unit !== null && (
                                    <p className="text-sm text-muted-foreground">
                                        {formatPrice(unit, product.currency)}
                                    </p>
                                )}
                            </div>
                        </div>

                        <Form
                            {...profileRoutes(profile.key).order()}
                            options={{
                                preserveScroll: true,
                                preserveState: true,
                            }}
                            disableWhileProcessing
                            onSuccess={() => setSent(true)}
                            className="mt-5 grid gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="offering_id"
                                        value={product.id}
                                    />
                                    <input
                                        type="hidden"
                                        name="quantity"
                                        value={quantity}
                                    />

                                    <div className="flex items-center justify-between">
                                        <span className="text-sm font-medium">
                                            {t('Quantity')}
                                        </span>
                                        <div className="flex items-center gap-3">
                                            <button
                                                type="button"
                                                aria-label={t('Fewer')}
                                                disabled={quantity <= 1}
                                                onClick={() =>
                                                    setQuantity((n) =>
                                                        Math.max(1, n - 1),
                                                    )
                                                }
                                                className="flex size-9 items-center justify-center rounded-full border transition-colors hover:bg-accent disabled:opacity-40"
                                            >
                                                <Minus className="size-4" />
                                            </button>
                                            <span
                                                aria-live="polite"
                                                className="w-6 text-center font-semibold tabular-nums"
                                            >
                                                {quantity}
                                            </span>
                                            <button
                                                type="button"
                                                aria-label={t('More')}
                                                disabled={quantity >= 99}
                                                onClick={() =>
                                                    setQuantity((n) =>
                                                        Math.min(99, n + 1),
                                                    )
                                                }
                                                className="flex size-9 items-center justify-center rounded-full border transition-colors hover:bg-accent disabled:opacity-40"
                                            >
                                                <Plus className="size-4" />
                                            </button>
                                        </div>
                                    </div>
                                    <InputError
                                        message={
                                            errors.quantity ??
                                            errors.offering_id
                                        }
                                    />

                                    {visitor === null ? (
                                        <>
                                            <div className="grid gap-2">
                                                <Label htmlFor="order-name">
                                                    {t('Full name')}
                                                </Label>
                                                <Input
                                                    id="order-name"
                                                    name="name"
                                                    required
                                                    autoComplete="name"
                                                />
                                                <InputError
                                                    message={errors.name}
                                                />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="order-email">
                                                    {t('Email')}
                                                </Label>
                                                <Input
                                                    id="order-email"
                                                    name="email"
                                                    type="email"
                                                    required
                                                    autoComplete="email"
                                                />
                                                <InputError
                                                    message={errors.email}
                                                />
                                            </div>
                                        </>
                                    ) : (
                                        <p className="rounded-lg bg-muted/60 p-3 text-sm">
                                            {t(
                                                'Ordering as :name. The confirmation goes to the email on your account.',
                                                { name: visitor.name },
                                            )}
                                        </p>
                                    )}

                                    <div className="grid gap-2">
                                        <Label htmlFor="order-phone">
                                            {t('Phone number')}{' '}
                                            <span className="font-normal text-muted-foreground">
                                                ({t('Optional')})
                                            </span>
                                        </Label>
                                        <div className="flex gap-2">
                                            <select
                                                name="phone_country"
                                                aria-label={t(
                                                    'Country dialling code',
                                                )}
                                                defaultValue="AE"
                                                className={`h-9 w-28 shrink-0 ${fieldClasses}`}
                                            >
                                                {countries.map((country) => (
                                                    <option
                                                        key={country.iso}
                                                        value={country.iso}
                                                    >
                                                        {country.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <Input
                                                id="order-phone"
                                                name="phone"
                                                type="tel"
                                                autoComplete="tel"
                                                placeholder="50 123 4567"
                                            />
                                        </div>
                                        <InputError
                                            message={
                                                errors.phone ??
                                                errors.phone_country
                                            }
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="order-note">
                                            {t('Note')}{' '}
                                            <span className="font-normal text-muted-foreground">
                                                ({t('Optional')})
                                            </span>
                                        </Label>
                                        <textarea
                                            id="order-note"
                                            name="note"
                                            rows={3}
                                            maxLength={1000}
                                            placeholder={t(
                                                'Size, colour, delivery address…',
                                            )}
                                            className={`py-2 ${fieldClasses}`}
                                        />
                                        <InputError message={errors.note} />
                                    </div>

                                    {total && (
                                        <div className="flex items-center justify-between border-t pt-4">
                                            <span className="text-sm text-muted-foreground">
                                                {t('Total')}
                                            </span>
                                            <span className="text-lg font-bold">
                                                {total}
                                            </span>
                                        </div>
                                    )}

                                    <button
                                        type="submit"
                                        className="flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-3 font-medium text-primary-foreground transition-opacity hover:opacity-90"
                                    >
                                        {processing && (
                                            <Spinner className="size-4" />
                                        )}
                                        {t('Send order request')}
                                    </button>

                                    <p className="text-center text-xs text-muted-foreground">
                                        {t(
                                            'Nothing is charged now. :name confirms your order and arranges payment and delivery with you.',
                                            { name: firstName },
                                        )}
                                    </p>
                                </>
                            )}
                        </Form>
                    </>
                )}
            </div>
        </div>
    );
}
