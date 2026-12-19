import { Form, Link } from '@inertiajs/react';
import {
    Building2,
    ExternalLink,
    FolderTree,
    IdCard,
    Pencil,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import {
    AdminPage,
    EmptyState,
    Fact,
    PageHeader,
    Panel,
    PersonAvatar,
    StatCard,
    StatusBadge,
} from '@/components/admin/admin-ui';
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
import { index, update } from '@/routes/admin/companies';
import { show as showUser } from '@/routes/admin/users';
import type { AdminCompanyDetail } from '@/types';

export default function CompanyShow({
    company,
}: {
    company: AdminCompanyDetail;
}) {
    const [editing, setEditing] = useState(false);

    return (
        <AdminPage title={company.name}>
            <PageHeader
                icon={Building2}
                title={company.name}
                description={
                    [
                        company.industry,
                        company.size &&
                            t(':size people', { size: company.size }),
                    ]
                        .filter(Boolean)
                        .join(' · ') || t('No industry recorded')
                }
                actions={
                    <>
                        {company.website && (
                            <Button variant="outline" asChild>
                                <a
                                    href={company.website}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <ExternalLink className="size-4" />
                                    {t('Website')}
                                </a>
                            </Button>
                        )}
                        <Dialog open={editing} onOpenChange={setEditing}>
                            <DialogTrigger asChild>
                                <Button>
                                    <Pencil className="size-4" />
                                    {t('Edit details')}
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogHeader>
                                    <DialogTitle>
                                        {t('Edit company')}
                                    </DialogTitle>
                                    <DialogDescription>
                                        {t(
                                            'Correct how this company is described.',
                                        )}
                                    </DialogDescription>
                                </DialogHeader>
                                <Form
                                    {...update.form(company.id)}
                                    options={{ preserveScroll: true }}
                                    onSuccess={() => setEditing(false)}
                                    disableWhileProcessing
                                    className="grid gap-4"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            {(
                                                [
                                                    [
                                                        'name',
                                                        'Name',
                                                        company.name,
                                                        true,
                                                    ],
                                                    [
                                                        'industry',
                                                        'Industry',
                                                        company.industry,
                                                        false,
                                                    ],
                                                    [
                                                        'size',
                                                        'Size',
                                                        company.size,
                                                        false,
                                                    ],
                                                    [
                                                        'website',
                                                        'Website',
                                                        company.website,
                                                        false,
                                                    ],
                                                ] as const
                                            ).map(
                                                ([
                                                    field,
                                                    label,
                                                    value,
                                                    required,
                                                ]) => (
                                                    <div
                                                        key={field}
                                                        className="grid gap-2"
                                                    >
                                                        <Label htmlFor={field}>
                                                            {t(label)}
                                                        </Label>
                                                        <Input
                                                            id={field}
                                                            name={field}
                                                            type={
                                                                field ===
                                                                'website'
                                                                    ? 'url'
                                                                    : 'text'
                                                            }
                                                            defaultValue={
                                                                value ?? ''
                                                            }
                                                            required={required}
                                                            placeholder={
                                                                required
                                                                    ? undefined
                                                                    : t(
                                                                          'Optional',
                                                                      )
                                                            }
                                                        />
                                                        <InputError
                                                            message={
                                                                errors[field]
                                                            }
                                                        />
                                                    </div>
                                                ),
                                            )}
                                            <Button type="submit">
                                                {processing && (
                                                    <Spinner className="size-4" />
                                                )}
                                                {t('Save changes')}
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            </DialogContent>
                        </Dialog>
                    </>
                }
            />

            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard
                    label={t('Members')}
                    icon={Users}
                    value={company.memberCount}
                />
                <StatCard
                    label={t('Departments')}
                    icon={FolderTree}
                    value={company.departmentCount}
                />
                <StatCard
                    label={t('Profiles')}
                    icon={IdCard}
                    value={company.profileCount}
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <Panel className="lg:col-span-2" title={t('Details')}>
                    <dl className="grid gap-5 sm:grid-cols-2">
                        <Fact
                            label={t('Owner')}
                            value={
                                company.owner && (
                                    <Link
                                        href={showUser(company.owner.id)}
                                        className="inline-flex items-center gap-2 hover:underline"
                                    >
                                        <PersonAvatar
                                            name={company.owner.name}
                                            className="size-6"
                                        />
                                        {company.owner.name}
                                    </Link>
                                )
                            }
                        />
                        <Fact
                            label={t('Owner email')}
                            value={company.owner?.email}
                        />
                        <Fact label={t('Slug')} value={company.slug} />
                        <Fact label={t('Created')} value={company.createdAt} />
                    </dl>
                </Panel>

                <Panel flush title={t('Departments')}>
                    {company.departments.length === 0 ? (
                        <EmptyState
                            icon={FolderTree}
                            title={t('No departments')}
                        />
                    ) : (
                        <ul className="divide-y">
                            {company.departments.map((department) => (
                                <li
                                    key={department.id}
                                    className="flex items-center justify-between px-5 py-3 text-sm"
                                >
                                    <span className="font-medium">
                                        {department.name}
                                    </span>
                                    <span className="text-muted-foreground tabular-nums">
                                        {department.profileCount === 1
                                            ? t(':count profile', {
                                                  count: department.profileCount,
                                              })
                                            : t(':count profiles', {
                                                  count: department.profileCount,
                                              })}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>

            <Panel
                flush
                title={t('Team')}
                description={t('Everyone in this company')}
            >
                {company.members.length === 0 ? (
                    <EmptyState
                        icon={Users}
                        title={t('No team members')}
                        description={t(
                            'The company admin adds people from their Team screen.',
                        )}
                    />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/40 hover:bg-muted/40">
                                <TableHead className="ps-5">
                                    {t('Member')}
                                </TableHead>
                                <TableHead>{t('Job title')}</TableHead>
                                <TableHead>{t('Department')}</TableHead>
                                <TableHead>{t('Company role')}</TableHead>
                                <TableHead>{t('Status')}</TableHead>
                                <TableHead>{t('Joined')}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {company.members.map((member) => (
                                <TableRow key={member.id}>
                                    <TableCell className="ps-5">
                                        <Link
                                            href={showUser(member.userId)}
                                            className="flex items-center gap-3"
                                        >
                                            <PersonAvatar
                                                name={member.name ?? '?'}
                                            />
                                            <div className="min-w-0">
                                                <span className="block truncate font-medium hover:underline">
                                                    {member.name}
                                                </span>
                                                <span className="block truncate text-xs text-muted-foreground">
                                                    {member.email}
                                                </span>
                                            </div>
                                        </Link>
                                    </TableCell>
                                    <TableCell>
                                        {member.jobTitle ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        {member.department ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        {companyRoleLabel(member.role)}
                                    </TableCell>
                                    <TableCell>
                                        <StatusBadge
                                            tone={
                                                member.isBlocked
                                                    ? 'danger'
                                                    : 'success'
                                            }
                                        >
                                            {member.isBlocked
                                                ? t('Blocked')
                                                : t('Active')}
                                        </StatusBadge>
                                    </TableCell>
                                    <TableCell className="text-muted-foreground">
                                        {member.joinedAt}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </Panel>

            <Panel
                flush
                title={t('Profiles')}
                description={t('Profiles registered to this company')}
            >
                {company.profiles.length === 0 ? (
                    <EmptyState
                        icon={IdCard}
                        title={t('No company profiles')}
                    />
                ) : (
                    <ul className="grid divide-y sm:grid-cols-2 sm:divide-y-0">
                        {company.profiles.map((profile) => (
                            <li
                                key={profile.id}
                                className="flex items-center gap-3 border-b px-5 py-3"
                            >
                                <PersonAvatar name={profile.name} />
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
                                        profile.isActive ? 'success' : 'neutral'
                                    }
                                >
                                    {profile.isActive ? t('Live') : t('Hidden')}
                                </StatusBadge>
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>
        </AdminPage>
    );
}

/** A member's role within the company, in the interface language. */
function companyRoleLabel(role: string): string {
    switch (role) {
        case 'admin':
            return t('Admin');
        case 'manager':
            return t('Manager');
        case 'member':
            return t('Member');
        default:
            return role;
    }
}

CompanyShow.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Companies', href: index() },
    ],
};
