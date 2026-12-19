import { Form, Link } from '@inertiajs/react';
import {
    Ban,
    CreditCard,
    ExternalLink,
    IdCard,
    ShieldCheck,
    UserRound,
} from 'lucide-react';
import {
    AdminPage,
    EmptyState,
    Fact,
    Panel,
    PersonAvatar,
    StatusBadge,
    cardTone,
    selectClass,
} from '@/components/admin/admin-ui';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { dashboard } from '@/routes/admin';
import { show as showCard } from '@/routes/admin/cards';
import { block, index, role, unblock } from '@/routes/admin/users';
import type { Option } from '@/types';

type AdminUserDetail = {
    id: number;
    name: string;
    email: string;
    username: string | null;
    role: string;
    roleLabel: string;
    isBlocked: boolean;
    isSuperAdmin: boolean;
    onboardingStep: string;
    accountType: string | null;
    joinedAt: string | null;
    cardCount: number;
    profileCount: number;
    cards: {
        id: number;
        serial: string;
        status: string;
        statusLabel: string;
    }[];
    profiles: {
        id: number;
        name: string;
        title: string | null;
        isActive: boolean;
    }[];
};

export default function UserShow({
    user,
    roles,
}: {
    user: AdminUserDetail;
    roles: Option[];
}) {
    return (
        <AdminPage title={user.name}>
            {/* Identity banner */}
            <section className="overflow-hidden rounded-xl border bg-card shadow-xs">
                <div className="h-20 border-b bg-muted" />
                <div className="flex flex-wrap items-end justify-between gap-4 px-5 pb-5">
                    <div className="-mt-8 flex items-end gap-4">
                        <PersonAvatar
                            name={user.name}
                            className="size-16 border-4 border-card text-base shadow-sm"
                        />
                        <div className="pb-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="text-xl font-semibold tracking-tight">
                                    {user.name}
                                </h1>
                                <StatusBadge
                                    tone={user.isBlocked ? 'danger' : 'success'}
                                >
                                    {user.isBlocked
                                        ? t('Blocked')
                                        : t('Active')}
                                </StatusBadge>
                                <StatusBadge
                                    tone={
                                        user.isSuperAdmin ? 'info' : 'neutral'
                                    }
                                >
                                    {user.roleLabel}
                                </StatusBadge>
                            </div>
                            <p className="text-sm text-muted-foreground">
                                {user.email}
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        {user.username && (
                            <Button variant="outline" asChild>
                                <a
                                    href={`/@${user.username}`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <ExternalLink className="size-4" />
                                    {t('Public page')}
                                </a>
                            </Button>
                        )}
                        {!user.isSuperAdmin && (
                            <Form
                                {...(user.isBlocked
                                    ? unblock.form(user.id)
                                    : block.form(user.id))}
                                options={{ preserveScroll: true }}
                                onBefore={() =>
                                    user.isBlocked ||
                                    confirm(
                                        t(
                                            'Block :name? They will be signed out and unable to sign in.',
                                            { name: user.name },
                                        ),
                                    )
                                }
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        variant={
                                            user.isBlocked
                                                ? 'outline'
                                                : 'destructive'
                                        }
                                        disabled={processing}
                                    >
                                        {user.isBlocked ? (
                                            <ShieldCheck className="size-4" />
                                        ) : (
                                            <Ban className="size-4" />
                                        )}
                                        {user.isBlocked
                                            ? t('Reactivate')
                                            : t('Block account')}
                                    </Button>
                                )}
                            </Form>
                        )}
                    </div>
                </div>
            </section>

            <div className="grid gap-4 lg:grid-cols-3">
                <Panel className="lg:col-span-2" title={t('Account')}>
                    <dl className="grid gap-5 sm:grid-cols-3">
                        <Fact
                            label={t('Handle')}
                            value={user.username ? `@${user.username}` : null}
                        />
                        <Fact label={t('Card type')} value={user.accountType} />
                        <Fact
                            label={t('Onboarding')}
                            value={user.onboardingStep}
                        />
                        <Fact label={t('Joined')} value={user.joinedAt} />
                        <Fact
                            label={t('Cards')}
                            value={String(user.cardCount)}
                        />
                        <Fact
                            label={t('Profiles')}
                            value={String(user.profileCount)}
                        />
                    </dl>
                </Panel>

                <Panel
                    title={t('Role')}
                    description={t('What they may do on the platform.')}
                >
                    {user.isSuperAdmin ? (
                        <p className="rounded-lg bg-muted p-3 text-sm text-muted-foreground">
                            {t('A super admin cannot be changed from here.')}
                        </p>
                    ) : (
                        <Form
                            {...role.form(user.id)}
                            options={{ preserveScroll: true }}
                            className="grid gap-3"
                        >
                            {({ processing }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="role">
                                            {t('Role')}
                                        </Label>
                                        <select
                                            id="role"
                                            name="role"
                                            defaultValue={user.role}
                                            className={selectClass}
                                        >
                                            {roles.map((option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <Button
                                        type="submit"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        {processing && (
                                            <Spinner className="size-4" />
                                        )}
                                        {t('Save role')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </Panel>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <Panel
                    flush
                    title={t('Cards')}
                    description={t('Cards this person holds')}
                >
                    {user.cards.length === 0 ? (
                        <EmptyState
                            icon={CreditCard}
                            title={t('No cards')}
                            description={t('This account signed itself up.')}
                        />
                    ) : (
                        <ul className="divide-y">
                            {user.cards.map((card) => (
                                <li key={card.id}>
                                    <Link
                                        href={showCard(card.id)}
                                        className="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-muted/50"
                                    >
                                        <span className="flex size-9 items-center justify-center rounded-lg bg-muted">
                                            <CreditCard className="size-4 text-muted-foreground" />
                                        </span>
                                        <span className="flex-1 font-mono text-sm font-medium">
                                            {card.serial}
                                        </span>
                                        <StatusBadge
                                            tone={
                                                cardTone[card.status] ??
                                                'neutral'
                                            }
                                        >
                                            {card.statusLabel}
                                        </StatusBadge>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                <Panel
                    flush
                    title={t('Profiles')}
                    description={t('Who they present as')}
                >
                    {user.profiles.length === 0 ? (
                        <EmptyState
                            icon={IdCard}
                            title={t('No profiles yet')}
                        />
                    ) : (
                        <ul className="divide-y">
                            {user.profiles.map((profile) => (
                                <li
                                    key={profile.id}
                                    className="flex items-center gap-3 px-5 py-3"
                                >
                                    <span className="flex size-9 items-center justify-center rounded-lg bg-muted">
                                        <UserRound className="size-4 text-muted-foreground" />
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium">
                                            {profile.name}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {profile.title ?? t('No title')}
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
        </AdminPage>
    );
}

UserShow.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Users', href: index() },
    ],
};
