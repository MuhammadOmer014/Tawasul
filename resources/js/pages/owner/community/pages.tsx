import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { ExternalLink, Pencil, Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { destroy, edit, index, store } from '@/routes/owner/pages';

type OwnerPage = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    category: string | null;
    isPublished: boolean;
    memberCount: number;
    postCount: number;
    logoUrl: string | null;
    publicUrl: string;
};

export default function Pages({ pages }: { pages: OwnerPage[] }) {
    const { props } = usePage();
    const flash = props.flash as { status?: string | null };

    return (
        <>
            <Head title={t('Pages')} />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {t('Pages')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t('Public pages for a brand, a topic or a place.')}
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

                <section className="rounded-2xl border bg-card p-5 shadow-xs">
                    <h2 className="mb-4 font-medium">{t('New page')}</h2>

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
                                    <Label htmlFor="page-name">
                                        {t('Name')}
                                    </Label>
                                    <Input
                                        id="page-name"
                                        name="name"
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="page-category">
                                        {t('Category')}
                                    </Label>
                                    <Input
                                        id="page-category"
                                        name="category"
                                        placeholder={t('Optional')}
                                        className="w-44"
                                    />
                                    <InputError message={errors.category} />
                                </div>

                                <Button type="submit">
                                    {processing ? (
                                        <Spinner className="size-4" />
                                    ) : (
                                        <Plus className="size-4" />
                                    )}
                                    {t('Create page')}
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                {pages.length === 0 && (
                    <p className="rounded-xl border p-10 text-center text-sm text-muted-foreground">
                        {t('No pages yet.')}
                    </p>
                )}

                <ul className="grid gap-3">
                    {pages.map((page) => (
                        <li
                            key={page.id}
                            className="flex flex-wrap items-center gap-4 rounded-2xl border bg-card p-4 shadow-xs"
                        >
                            <span className="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-muted text-lg font-bold text-muted-foreground">
                                {page.logoUrl ? (
                                    <img
                                        src={page.logoUrl}
                                        alt=""
                                        className="size-full object-cover"
                                    />
                                ) : (
                                    page.name.charAt(0).toUpperCase()
                                )}
                            </span>

                            <div className="min-w-0 flex-1">
                                <div className="flex items-center gap-2">
                                    <h2 className="truncate font-medium">
                                        {page.name}
                                    </h2>
                                    <Badge variant="secondary">
                                        {page.isPublished
                                            ? t('Published')
                                            : t('Draft')}
                                    </Badge>
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    /p/{page.slug} ·{' '}
                                    {page.memberCount === 1
                                        ? t(':count follower', { count: 1 })
                                        : t(':count followers', {
                                              count: page.memberCount,
                                          })}{' '}
                                    ·{' '}
                                    {page.postCount === 1
                                        ? t('1 post')
                                        : t(':count posts', {
                                              count: page.postCount,
                                          })}
                                </p>
                            </div>

                            <div className="flex items-center gap-1">
                                <Button asChild size="sm">
                                    <Link href={edit(page.id)}>
                                        <Pencil className="size-4" />
                                        {t('Edit page')}
                                    </Link>
                                </Button>

                                {page.isPublished && (
                                    <Button asChild size="sm" variant="ghost">
                                        <a
                                            href={page.publicUrl}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <ExternalLink className="size-4" />
                                            {t('View')}
                                        </a>
                                    </Button>
                                )}

                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    aria-label={t('Delete page')}
                                    onClick={() => {
                                        if (
                                            window.confirm(
                                                t(
                                                    'Delete “:name” with its posts and followers?',
                                                    { name: page.name },
                                                ),
                                            )
                                        ) {
                                            router.delete(
                                                destroy.url(page.id),
                                                {
                                                    preserveScroll: true,
                                                },
                                            );
                                        }
                                    }}
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            </div>
                        </li>
                    ))}
                </ul>
            </div>
        </>
    );
}

Pages.layout = {
    breadcrumbs: [{ title: 'Pages', href: index() }],
};
