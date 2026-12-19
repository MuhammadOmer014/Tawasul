import { Form, Head, usePage } from '@inertiajs/react';
import {
    Globe,
    Mail,
    MapPin,
    MessageCircle,
    Pencil,
    Phone,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import PublicShell from '@/components/public/public-shell';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { follow } from '@/routes/pages';
import type { SharedProps } from '@/types';

type ContactButton = {
    type: 'phone' | 'whatsapp' | 'email' | 'website' | 'address';
    value: string;
    href: string;
};

type PublicPage = {
    name: string;
    slug: string;
    description: string | null;
    category: string | null;
    memberCount: number;
    ownerName: string | null;
    logoUrl: string | null;
    coverUrl: string | null;
    contacts: ContactButton[];
};

type PagePost = {
    id: number;
    body: string;
    imageUrl: string | null;
    date: string | null;
};

const buttons: Record<
    ContactButton['type'],
    { label: string; icon: LucideIcon; tint: string }
> = {
    phone: {
        label: 'Call',
        icon: Phone,
        tint: 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
    },
    whatsapp: {
        label: 'WhatsApp',
        icon: MessageCircle,
        tint: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    },
    email: {
        label: 'Email',
        icon: Mail,
        tint: 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
    },
    website: {
        label: 'Website',
        icon: Globe,
        tint: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300',
    },
    address: {
        label: 'Directions',
        icon: MapPin,
        tint: 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
    },
};

export default function PublicPageView({
    page,
    posts,
    isOwner,
    editUrl,
    isFollowing,
}: {
    page: PublicPage;
    posts: PagePost[];
    isOwner: boolean;
    editUrl: string | null;
    isFollowing: boolean;
}) {
    const { props } = usePage<SharedProps>();
    const signedIn = props.auth?.user != null;
    const address = page.contacts.find((item) => item.type === 'address');

    return (
        <>
            <Head title={page.name} />

            <PublicShell>
                <main className="mx-auto w-full max-w-md space-y-4 px-4 py-6">
                    <section className="overflow-hidden rounded-xl bg-card shadow-sm">
                        <div className="relative aspect-[3/1] bg-linear-to-br from-sky-500 via-indigo-500 to-violet-500">
                            {page.coverUrl && (
                                <img
                                    src={page.coverUrl}
                                    alt=""
                                    className="absolute inset-0 size-full object-cover"
                                />
                            )}
                        </div>

                        <div className="px-6 pb-6">
                            <span className="relative z-10 -mt-10 flex size-20 items-center justify-center overflow-hidden rounded-2xl border-4 border-card bg-muted text-2xl font-bold text-muted-foreground shadow-sm">
                                {page.logoUrl ? (
                                    <img
                                        src={page.logoUrl}
                                        alt={page.name}
                                        className="size-full object-cover"
                                    />
                                ) : (
                                    page.name.charAt(0).toUpperCase()
                                )}
                            </span>

                            <h1 className="mt-3 text-2xl font-bold">
                                {page.name}
                            </h1>

                            {page.category && (
                                <p className="text-sm font-medium text-muted-foreground">
                                    {page.category}
                                </p>
                            )}

                            <p className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                                <span className="flex items-center gap-1.5">
                                    <Users className="size-4" aria-hidden />
                                    {page.memberCount === 1
                                        ? t(':count follower', {
                                              count: page.memberCount,
                                          })
                                        : t(':count followers', {
                                              count: page.memberCount,
                                          })}
                                </span>
                                {page.ownerName && (
                                    <span>
                                        {t('Run by :name', {
                                            name: page.ownerName,
                                        })}
                                    </span>
                                )}
                            </p>

                            {page.description && (
                                <p className="mt-4 text-sm whitespace-pre-line">
                                    {page.description}
                                </p>
                            )}

                            {address && (
                                <p className="mt-3 flex items-start gap-1.5 text-sm text-muted-foreground">
                                    <MapPin
                                        className="mt-0.5 size-4 shrink-0"
                                        aria-hidden
                                    />
                                    {address.value}
                                </p>
                            )}

                            {isOwner && editUrl ? (
                                <Button
                                    asChild
                                    variant="outline"
                                    className="mt-5 w-full"
                                >
                                    <a href={editUrl}>
                                        <Pencil className="size-4" />
                                        {t('Edit page')}
                                    </a>
                                </Button>
                            ) : signedIn ? (
                                <Form
                                    {...follow.form(page.slug)}
                                    options={{ preserveScroll: true }}
                                    className="mt-5"
                                >
                                    {({ processing }) => (
                                        <Button
                                            type="submit"
                                            variant={
                                                isFollowing
                                                    ? 'outline'
                                                    : 'default'
                                            }
                                            disabled={processing}
                                            className="w-full"
                                        >
                                            {isFollowing
                                                ? t('Following')
                                                : t('Follow')}
                                        </Button>
                                    )}
                                </Form>
                            ) : (
                                <p className="mt-5 rounded-lg bg-muted p-3 text-center text-sm text-muted-foreground">
                                    {t('Sign in to follow this page.')}
                                </p>
                            )}
                        </div>
                    </section>

                    {page.contacts.length > 0 && (
                        <nav
                            aria-label={t('Contact')}
                            className="grid grid-cols-5 gap-1 rounded-xl bg-card p-4 shadow-sm"
                        >
                            {page.contacts.map((item) => {
                                const button = buttons[item.type];
                                const external =
                                    item.type === 'website' ||
                                    item.type === 'whatsapp' ||
                                    item.type === 'address';

                                return (
                                    <a
                                        key={item.type}
                                        href={item.href}
                                        title={item.value}
                                        target={external ? '_blank' : undefined}
                                        rel={
                                            external ? 'noreferrer' : undefined
                                        }
                                        className="group flex min-w-0 flex-col items-center gap-1.5 text-center"
                                    >
                                        <span
                                            className={`flex size-12 items-center justify-center rounded-full transition-transform group-hover:scale-105 ${button.tint}`}
                                        >
                                            <button.icon
                                                className="size-5"
                                                aria-hidden
                                            />
                                        </span>
                                        <span className="w-full truncate text-xs font-medium">
                                            {t(button.label)}
                                        </span>
                                    </a>
                                );
                            })}
                        </nav>
                    )}

                    {posts.length > 0 && (
                        <section aria-label={t('Posts')} className="space-y-4">
                            {posts.map((post) => (
                                <article
                                    key={post.id}
                                    className="overflow-hidden rounded-xl bg-card shadow-sm"
                                >
                                    <div className="flex items-center gap-3 p-4 pb-0">
                                        <span className="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted text-sm font-bold text-muted-foreground">
                                            {page.logoUrl ? (
                                                <img
                                                    src={page.logoUrl}
                                                    alt=""
                                                    className="size-full object-cover"
                                                />
                                            ) : (
                                                page.name
                                                    .charAt(0)
                                                    .toUpperCase()
                                            )}
                                        </span>
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-semibold">
                                                {page.name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {post.date}
                                            </p>
                                        </div>
                                    </div>

                                    <p className="p-4 text-sm whitespace-pre-line">
                                        {post.body}
                                    </p>

                                    {post.imageUrl && (
                                        <img
                                            src={post.imageUrl}
                                            alt=""
                                            loading="lazy"
                                            className="w-full object-cover"
                                        />
                                    )}
                                </article>
                            ))}
                        </section>
                    )}
                </main>
            </PublicShell>
        </>
    );
}
