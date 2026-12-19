import { Form, Head, router, usePage } from '@inertiajs/react';
import {
    Ban,
    Check,
    Copy,
    CreditCard,
    ExternalLink,
    Mail,
    MoreHorizontal,
    Pencil,
    Search,
    ShieldCheck,
    Trash2,
    UserPlus,
    Users,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import CompanyHeader from '@/components/company/company-header';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import {
    toggle as toggleCard,
    update as updateCard,
} from '@/routes/company/cards';
import {
    block,
    bulk,
    destroy,
    index,
    invite,
    store,
    unblock,
    update,
} from '@/routes/company/team';
import type { PhoneCountry } from '@/types/public-profile';

type MemberCard = {
    id: number;
    name: string;
    title: string | null;
    email: string | null;
    phoneCountry: string | null;
    phoneNumber: string | null;
    location: string | null;
    avatarUrl: string | null;
    isActive: boolean;
    url: string;
    card: { serial: string; status: string } | null;
};

type Member = {
    id: number;
    name: string | null;
    email: string | null;
    role: string;
    jobTitle: string | null;
    departmentId: number | null;
    department: string | null;
    status: 'active' | 'invited' | 'blocked';
    isOwner: boolean;
    isYou: boolean;
    ownAccount: boolean;
    invitedAt: string | null;
    inviteExpired: boolean;
    profiles: MemberCard[];
};

type Department = { id: number; name: string };

type Props = {
    company: {
        id: number;
        name: string;
        industry: string | null;
        logoUrl: string | null;
    };
    members: Member[];
    departments: Department[];
    roles: string[];
    countries: PhoneCountry[];
    inviteLink: { email: string; url: string } | null;
    bulkInvite: BulkResult | null;
};

type BulkResult = {
    links: { email: string; url: string }[];
    skipped: { line: string; reason: string }[];
};

const ROLE_LABELS: Record<string, string> = {
    member: 'Member',
    manager: 'Manager',
    admin: 'Admin',
};

const STATUS: Record<Member['status'], { label: string; tone: string }> = {
    active: {
        label: 'Active',
        tone: 'bg-success-soft text-success',
    },
    invited: {
        label: 'Invited',
        tone: 'bg-warning-soft text-warning',
    },
    blocked: {
        label: 'Blocked',
        tone: 'bg-danger-soft text-danger',
    },
};

const CARD_STATUS: Record<string, string> = {
    pending: 'Not activated',
    active: 'Activated',
    blocked: 'Blocked',
};

const fieldClasses =
    'h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

function initials(name: string | null): string {
    return (name ?? '?')
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}

/** Role, job title and department: shared by inviting and editing. */
function PlaceFields({
    roles,
    departments,
    member,
    errors,
    lockRole,
}: {
    roles: string[];
    departments: Department[];
    member?: Member;
    errors: Record<string, string | undefined>;
    lockRole?: boolean;
}) {
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="member-role">{t('Role')}</Label>
                    <select
                        id="member-role"
                        name="role"
                        defaultValue={member?.role ?? 'member'}
                        disabled={lockRole}
                        className={fieldClasses}
                    >
                        {roles.map((role) => (
                            <option key={role} value={role}>
                                {t(ROLE_LABELS[role] ?? role)}
                            </option>
                        ))}
                    </select>
                    {lockRole && (
                        <input type="hidden" name="role" value="admin" />
                    )}
                    <InputError message={errors.role} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="member-department">{t('Department')}</Label>
                    <select
                        id="member-department"
                        name="department_id"
                        defaultValue={member?.departmentId ?? ''}
                        className={fieldClasses}
                    >
                        <option value="">{t('No department')}</option>
                        {departments.map((department) => (
                            <option key={department.id} value={department.id}>
                                {department.name}
                            </option>
                        ))}
                    </select>
                    <InputError message={errors.department_id} />
                </div>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="member-title">{t('Job title')}</Label>
                <Input
                    id="member-title"
                    name="job_title"
                    maxLength={120}
                    defaultValue={member?.jobTitle ?? ''}
                    placeholder={t('e.g. Sales Manager')}
                />
                <InputError message={errors.job_title} />
            </div>

            <p className="text-xs text-muted-foreground">
                {t(
                    'Admins can manage the team, departments and company settings. Managers and members manage only their own card.',
                )}
            </p>
        </>
    );
}

function InviteDialog({
    roles,
    departments,
    onClose,
}: {
    roles: string[];
    departments: Department[];
    onClose: () => void;
}) {
    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{t('Invite a team member')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'They get an email with a setup link to choose a password and build their card. Someone who already has an account is added straight away.',
                        )}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...store.form()}
                    options={{ preserveScroll: true }}
                    disableWhileProcessing
                    onSuccess={onClose}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="invite-name">
                                        {t('Name')}
                                    </Label>
                                    <Input
                                        id="invite-name"
                                        name="name"
                                        maxLength={120}
                                        placeholder={t('Optional')}
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="invite-email">
                                        {t('Email')}
                                    </Label>
                                    <Input
                                        id="invite-email"
                                        name="email"
                                        type="email"
                                        required
                                        placeholder={t('them@example.com')}
                                    />
                                    <InputError message={errors.email} />
                                </div>
                            </div>

                            <PlaceFields
                                roles={roles}
                                departments={departments}
                                errors={errors}
                            />

                            <div className="flex justify-end gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onClose}
                                >
                                    {t('Cancel')}
                                </Button>
                                <Button type="submit">
                                    {processing ? (
                                        <Spinner className="size-4" />
                                    ) : (
                                        <Mail className="size-4" />
                                    )}
                                    {t('Send setup link')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function EditMemberDialog({
    member,
    roles,
    departments,
    onClose,
}: {
    member: Member;
    roles: string[];
    departments: Department[];
    onClose: () => void;
}) {
    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{member.name}</DialogTitle>
                    <DialogDescription>{member.email}</DialogDescription>
                </DialogHeader>

                <Form
                    {...update.form(member.id)}
                    options={{ preserveScroll: true }}
                    disableWhileProcessing
                    onSuccess={onClose}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <PlaceFields
                                roles={roles}
                                departments={departments}
                                member={member}
                                errors={errors}
                                lockRole={member.isOwner}
                            />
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

/** One of a teammate's cards: open, take offline, or change its details. */
function CardPanel({
    card,
    countries,
}: {
    card: MemberCard;
    countries: PhoneCountry[];
}) {
    const [editing, setEditing] = useState(false);

    return (
        <div className="rounded-xl border p-4">
            <div className="flex flex-wrap items-center gap-3">
                <span className="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted text-sm font-semibold text-muted-foreground">
                    {card.avatarUrl ? (
                        <img
                            src={card.avatarUrl}
                            alt=""
                            className="size-full object-cover"
                        />
                    ) : (
                        initials(card.name)
                    )}
                </span>
                <div className="min-w-0 flex-1">
                    <p className="truncate font-medium">{card.name}</p>
                    <p className="truncate text-sm text-muted-foreground">
                        {card.title ?? t('No title')}
                        {card.card &&
                            ` · ${card.card.serial} · ${t(CARD_STATUS[card.card.status] ?? card.card.status)}`}
                    </p>
                </div>
                <Badge
                    variant="secondary"
                    className={
                        card.isActive
                            ? STATUS.active.tone
                            : 'bg-muted text-muted-foreground'
                    }
                >
                    {card.isActive ? t('Live') : t('Offline')}
                </Badge>
            </div>

            <div className="mt-3 flex flex-wrap gap-2">
                <Button asChild size="sm" variant="outline">
                    <a href={card.url} target="_blank" rel="noreferrer">
                        <ExternalLink className="size-4" />
                        {t('Open card')}
                    </a>
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => setEditing((open) => !open)}
                >
                    <Pencil className="size-4" />
                    {t('Edit details')}
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() =>
                        router.post(
                            toggleCard.url(card.id),
                            {},
                            { preserveScroll: true },
                        )
                    }
                >
                    {card.isActive ? t('Take offline') : t('Put live')}
                </Button>
            </div>

            {editing && (
                <Form
                    {...updateCard.form(card.id)}
                    options={{ preserveScroll: true }}
                    disableWhileProcessing
                    onSuccess={() => setEditing(false)}
                    className="mt-4 grid gap-3 border-t pt-4 sm:grid-cols-2"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor={`card-name-${card.id}`}>
                                    {t('Name')}
                                </Label>
                                <Input
                                    id={`card-name-${card.id}`}
                                    name="name"
                                    required
                                    defaultValue={card.name}
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor={`card-title-${card.id}`}>
                                    {t('Title on the card')}
                                </Label>
                                <Input
                                    id={`card-title-${card.id}`}
                                    name="title"
                                    defaultValue={card.title ?? ''}
                                />
                                <InputError message={errors.title} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor={`card-email-${card.id}`}>
                                    {t('Email')}
                                </Label>
                                <Input
                                    id={`card-email-${card.id}`}
                                    name="email"
                                    type="email"
                                    defaultValue={card.email ?? ''}
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor={`card-phone-${card.id}`}>
                                    {t('Phone number')}
                                </Label>
                                <div className="flex gap-2">
                                    <select
                                        name="phone_country"
                                        aria-label={t('Country dialling code')}
                                        defaultValue={card.phoneCountry ?? 'AE'}
                                        className={`w-28 shrink-0 ${fieldClasses}`}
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
                                        id={`card-phone-${card.id}`}
                                        name="phone_number"
                                        type="tel"
                                        defaultValue={card.phoneNumber ?? ''}
                                    />
                                </div>
                                <InputError
                                    message={
                                        errors.phone_number ??
                                        errors.phone_country
                                    }
                                />
                            </div>
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor={`card-location-${card.id}`}>
                                    {t('Location')}
                                </Label>
                                <Input
                                    id={`card-location-${card.id}`}
                                    name="location"
                                    defaultValue={card.location ?? ''}
                                />
                                <InputError message={errors.location} />
                            </div>
                            <div className="sm:col-span-2">
                                <Button type="submit" size="sm">
                                    {processing && (
                                        <Spinner className="size-4" />
                                    )}
                                    {t('Save card')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            )}
        </div>
    );
}

function CardsDialog({
    member,
    countries,
    onClose,
}: {
    member: Member;
    countries: PhoneCountry[];
    onClose: () => void;
}) {
    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {t(':name’s cards', { name: member.name ?? '' })}
                    </DialogTitle>
                    <DialogDescription>
                        {t(
                            'The cards they carry for the company. They show the company name and logo.',
                        )}
                    </DialogDescription>
                </DialogHeader>

                {member.profiles.length === 0 ? (
                    <p className="rounded-xl border p-6 text-center text-sm text-muted-foreground">
                        {member.status === 'invited'
                            ? t(
                                  'Their card is created when they use their setup link.',
                              )
                            : t('No company card yet.')}
                    </p>
                ) : (
                    <div className="grid gap-3">
                        {member.profiles.map((card) => (
                            <CardPanel
                                key={card.id}
                                card={card}
                                countries={countries}
                            />
                        ))}
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}

/** A setup link that was just sent, to copy or share by hand. */
function BulkInviteDialog({
    roles,
    departments,
    onClose,
}: {
    roles: string[];
    departments: Department[];
    onClose: () => void;
}) {
    const [entries, setEntries] = useState('');
    const count = entries
        .split(/\r?\n/)
        .filter((line) => line.includes('@')).length;

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{t('Invite several people')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'One person per line, as “Name, email” or just the email. You can paste a column straight from a spreadsheet. Everyone gets the role and department chosen below.',
                        )}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...bulk.form()}
                    options={{ preserveScroll: true }}
                    disableWhileProcessing
                    onSuccess={onClose}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="bulk-entries">
                                    {t('People')}
                                </Label>
                                <textarea
                                    id="bulk-entries"
                                    name="entries"
                                    required
                                    rows={7}
                                    value={entries}
                                    onChange={(event) =>
                                        setEntries(event.target.value)
                                    }
                                    placeholder={
                                        'Rami Nassar, rami@example.com\nlina@example.com'
                                    }
                                    className="min-h-32 w-full rounded-md border border-input bg-transparent px-3 py-2 font-mono text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                />
                                <InputError message={errors.entries} />
                            </div>

                            <PlaceFields
                                roles={roles}
                                departments={departments}
                                errors={errors}
                            />

                            <div className="flex items-center justify-end gap-2">
                                <span className="me-auto text-sm text-muted-foreground">
                                    {count === 1
                                        ? t(':count person', { count })
                                        : t(':count people', { count })}
                                </span>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onClose}
                                >
                                    {t('Cancel')}
                                </Button>
                                <Button type="submit" disabled={count === 0}>
                                    {processing ? (
                                        <Spinner className="size-4" />
                                    ) : (
                                        <Mail className="size-4" />
                                    )}
                                    {t('Send invites')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/** What a bulk invite did: each new setup link, and the lines left out. */
function BulkInviteNotice({ result }: { result: BulkResult }) {
    const [copied, setCopied] = useState(false);
    const all = result.links
        .map((link) => `${link.email}: ${link.url}`)
        .join('\n');

    return (
        <div className="grid gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-950 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-100">
            {result.links.length > 0 && (
                <>
                    <div className="flex flex-wrap items-center gap-3">
                        <Mail className="size-4 shrink-0" aria-hidden />
                        <p className="min-w-0 flex-1 font-medium">
                            {t(
                                'Setup links were emailed. You can also send them yourself:',
                            )}
                        </p>
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => {
                                void navigator.clipboard.writeText(all);
                                setCopied(true);
                            }}
                        >
                            {copied ? (
                                <Check className="size-4" />
                            ) : (
                                <Copy className="size-4" />
                            )}
                            {copied ? t('Copied') : t('Copy all links')}
                        </Button>
                    </div>
                    <ul className="grid max-h-48 gap-1 overflow-y-auto">
                        {result.links.map((link) => (
                            <li
                                key={link.email}
                                className="flex items-center gap-2"
                            >
                                <span className="min-w-0 flex-1 truncate">
                                    {link.email}
                                </span>
                                <button
                                    type="button"
                                    onClick={() =>
                                        void navigator.clipboard.writeText(
                                            link.url,
                                        )
                                    }
                                    className="shrink-0 text-xs underline underline-offset-2 opacity-80 hover:opacity-100"
                                >
                                    {t('Copy link')}
                                </button>
                                <a
                                    href={`https://wa.me/?text=${encodeURIComponent(link.url)}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="shrink-0 text-xs underline underline-offset-2 opacity-80 hover:opacity-100"
                                >
                                    WhatsApp
                                </a>
                            </li>
                        ))}
                    </ul>
                </>
            )}

            {result.skipped.length > 0 && (
                <div
                    className={cn(
                        result.links.length > 0 &&
                            'border-t border-sky-200 pt-3 dark:border-sky-900',
                    )}
                >
                    <p className="mb-1 font-medium">{t('Skipped')}</p>
                    <ul className="grid gap-0.5 text-xs">
                        {result.skipped.map((item) => (
                            <li key={item.line}>
                                <span className="font-mono">{item.line}</span>{' '}
                                <span className="opacity-80">
                                    · {item.reason}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}

function InviteLinkNotice({ link }: { link: { email: string; url: string } }) {
    const [copied, setCopied] = useState(false);

    return (
        <div className="flex flex-wrap items-center gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-950 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-100">
            <Mail className="size-4 shrink-0" aria-hidden />
            <div className="min-w-0 flex-1">
                <p className="font-medium">
                    {t('Setup link for :email', { email: link.email })}
                </p>
                <p className="truncate text-xs opacity-80">{link.url}</p>
            </div>
            <Button
                size="sm"
                variant="outline"
                onClick={() => {
                    void navigator.clipboard.writeText(link.url);
                    setCopied(true);
                }}
            >
                {copied ? (
                    <Check className="size-4" />
                ) : (
                    <Copy className="size-4" />
                )}
                {copied ? t('Copied') : t('Copy link')}
            </Button>
            <Button asChild size="sm" variant="outline">
                <a
                    href={`https://wa.me/?text=${encodeURIComponent(link.url)}`}
                    target="_blank"
                    rel="noreferrer"
                >
                    WhatsApp
                </a>
            </Button>
        </div>
    );
}

type Filter = 'all' | Member['status'];

export default function Team({
    company,
    members,
    departments,
    roles,
    countries,
    inviteLink,
    bulkInvite,
}: Props) {
    const { props } = usePage();
    const flash = props.flash as {
        status?: string | null;
        error?: string | null;
    };

    const [inviting, setInviting] = useState(false);
    const [bulkInviting, setBulkInviting] = useState(false);
    const [editing, setEditing] = useState<Member | null>(null);
    const [managing, setManaging] = useState<number | null>(null);
    const [filter, setFilter] = useState<Filter>('all');
    const [department, setDepartment] = useState('');
    const [query, setQuery] = useState('');

    const counts = {
        all: members.length,
        active: members.filter((m) => m.status === 'active').length,
        invited: members.filter((m) => m.status === 'invited').length,
        blocked: members.filter((m) => m.status === 'blocked').length,
    };

    const shown = useMemo(() => {
        const needle = query.trim().toLowerCase();

        return members.filter(
            (member) =>
                (filter === 'all' || member.status === filter) &&
                (department === '' ||
                    String(member.departmentId ?? 'none') === department) &&
                (needle === '' ||
                    `${member.name} ${member.email} ${member.jobTitle ?? ''}`
                        .toLowerCase()
                        .includes(needle)),
        );
    }, [members, filter, department, query]);

    // Kept by id, so the dialog shows fresh data after each save.
    const managed = members.find((member) => member.id === managing) ?? null;

    const post = (url: string, confirmText?: string) => {
        if (confirmText && !window.confirm(confirmText)) {
            return;
        }

        router.post(url, {}, { preserveScroll: true });
    };

    return (
        <>
            <Head title={t('Team')} />

            <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <CompanyHeader
                    name={company.name}
                    logoUrl={company.logoUrl}
                    subtitle={[
                        counts.all === 1
                            ? t(':count person', { count: 1 })
                            : t(':count people', { count: counts.all }),
                        company.industry,
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                    active="team"
                    action={
                        <div className="flex flex-wrap gap-2">
                            <Button
                                variant="outline"
                                onClick={() => setBulkInviting(true)}
                            >
                                <Users className="size-4" />
                                {t('Invite several')}
                            </Button>
                            <Button onClick={() => setInviting(true)}>
                                <UserPlus className="size-4" />
                                {t('Invite member')}
                            </Button>
                        </div>
                    }
                />

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-lg border bg-card p-3 text-sm font-medium shadow-xs"
                    >
                        {flash.status}
                    </div>
                )}

                {flash.error && (
                    <div
                        role="alert"
                        className="rounded-lg border border-destructive/40 bg-card p-3 text-sm font-medium text-destructive"
                    >
                        {flash.error}
                    </div>
                )}

                {inviteLink && <InviteLinkNotice link={inviteLink} />}

                {bulkInvite && <BulkInviteNotice result={bulkInvite} />}

                <div className="flex flex-wrap items-center gap-3">
                    <div className="flex gap-1 rounded-lg bg-muted p-1">
                        {(
                            [
                                ['all', t('All')],
                                ['active', t('Active')],
                                ['invited', t('Invited')],
                                ['blocked', t('Blocked')],
                            ] as const
                        ).map(([key, label]) => (
                            <button
                                key={key}
                                type="button"
                                aria-pressed={filter === key}
                                onClick={() => setFilter(key)}
                                className={cn(
                                    'rounded-md px-3 py-1.5 text-sm font-medium transition-colors',
                                    filter === key
                                        ? 'bg-card shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {label}{' '}
                                <span className="text-muted-foreground">
                                    {counts[key]}
                                </span>
                            </button>
                        ))}
                    </div>

                    {departments.length > 0 && (
                        <select
                            aria-label={t('Department')}
                            value={department}
                            onChange={(event) =>
                                setDepartment(event.target.value)
                            }
                            className={fieldClasses}
                        >
                            <option value="">{t('All departments')}</option>
                            {departments.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name}
                                </option>
                            ))}
                            <option value="none">{t('No department')}</option>
                        </select>
                    )}

                    <div className="relative ms-auto w-full sm:w-64">
                        <Search
                            className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden
                        />
                        <Input
                            type="search"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder={t('Search the team')}
                            aria-label={t('Search the team')}
                            className="ps-9"
                        />
                    </div>
                </div>

                <ul className="divide-y rounded-2xl border bg-card shadow-xs">
                    {shown.length === 0 && (
                        <li className="p-10 text-center text-sm text-muted-foreground">
                            {members.length <= 1
                                ? t(
                                      'Nobody else is on the team yet. Invite your colleagues to give them their own cards.',
                                  )
                                : t('Nobody matches.')}
                        </li>
                    )}

                    {shown.map((member) => {
                        const avatar = member.profiles[0]?.avatarUrl;
                        const live = member.profiles.filter(
                            (card) => card.isActive,
                        ).length;

                        return (
                            <li
                                key={member.id}
                                className={cn(
                                    'flex flex-wrap items-center gap-4 p-4',
                                    member.status === 'blocked' && 'opacity-70',
                                )}
                            >
                                <span className="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted text-sm font-semibold text-muted-foreground">
                                    {avatar ? (
                                        <img
                                            src={avatar}
                                            alt=""
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        initials(member.name)
                                    )}
                                </span>

                                <div className="min-w-48 flex-1">
                                    <p className="flex flex-wrap items-center gap-2 font-medium">
                                        {member.name}
                                        {member.isOwner && (
                                            <Badge variant="outline">
                                                <ShieldCheck className="size-3" />
                                                {t('Owner')}
                                            </Badge>
                                        )}
                                        {member.isYou && (
                                            <span className="text-xs font-normal text-muted-foreground">
                                                ({t('you')})
                                            </span>
                                        )}
                                    </p>
                                    <p className="truncate text-sm text-muted-foreground">
                                        {member.email}
                                    </p>
                                </div>

                                <div className="w-40 text-sm">
                                    <p className="truncate">
                                        {member.jobTitle ?? '—'}
                                    </p>
                                    <p className="truncate text-muted-foreground">
                                        {member.department ??
                                            t('No department')}
                                    </p>
                                </div>

                                <div className="flex w-56 flex-wrap items-center gap-1.5">
                                    <Badge variant="secondary">
                                        {t(
                                            ROLE_LABELS[member.role] ??
                                                member.role,
                                        )}
                                    </Badge>
                                    <Badge
                                        variant="secondary"
                                        className={STATUS[member.status].tone}
                                    >
                                        {t(STATUS[member.status].label)}
                                    </Badge>
                                    {member.status === 'invited' &&
                                        member.inviteExpired && (
                                            <span className="text-xs text-destructive">
                                                {t('Link expired')}
                                            </span>
                                        )}
                                </div>

                                <button
                                    type="button"
                                    onClick={() => setManaging(member.id)}
                                    className="flex w-28 items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                                >
                                    <CreditCard
                                        className="size-4"
                                        aria-hidden
                                    />
                                    {member.profiles.length === 0
                                        ? t('No card')
                                        : t(':live of :count live', {
                                              live,
                                              count: member.profiles.length,
                                          })}
                                </button>

                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            aria-label={t('Actions for :name', {
                                                name: member.name ?? '',
                                            })}
                                        >
                                            <MoreHorizontal className="size-4" />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <DropdownMenuItem
                                            onSelect={() => setEditing(member)}
                                        >
                                            <Pencil className="size-4" />
                                            {t('Edit role and department')}
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                setManaging(member.id)
                                            }
                                        >
                                            <CreditCard className="size-4" />
                                            {t('Manage cards')}
                                        </DropdownMenuItem>
                                        {member.status === 'invited' && (
                                            <DropdownMenuItem
                                                onSelect={() =>
                                                    post(invite.url(member.id))
                                                }
                                            >
                                                <Mail className="size-4" />
                                                {t('Send setup link again')}
                                            </DropdownMenuItem>
                                        )}
                                        {!member.isOwner && !member.isYou && (
                                            <>
                                                <DropdownMenuSeparator />
                                                {member.status === 'blocked' ? (
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            post(
                                                                unblock.url(
                                                                    member.id,
                                                                ),
                                                            )
                                                        }
                                                    >
                                                        <Check className="size-4" />
                                                        {t('Unblock')}
                                                    </DropdownMenuItem>
                                                ) : (
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            post(
                                                                block.url(
                                                                    member.id,
                                                                ),
                                                                member.ownAccount
                                                                    ? t(
                                                                          'Block :name? Their company cards go offline until you unblock them.',
                                                                          {
                                                                              name:
                                                                                  member.name ??
                                                                                  '',
                                                                          },
                                                                      )
                                                                    : t(
                                                                          'Block :name? Their cards go offline and they can no longer sign in.',
                                                                          {
                                                                              name:
                                                                                  member.name ??
                                                                                  '',
                                                                          },
                                                                      ),
                                                            )
                                                        }
                                                    >
                                                        <Ban className="size-4" />
                                                        {t('Block')}
                                                    </DropdownMenuItem>
                                                )}
                                                <DropdownMenuItem
                                                    variant="destructive"
                                                    onSelect={() => {
                                                        if (
                                                            window.confirm(
                                                                member.ownAccount
                                                                    ? t(
                                                                          'Remove :name from the team? They keep their own account, without the company.',
                                                                          {
                                                                              name:
                                                                                  member.name ??
                                                                                  '',
                                                                          },
                                                                      )
                                                                    : t(
                                                                          'Remove :name from the team? The cards the company made for them go offline.',
                                                                          {
                                                                              name:
                                                                                  member.name ??
                                                                                  '',
                                                                          },
                                                                      ),
                                                            )
                                                        ) {
                                                            router.delete(
                                                                destroy.url(
                                                                    member.id,
                                                                ),
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            );
                                                        }
                                                    }}
                                                >
                                                    <Trash2 className="size-4" />
                                                    {t('Remove from team')}
                                                </DropdownMenuItem>
                                            </>
                                        )}
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </li>
                        );
                    })}
                </ul>
            </div>

            {inviting && (
                <InviteDialog
                    roles={roles}
                    departments={departments}
                    onClose={() => setInviting(false)}
                />
            )}

            {bulkInviting && (
                <BulkInviteDialog
                    roles={roles}
                    departments={departments}
                    onClose={() => setBulkInviting(false)}
                />
            )}

            {editing && (
                <EditMemberDialog
                    key={editing.id}
                    member={editing}
                    roles={roles}
                    departments={departments}
                    onClose={() => setEditing(null)}
                />
            )}

            {managed && (
                <CardsDialog
                    member={managed}
                    countries={countries}
                    onClose={() => setManaging(null)}
                />
            )}
        </>
    );
}

Team.layout = {
    breadcrumbs: [{ title: 'Team', href: index() }],
};
