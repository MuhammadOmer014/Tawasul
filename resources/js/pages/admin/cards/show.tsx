import { Form, Link } from '@inertiajs/react';
import {
    Ban,
    Check,
    Copy,
    CreditCard,
    IdCard,
    Link2,
    Mail,
    Plus,
    ShieldCheck,
} from 'lucide-react';
import {
    AdminPage,
    EmptyState,
    Fact,
    PageHeader,
    Panel,
    PersonAvatar,
    StatusBadge,
    cardTone,
    cardTypeLabel,
    selectClass,
} from '@/components/admin/admin-ui';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';
import { dashboard } from '@/routes/admin';
import { block, index, resend, show, unblock } from '@/routes/admin/cards';
import { store as storeProfile } from '@/routes/admin/cards/profiles';
import { show as showUser } from '@/routes/admin/users';
import type { AdminCard, AdminCardProfile } from '@/types';

type Card = AdminCard & {
    activationUrl: string;
    profiles: AdminCardProfile[];
};

export default function CardShow({ card }: { card: Card }) {
    const [copied, copy] = useClipboard();
    const isBlocked = card.status === 'blocked';

    return (
        <AdminPage title={card.serial}>
            <PageHeader
                icon={CreditCard}
                title={<span className="font-mono">{card.serial}</span>}
                meta={
                    <StatusBadge tone={cardTone[card.status]}>
                        {card.statusLabel}
                    </StatusBadge>
                }
                description={<IssuedLine card={card} />}
                actions={
                    <>
                        {card.status === 'pending' && (
                            <Form
                                {...resend.form(card.id)}
                                options={{ preserveScroll: true }}
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        {processing ? (
                                            <Spinner className="size-4" />
                                        ) : (
                                            <Mail className="size-4" />
                                        )}
                                        {t('Resend email')}
                                    </Button>
                                )}
                            </Form>
                        )}

                        <Form
                            {...(isBlocked
                                ? unblock.form(card.id)
                                : block.form(card.id))}
                            options={{ preserveScroll: true }}
                            onBefore={() =>
                                isBlocked ||
                                confirm(
                                    t(
                                        'Block card :serial? Taps on it will stop working.',
                                        { serial: card.serial },
                                    ),
                                )
                            }
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    variant={
                                        isBlocked ? 'outline' : 'destructive'
                                    }
                                    disabled={processing}
                                >
                                    {isBlocked ? (
                                        <ShieldCheck className="size-4" />
                                    ) : (
                                        <Ban className="size-4" />
                                    )}
                                    {isBlocked
                                        ? t('Unblock card')
                                        : t('Block card')}
                                </Button>
                            )}
                        </Form>
                    </>
                }
            />

            <div className="grid gap-4 lg:grid-cols-3">
                <div className="flex flex-col gap-4 lg:col-span-2">
                    <Panel title={t('Details')}>
                        <dl className="grid gap-5 sm:grid-cols-2">
                            <Fact
                                label={t('Issued to')}
                                value={card.issuedToName}
                            />
                            <Fact
                                label={t('Recipient email')}
                                value={card.issuedToEmail}
                            />
                            <Fact
                                label={t('Holder')}
                                value={
                                    card.holder && (
                                        <Link
                                            href={showUser(card.holder.id)}
                                            className="inline-flex items-center gap-2 hover:underline"
                                        >
                                            <PersonAvatar
                                                name={card.holder.name}
                                                className="size-6"
                                            />
                                            {card.holder.name}
                                        </Link>
                                    )
                                }
                            />
                            <Fact
                                label={t('Activated')}
                                value={card.activatedAt}
                            />
                        </dl>
                    </Panel>

                    {card.status === 'pending' && (
                        <Panel
                            title={t('Activation link')}
                            description={t(
                                'Send this to the recipient if the email went astray.',
                            )}
                        >
                            <div className="flex gap-2">
                                <div className="relative flex-1">
                                    <Link2 className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        readOnly
                                        value={card.activationUrl}
                                        className="ps-9 font-mono text-xs"
                                        onFocus={(event) =>
                                            event.target.select()
                                        }
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => copy(card.activationUrl)}
                                >
                                    {copied ? (
                                        <Check className="size-4" />
                                    ) : (
                                        <Copy className="size-4" />
                                    )}
                                    {copied ? t('Copied') : t('Copy')}
                                </Button>
                            </div>
                            <p className="mt-2 text-xs text-muted-foreground">
                                {t(
                                    'The activation code is not in this link. It goes only in the email, so an intercepted link alone cannot claim the card.',
                                )}
                            </p>
                        </Panel>
                    )}

                    <Panel
                        flush
                        title={t('Profiles on this card')}
                        description={t(':count of them', {
                            count: card.profiles.length,
                        })}
                    >
                        {card.profiles.length === 0 ? (
                            <EmptyState
                                icon={IdCard}
                                title={t('No profiles on this card yet')}
                            />
                        ) : (
                            <ul className="divide-y">
                                {card.profiles.map((profile) => (
                                    <li
                                        key={profile.id}
                                        className="flex items-center gap-3 px-5 py-3"
                                    >
                                        <PersonAvatar name={profile.name} />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">
                                                {profile.name}
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground capitalize">
                                                {profile.title ?? t('No title')}{' '}
                                                ·{' '}
                                                {profile.type === 'business'
                                                    ? t('Business')
                                                    : profile.type ===
                                                        'personal'
                                                      ? t('Personal')
                                                      : profile.type}
                                            </p>
                                        </div>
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
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>

                <Panel
                    title={t('Add a profile')}
                    description={t('One at a time.')}
                >
                    {card.holder === null ? (
                        <p className="rounded-lg bg-muted p-3 text-sm text-muted-foreground">
                            {t(
                                'Profiles can be added once the card has been activated by its recipient.',
                            )}
                        </p>
                    ) : (
                        <Form
                            {...storeProfile.form(card.id)}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            disableWhileProcessing
                            className="grid gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            {t('Name')}
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            required
                                            placeholder={t('Profile name')}
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="title">
                                            {t('Job title')}
                                        </Label>
                                        <Input
                                            id="title"
                                            name="title"
                                            placeholder={t('Optional')}
                                        />
                                        <InputError message={errors.title} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="profile-type">
                                            {t('Type')}
                                        </Label>
                                        <select
                                            id="profile-type"
                                            name="type"
                                            defaultValue="personal"
                                            className={selectClass}
                                        >
                                            <option value="personal">
                                                {t('Personal')}
                                            </option>
                                            <option value="business">
                                                {t('Business')}
                                            </option>
                                        </select>
                                        <InputError message={errors.type} />
                                    </div>

                                    <Button type="submit">
                                        {processing ? (
                                            <Spinner className="size-4" />
                                        ) : (
                                            <Plus className="size-4" />
                                        )}
                                        {t('Add profile')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </Panel>
            </div>
        </AdminPage>
    );
}

/** What kind of card this is, who issued it and when, as one sentence. */
function IssuedLine({ card }: { card: Card }) {
    const type = cardTypeLabel(card.type);

    if (card.issuedBy) {
        return card.createdAt
            ? t(':type card · issued by :issuer on :date', {
                  type,
                  issuer: card.issuedBy,
                  date: card.createdAt,
              })
            : t(':type card · issued by :issuer', {
                  type,
                  issuer: card.issuedBy,
              });
    }

    return card.createdAt
        ? t(':type card · issued by an earlier import on :date', {
              type,
              date: card.createdAt,
          })
        : t(':type card · issued by an earlier import', { type });
}

CardShow.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Cards', href: index() },
        { title: 'Card', href: show(0) },
    ],
};
