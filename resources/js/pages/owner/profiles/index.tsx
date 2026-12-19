import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import {
    Check,
    Copy,
    ExternalLink,
    EyeOff,
    Link2,
    MessageSquare,
    MoreHorizontal,
    Pencil,
    Plus,
    Star,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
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
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { current, edit, index, store } from '@/routes/owner/profiles';

type OwnerProfile = {
    id: number;
    name: string;
    title: string | null;
    type: string;
    isActive: boolean;
    isCurrent: boolean;
    serial: string | null;
    avatarUrl: string | null;
    linkCount: number;
    mediaCount: number;
    postCount: number;
    upcomingCount: number;
    unreadCount: number;
    publicUrl: string | null;
};

export default function ProfilesIndex({
    profiles,
}: {
    profiles: OwnerProfile[];
}) {
    const [creating, setCreating] = useState(false);

    const { props } = usePage();
    const flash = props.flash as {
        status?: string | null;
        error?: string | null;
    };

    // The one on the card first, then the rest as they came.
    const ordered = [...profiles].sort(
        (a, b) => Number(b.isCurrent) - Number(a.isCurrent),
    );

    return (
        <>
            <Head title={t('Profiles')} />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <header className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {t('Profiles')}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {t(
                                'The faces your card can open. The one on the card is what people see when they tap it.',
                            )}
                        </p>
                    </div>

                    <Button onClick={() => setCreating(true)}>
                        <Plus className="size-4" />
                        {t('New profile')}
                    </Button>
                </header>

                <Dialog open={creating} onOpenChange={setCreating}>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>{t('Create a profile')}</DialogTitle>
                            <DialogDescription>
                                {t('You can fill in the rest once it exists.')}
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
                                        <Label htmlFor="name">
                                            {t('Name')}
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            required
                                            placeholder={t(
                                                'How you want to be known',
                                            )}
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
                                        <Label htmlFor="type">
                                            {t('Type')}
                                        </Label>
                                        <select
                                            id="type"
                                            name="type"
                                            defaultValue="personal"
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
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

                                    <Button type="submit" className="mt-2">
                                        {processing && (
                                            <Spinner className="size-4" />
                                        )}
                                        {t('Create profile')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    </DialogContent>
                </Dialog>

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

                <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    {ordered.map((profile) => (
                        <ProfileCard key={profile.id} profile={profile} />
                    ))}

                    <button
                        type="button"
                        onClick={() => setCreating(true)}
                        className="group flex min-h-64 flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed p-6 text-center transition-colors hover:border-foreground/30 hover:bg-muted/40"
                    >
                        <span className="flex size-12 items-center justify-center rounded-full bg-muted transition-transform group-hover:scale-105">
                            <Plus className="size-5" aria-hidden />
                        </span>
                        <span className="font-medium">
                            {profiles.length === 0
                                ? t('Create your first profile')
                                : t('Add another profile')}
                        </span>
                        <span className="max-w-56 text-sm text-muted-foreground">
                            {t(
                                'A separate face for work, a side business or a team role.',
                            )}
                        </span>
                    </button>
                </div>
            </div>
        </>
    );
}

/**
 * One profile: who it is, whether it is live on the card, its link, how
 * much is on it, and what to do next.
 */
function ProfileCard({ profile }: { profile: OwnerProfile }) {
    const [copied, copy] = useClipboard();

    const stats = [
        { label: t('Links'), value: profile.linkCount },
        { label: t('Media'), value: profile.mediaCount },
        { label: t('Posts'), value: profile.postCount },
        { label: t('Bookings'), value: profile.upcomingCount },
    ];

    return (
        <article
            className={cn(
                'flex flex-col rounded-2xl border bg-card p-5 shadow-xs transition-shadow hover:shadow-md',
                !profile.isActive && 'opacity-75',
            )}
        >
            <div className="flex items-start gap-4">
                <span className="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted text-lg font-semibold text-muted-foreground">
                    {profile.avatarUrl ? (
                        <img
                            src={profile.avatarUrl}
                            alt=""
                            className="size-full object-cover"
                        />
                    ) : (
                        initials(profile.name)
                    )}
                </span>

                <div className="min-w-0 flex-1">
                    <h2 className="truncate text-base font-semibold">
                        {profile.name}
                    </h2>
                    <p className="truncate text-sm text-muted-foreground">
                        {profile.title ?? t('No job title')}
                    </p>
                    <div className="mt-2 flex flex-wrap items-center gap-1.5">
                        {profile.isCurrent ? (
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                <span className="size-1.5 rounded-full bg-emerald-500" />
                                {t('On the card')}
                            </span>
                        ) : (
                            <span className="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                                {t('Not on the card')}
                            </span>
                        )}
                        {!profile.isActive && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                                <EyeOff className="size-3" aria-hidden />
                                {t('Hidden')}
                            </span>
                        )}
                        <span className="text-xs text-muted-foreground">
                            {profile.type === 'business'
                                ? t('Business')
                                : t('Personal')}
                        </span>
                    </div>
                </div>

                {!profile.isCurrent && (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                size="icon"
                                variant="ghost"
                                className="-me-2 -mt-1 size-8 shrink-0"
                                aria-label={t('More actions')}
                            >
                                <MoreHorizontal className="size-4" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem
                                onSelect={() =>
                                    router.post(
                                        current.url(profile.id),
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <Star />
                                {t('Put on card')}
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>

            {profile.publicUrl && (
                <div className="mt-4 flex items-center gap-2 rounded-lg border bg-muted/40 py-1 ps-3 pe-1">
                    <Link2
                        className="size-3.5 shrink-0 text-muted-foreground"
                        aria-hidden
                    />
                    <span className="min-w-0 flex-1 truncate font-mono text-xs text-muted-foreground">
                        {profile.publicUrl.replace(/^https?:\/\//, '')}
                    </span>
                    <Button
                        size="sm"
                        variant="ghost"
                        className="h-7 px-2 text-xs"
                        onClick={() => copy(profile.publicUrl ?? '')}
                    >
                        {copied ? (
                            <Check className="size-3.5" />
                        ) : (
                            <Copy className="size-3.5" />
                        )}
                        {copied ? t('Copied') : t('Copy')}
                    </Button>
                </div>
            )}

            <dl className="mt-4 grid grid-cols-4 divide-x rounded-lg border text-center rtl:divide-x-reverse">
                {stats.map(({ label, value }) => (
                    <div key={label} className="px-1 py-2.5">
                        <dd className="text-base font-semibold">{value}</dd>
                        <dt className="text-[11px] text-muted-foreground">
                            {label}
                        </dt>
                    </div>
                ))}
            </dl>

            {profile.unreadCount > 0 && (
                <p className="mt-3 inline-flex items-center gap-1.5 self-start text-xs font-medium text-sky-700 dark:text-sky-300">
                    <MessageSquare className="size-3.5" aria-hidden />
                    {profile.unreadCount === 1
                        ? t('1 unread message')
                        : t(':count unread messages', {
                              count: profile.unreadCount,
                          })}
                </p>
            )}

            <div className="mt-auto grid grid-cols-2 gap-2 pt-5">
                <Button asChild size="sm" variant="outline">
                    <Link href={edit(profile.id)}>
                        <Pencil className="size-4" />
                        {t('Edit')}
                    </Link>
                </Button>
                {profile.publicUrl ? (
                    <Button asChild size="sm" variant="outline">
                        <a
                            href={profile.publicUrl}
                            target="_blank"
                            rel="noreferrer"
                        >
                            <ExternalLink className="size-4" />
                            {t('View')}
                        </a>
                    </Button>
                ) : (
                    <span />
                )}
            </div>
        </article>
    );
}

/** "Test Studio" → "TS", for a profile with no picture yet. */
function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0]?.toUpperCase() ?? '')
        .join('');
}

ProfilesIndex.layout = {
    breadcrumbs: [{ title: 'Profiles', href: index() }],
};
