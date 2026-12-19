import { Form, Head, usePage } from '@inertiajs/react';
import { Plus, Trash2, UserPlus } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { destroy, index, store } from '@/routes/owner/groups';
import {
    destroy as removeMember,
    store as addMember,
} from '@/routes/owner/groups/members';

/** Role and privacy values from the server, in words. */
const LABELS: Record<string, string> = {
    member: 'Member',
    moderator: 'Moderator',
    owner: 'Owner',
    private: 'Private',
    public: 'Public',
};

const label = (value: string) => t(LABELS[value] ?? value);

type GroupMemberRow = {
    id: number;
    name: string | null;
    email: string | null;
    role: string;
};

type OwnerGroup = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    privacy: string;
    members: GroupMemberRow[];
};

export default function Groups({
    groups,
    roles,
}: {
    groups: OwnerGroup[];
    roles: string[];
}) {
    const { props } = usePage();
    const flash = props.flash as {
        status?: string | null;
        error?: string | null;
    };

    return (
        <>
            <Head title={t('Groups')} />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {t('Groups')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t('Communities you run, and who is in them.')}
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

                {flash.error && (
                    <div
                        role="alert"
                        className="rounded-lg border-2 border-foreground bg-card p-3 text-sm font-semibold"
                    >
                        {flash.error}
                    </div>
                )}

                <section className="rounded-2xl border bg-card p-5 shadow-xs">
                    <h2 className="mb-4 font-medium">{t('New group')}</h2>

                    <Form
                        {...store.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        disableWhileProcessing
                        className="flex flex-wrap items-end gap-3"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid min-w-48 flex-1 gap-2">
                                    <Label htmlFor="group-name">
                                        {t('Name')}
                                    </Label>
                                    <Input
                                        id="group-name"
                                        name="name"
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="group-privacy">
                                        {t('Privacy')}
                                    </Label>
                                    <select
                                        id="group-privacy"
                                        name="privacy"
                                        defaultValue="private"
                                        className="h-9 w-36 rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        <option value="private">
                                            {t('Private')}
                                        </option>
                                        <option value="public">
                                            {t('Public')}
                                        </option>
                                    </select>
                                    <InputError message={errors.privacy} />
                                </div>

                                <Button type="submit">
                                    {processing ? (
                                        <Spinner className="size-4" />
                                    ) : (
                                        <Plus className="size-4" />
                                    )}
                                    {t('Create group')}
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                {groups.length === 0 && (
                    <p className="rounded-xl border p-10 text-center text-sm text-muted-foreground">
                        {t('No groups yet.')}
                    </p>
                )}

                {groups.map((group) => (
                    <section
                        key={group.id}
                        className="rounded-2xl border bg-card p-5 shadow-xs"
                    >
                        <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div className="flex items-center gap-2">
                                    <h2 className="font-medium">
                                        {group.name}
                                    </h2>
                                    <Badge
                                        variant="secondary"
                                        className="capitalize"
                                    >
                                        {label(group.privacy)}
                                    </Badge>
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {group.members.length === 1
                                        ? t(':count member', { count: 1 })
                                        : t(':count members', {
                                              count: group.members.length,
                                          })}
                                </p>
                            </div>

                            <Form
                                {...destroy.form(group.id)}
                                options={{ preserveScroll: true }}
                            >
                                <Button
                                    type="submit"
                                    size="sm"
                                    variant="ghost"
                                    aria-label={t('Delete group')}
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            </Form>
                        </div>

                        <ul className="mb-4 divide-y border-t pt-2">
                            {group.members.map((member) => (
                                <li
                                    key={member.id}
                                    className="flex items-center gap-3 py-2"
                                >
                                    <span className="min-w-0 flex-1">
                                        <span className="block text-sm font-medium">
                                            {member.name}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">
                                            {member.email}
                                        </span>
                                    </span>

                                    <Badge
                                        variant="secondary"
                                        className="capitalize"
                                    >
                                        {label(member.role)}
                                    </Badge>

                                    <Form
                                        {...removeMember.form([
                                            group.id,
                                            member.id,
                                        ])}
                                        options={{ preserveScroll: true }}
                                    >
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="ghost"
                                            aria-label={t('Remove member')}
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    </Form>
                                </li>
                            ))}
                        </ul>

                        <Form
                            {...addMember.form(group.id)}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            disableWhileProcessing
                            className="flex flex-wrap items-end gap-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid min-w-56 flex-1 gap-2">
                                        <Label htmlFor={`email-${group.id}`}>
                                            {t('Add by email')}
                                        </Label>
                                        <Input
                                            id={`email-${group.id}`}
                                            name="email"
                                            type="email"
                                            required
                                            placeholder={t('them@example.com')}
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor={`role-${group.id}`}>
                                            {t('Role')}
                                        </Label>
                                        <select
                                            id={`role-${group.id}`}
                                            name="role"
                                            defaultValue="member"
                                            className="h-9 w-36 rounded-md border border-input bg-transparent px-3 text-sm capitalize"
                                        >
                                            {roles.map((option) => (
                                                <option
                                                    key={option}
                                                    value={option}
                                                >
                                                    {label(option)}
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <Button type="submit" variant="outline">
                                        {processing ? (
                                            <Spinner className="size-4" />
                                        ) : (
                                            <UserPlus className="size-4" />
                                        )}
                                        {t('Add')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>
                ))}
            </div>
        </>
    );
}

Groups.layout = {
    breadcrumbs: [{ title: 'Groups', href: index() }],
};
