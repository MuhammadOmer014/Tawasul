import { Form, Head, router, usePage } from '@inertiajs/react';
import {
    ExternalLink,
    EyeOff,
    ImagePlus,
    Package,
    Pencil,
    Plus,
    Sparkles,
    Trash2,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import {
    GalleryField,
    VideoField,
} from '@/components/owner/offering-media-fields';
import type {
    GalleryImage,
    OfferingVideo,
} from '@/components/owner/offering-media-fields';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { formatDuration, formatPrice } from '@/lib/money';
import { destroy, index, store, update } from '@/routes/owner/shop';

type Kind = 'service' | 'product';

type Offering = {
    id: number;
    type: Kind;
    name: string;
    description: string | null;
    price: string | null;
    currency: string | null;
    durationMinutes: number | null;
    imageUrl: string | null;
    gallery: GalleryImage[];
    video: OfferingVideo | null;
    videoUrl: string | null;
    isActive: boolean;
};

type Props = {
    profileName: string;
    publicUrl: string;
    offerings: Offering[];
    currencies: string[];
    defaultCurrency: string;
};

type Editing = { kind: Kind; offering: Offering | null };

const fieldClasses =
    'rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

/** The picture field: shows what is there, what was picked, or nothing. */
function ImageField({ current }: { current: string | null }) {
    const [preview, setPreview] = useState<string | null>(null);
    const [removed, setRemoved] = useState(false);

    useEffect(
        () => () => {
            if (preview) {
                URL.revokeObjectURL(preview);
            }
        },
        [preview],
    );

    const shown = preview ?? (removed ? null : current);

    return (
        <div className="grid gap-2">
            <Label htmlFor="offering-image">{t('Main picture')}</Label>
            <div className="flex items-center gap-3">
                <span className="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-muted">
                    {shown ? (
                        <img
                            src={shown}
                            alt=""
                            className="size-full object-cover"
                        />
                    ) : (
                        <ImagePlus
                            className="size-6 text-muted-foreground"
                            aria-hidden
                        />
                    )}
                </span>
                <div className="grid gap-2">
                    <Input
                        id="offering-image"
                        name="image"
                        type="file"
                        accept="image/*"
                        onChange={(event) => {
                            const file = event.target.files?.[0];
                            setPreview(file ? URL.createObjectURL(file) : null);
                            setRemoved(false);
                        }}
                    />
                    {current && !preview && (
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                name="remove_image"
                                value="1"
                                checked={removed}
                                onChange={(event) =>
                                    setRemoved(event.target.checked)
                                }
                                className="size-4 rounded border-input"
                            />
                            {t('Remove picture')}
                        </label>
                    )}
                </div>
            </div>
        </div>
    );
}

/** Adding or changing one product or service. */
function OfferingDialog({
    editing,
    currencies,
    defaultCurrency,
    onClose,
}: {
    editing: Editing;
    currencies: string[];
    defaultCurrency: string;
    onClose: () => void;
}) {
    const { kind, offering } = editing;
    const isService = kind === 'service';
    const action = offering ? update.form(offering.id) : store.form();

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {offering
                            ? isService
                                ? t('Edit service')
                                : t('Edit product')
                            : isService
                              ? t('Add service')
                              : t('Add product')}
                    </DialogTitle>
                    <DialogDescription>
                        {isService
                            ? t(
                                  'Visitors book a service into your calendar. You confirm each booking.',
                              )
                            : t(
                                  'Visitors send an order request. You confirm it and arrange payment and delivery.',
                              )}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    disableWhileProcessing
                    onSuccess={onClose}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            {!offering && (
                                <input type="hidden" name="type" value={kind} />
                            )}

                            <div className="grid gap-2">
                                <Label htmlFor="offering-name">
                                    {t('Name')}
                                </Label>
                                <Input
                                    id="offering-name"
                                    name="name"
                                    required
                                    maxLength={120}
                                    defaultValue={offering?.name ?? ''}
                                    placeholder={
                                        isService
                                            ? t('e.g. Consultation')
                                            : t('e.g. Gift box')
                                    }
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="offering-description">
                                    {t('Description')}
                                </Label>
                                <textarea
                                    id="offering-description"
                                    name="description"
                                    rows={3}
                                    maxLength={2000}
                                    defaultValue={offering?.description ?? ''}
                                    className={`py-2 ${fieldClasses}`}
                                />
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="offering-price">
                                        {t('Price')}
                                    </Label>
                                    <div className="flex gap-2">
                                        <select
                                            name="currency"
                                            aria-label={t('Currency')}
                                            defaultValue={
                                                offering?.currency ??
                                                defaultCurrency
                                            }
                                            className={`h-9 w-24 shrink-0 ${fieldClasses}`}
                                        >
                                            {currencies.map((code) => (
                                                <option key={code} value={code}>
                                                    {code}
                                                </option>
                                            ))}
                                        </select>
                                        <Input
                                            id="offering-price"
                                            name="price"
                                            type="number"
                                            inputMode="decimal"
                                            min="0"
                                            step="0.01"
                                            defaultValue={offering?.price ?? ''}
                                            placeholder={t('Optional')}
                                        />
                                    </div>
                                    <InputError
                                        message={
                                            errors.price ?? errors.currency
                                        }
                                    />
                                </div>

                                {isService && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="offering-duration">
                                            {t('Duration (minutes)')}
                                        </Label>
                                        <Input
                                            id="offering-duration"
                                            name="duration_minutes"
                                            type="number"
                                            min="5"
                                            max="1440"
                                            step="5"
                                            defaultValue={
                                                offering?.durationMinutes ?? ''
                                            }
                                            placeholder={t('Optional')}
                                        />
                                        <InputError
                                            message={errors.duration_minutes}
                                        />
                                    </div>
                                )}
                            </div>

                            <ImageField current={offering?.imageUrl ?? null} />
                            <InputError message={errors.image} />

                            <GalleryField
                                current={offering?.gallery ?? []}
                                hasMain={Boolean(offering?.imageUrl)}
                                error={
                                    errors.images ??
                                    Object.entries(errors).find(([key]) =>
                                        key.startsWith('images.'),
                                    )?.[1]
                                }
                            />

                            <VideoField
                                current={offering?.video ?? null}
                                currentLink={offering?.videoUrl ?? null}
                                error={errors.video ?? errors.video_url}
                            />

                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    defaultChecked={offering?.isActive ?? true}
                                    className="size-4 rounded border-input"
                                />
                                {t('Show on my card')}
                            </label>

                            <div className="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onClose}
                                >
                                    {t('Cancel')}
                                </Button>
                                <Button type="submit">
                                    {processing && (
                                        <Spinner className="size-4" />
                                    )}
                                    {t('Save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/** One list: services or products. */
function Section({
    kind,
    title,
    icon: Icon,
    empty,
    items,
    onAdd,
    onEdit,
}: {
    kind: Kind;
    title: string;
    icon: LucideIcon;
    empty: string;
    items: Offering[];
    onAdd: () => void;
    onEdit: (offering: Offering) => void;
}) {
    return (
        <section className="rounded-2xl border bg-card shadow-xs">
            <div className="flex items-center justify-between gap-3 border-b p-4">
                <h2 className="flex items-center gap-2 font-medium">
                    <Icon
                        className="size-4 text-muted-foreground"
                        aria-hidden
                    />
                    {title}
                    <span className="text-sm font-normal text-muted-foreground">
                        {items.length}
                    </span>
                </h2>
                <Button size="sm" onClick={onAdd}>
                    <Plus className="size-4" />
                    {kind === 'service' ? t('Add service') : t('Add product')}
                </Button>
            </div>

            {items.length === 0 ? (
                <p className="p-8 text-center text-sm text-muted-foreground">
                    {empty}
                </p>
            ) : (
                <ul className="divide-y">
                    {items.map((item) => {
                        const pictures =
                            item.gallery.length +
                            Number(Boolean(item.imageUrl));
                        const meta = [
                            formatPrice(item.price, item.currency),
                            formatDuration(item.durationMinutes),
                            pictures > 1
                                ? t(':count photos', { count: pictures })
                                : null,
                            item.video ? t('Video') : null,
                        ].filter(Boolean);

                        return (
                            <li
                                key={item.id}
                                className="flex items-center gap-3 p-4"
                            >
                                <span className="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted">
                                    {item.imageUrl ? (
                                        <img
                                            src={item.imageUrl}
                                            alt=""
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        <Icon
                                            className="size-5 text-muted-foreground"
                                            aria-hidden
                                        />
                                    )}
                                </span>

                                <div className="min-w-0 flex-1">
                                    <p className="flex items-center gap-2 truncate font-medium">
                                        {item.name}
                                        {!item.isActive && (
                                            <Badge variant="secondary">
                                                <EyeOff className="size-3" />
                                                {t('Hidden')}
                                            </Badge>
                                        )}
                                    </p>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {meta.length > 0
                                            ? meta.join(' · ')
                                            : t('No price')}
                                    </p>
                                </div>

                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => onEdit(item)}
                                    aria-label={t('Edit :name', {
                                        name: item.name,
                                    })}
                                >
                                    <Pencil className="size-4" />
                                </Button>
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    aria-label={t('Delete :name', {
                                        name: item.name,
                                    })}
                                    onClick={() => {
                                        if (
                                            window.confirm(
                                                t('Delete “:name”?', {
                                                    name: item.name,
                                                }),
                                            )
                                        ) {
                                            router.delete(
                                                destroy.url(item.id),
                                                { preserveScroll: true },
                                            );
                                        }
                                    }}
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            </li>
                        );
                    })}
                </ul>
            )}
        </section>
    );
}

export default function Shop({
    profileName,
    publicUrl,
    offerings,
    currencies,
    defaultCurrency,
}: Props) {
    const { props } = usePage();
    const flash = props.flash as { status?: string | null };
    const [editing, setEditing] = useState<Editing | null>(null);

    const services = offerings.filter((item) => item.type === 'service');
    const products = offerings.filter((item) => item.type === 'product');

    return (
        <>
            <Head title={t('Shop')} />

            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {t('Shop')}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {t(
                                'Services and products on :name. Visitors find them in the Shop tab of your card.',
                                { name: profileName },
                            )}
                        </p>
                    </div>

                    {offerings.some((item) => item.isActive) && (
                        <Button asChild variant="outline" size="sm">
                            <a
                                href={publicUrl}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <ExternalLink className="size-4" />
                                {t('View on my card')}
                            </a>
                        </Button>
                    )}
                </div>

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-lg border bg-card p-3 text-sm font-medium shadow-xs"
                    >
                        {flash.status}
                    </div>
                )}

                <Section
                    kind="service"
                    title={t('Services')}
                    icon={Sparkles}
                    empty={t(
                        'No services yet. Add one and visitors can book it straight into your calendar.',
                    )}
                    items={services}
                    onAdd={() =>
                        setEditing({ kind: 'service', offering: null })
                    }
                    onEdit={(offering) =>
                        setEditing({ kind: 'service', offering })
                    }
                />

                <Section
                    kind="product"
                    title={t('Products')}
                    icon={Package}
                    empty={t(
                        'No products yet. Add one and visitors can send you an order request.',
                    )}
                    items={products}
                    onAdd={() =>
                        setEditing({ kind: 'product', offering: null })
                    }
                    onEdit={(offering) =>
                        setEditing({ kind: 'product', offering })
                    }
                />
            </div>

            {editing && (
                <OfferingDialog
                    key={`${editing.kind}-${editing.offering?.id ?? 'new'}`}
                    editing={editing}
                    currencies={currencies}
                    defaultCurrency={defaultCurrency}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}

Shop.layout = {
    breadcrumbs: [{ title: 'Shop', href: index() }],
};
