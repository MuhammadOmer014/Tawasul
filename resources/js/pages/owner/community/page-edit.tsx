import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    ExternalLink,
    Globe,
    ImagePlus,
    Mail,
    MapPin,
    MessageCircle,
    Phone,
    Trash2,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { images, index, update } from '@/routes/owner/pages';
import {
    destroy as destroyPost,
    store as storePost,
} from '@/routes/owner/pages/posts';

type EditablePage = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    category: string | null;
    isPublished: boolean;
    memberCount: number;
    publicUrl: string;
    logoUrl: string | null;
    coverUrl: string | null;
    phone: string | null;
    whatsapp: string | null;
    email: string | null;
    website: string | null;
    address: string | null;
};

type PagePost = {
    id: number;
    body: string;
    imageUrl: string | null;
    date: string | null;
};

const fieldClasses =
    'rounded-md border border-input bg-transparent p-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

/** A local preview for a picked file, released when it changes. */
function usePreview() {
    const [url, setUrl] = useState<string | null>(null);

    useEffect(
        () => () => {
            if (url) {
                URL.revokeObjectURL(url);
            }
        },
        [url],
    );

    return [
        url,
        (file: File | undefined) =>
            setUrl(file ? URL.createObjectURL(file) : null),
    ] as const;
}

function Panel({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <section className="rounded-2xl border bg-card p-5 shadow-xs">
            <h2 className="font-medium">{title}</h2>
            {description && (
                <p className="mt-0.5 text-sm text-muted-foreground">
                    {description}
                </p>
            )}
            <div className="mt-4">{children}</div>
        </section>
    );
}

/** The cover and logo, with a preview of how they sit together. */
function HeaderPanel({ page }: { page: EditablePage }) {
    const [logoPreview, setLogo] = usePreview();
    const [coverPreview, setCover] = usePreview();
    const [removeLogo, setRemoveLogo] = useState(false);
    const [removeCover, setRemoveCover] = useState(false);

    const logo = logoPreview ?? (removeLogo ? null : page.logoUrl);
    const cover = coverPreview ?? (removeCover ? null : page.coverUrl);

    return (
        <Panel
            title={t('Header')}
            description={t(
                'A wide cover picture and your logo, shown at the top of the page.',
            )}
        >
            <div className="overflow-hidden rounded-xl border">
                <div className="relative aspect-[3/1] bg-linear-to-br from-sky-500 via-indigo-500 to-violet-500">
                    {cover && (
                        <img
                            src={cover}
                            alt=""
                            className="absolute inset-0 size-full object-cover"
                        />
                    )}
                </div>
                <div className="flex items-end gap-3 px-4 pb-4">
                    <span className="relative z-10 -mt-8 flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-4 border-card bg-muted text-2xl font-bold text-muted-foreground">
                        {logo ? (
                            <img
                                src={logo}
                                alt=""
                                className="size-full object-cover"
                            />
                        ) : (
                            page.name.charAt(0).toUpperCase()
                        )}
                    </span>
                    <p className="truncate pb-1 font-semibold">{page.name}</p>
                </div>
            </div>

            <Form
                {...images.form(page.id)}
                options={{ preserveScroll: true }}
                disableWhileProcessing
                onSuccess={() => {
                    setLogo(undefined);
                    setCover(undefined);
                    setRemoveLogo(false);
                    setRemoveCover(false);
                }}
                resetOnSuccess
                className="mt-4 grid gap-4 sm:grid-cols-2"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="page-cover">
                                {t('Cover picture')}
                            </Label>
                            <Input
                                id="page-cover"
                                name="cover"
                                type="file"
                                accept="image/*"
                                onChange={(event) => {
                                    setCover(event.target.files?.[0]);
                                    setRemoveCover(false);
                                }}
                            />
                            <p className="text-xs text-muted-foreground">
                                {t(
                                    'Wide pictures work best, around 1500 × 500.',
                                )}
                            </p>
                            {page.coverUrl && !coverPreview && (
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        name="remove_cover"
                                        value="1"
                                        checked={removeCover}
                                        onChange={(event) =>
                                            setRemoveCover(event.target.checked)
                                        }
                                        className="size-4 rounded border-input"
                                    />
                                    {t('Remove cover')}
                                </label>
                            )}
                            <InputError message={errors.cover} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="page-logo">{t('Logo')}</Label>
                            <Input
                                id="page-logo"
                                name="logo"
                                type="file"
                                accept="image/*"
                                onChange={(event) => {
                                    setLogo(event.target.files?.[0]);
                                    setRemoveLogo(false);
                                }}
                            />
                            <p className="text-xs text-muted-foreground">
                                {t(
                                    'A square picture, shown in a rounded frame.',
                                )}
                            </p>
                            {page.logoUrl && !logoPreview && (
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        name="remove_logo"
                                        value="1"
                                        checked={removeLogo}
                                        onChange={(event) =>
                                            setRemoveLogo(event.target.checked)
                                        }
                                        className="size-4 rounded border-input"
                                    />
                                    {t('Remove logo')}
                                </label>
                            )}
                            <InputError message={errors.logo} />
                        </div>

                        <div className="sm:col-span-2">
                            <Button type="submit" size="sm">
                                {processing ? (
                                    <Spinner className="size-4" />
                                ) : (
                                    <ImagePlus className="size-4" />
                                )}
                                {t('Save header')}
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </Panel>
    );
}

/** A labelled field with an icon, for the contact buttons. */
function ContactField({
    id,
    name,
    label,
    icon: Icon,
    type = 'text',
    placeholder,
    defaultValue,
    error,
}: {
    id: string;
    name: string;
    label: string;
    icon: typeof Phone;
    type?: string;
    placeholder?: string;
    defaultValue: string | null;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id} className="flex items-center gap-2">
                <Icon className="size-4 text-muted-foreground" aria-hidden />
                {label}
            </Label>
            <Input
                id={id}
                name={name}
                type={type}
                placeholder={placeholder}
                defaultValue={defaultValue ?? ''}
            />
            <InputError message={error} />
        </div>
    );
}

function DetailsPanel({ page }: { page: EditablePage }) {
    return (
        <Form
            {...update.form(page.id)}
            options={{ preserveScroll: true }}
            disableWhileProcessing
            className="grid gap-6"
        >
            {({ processing, errors }) => (
                <>
                    <Panel title={t('About the page')}>
                        <div className="grid gap-3 md:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="page-name">{t('Name')}</Label>
                                <Input
                                    id="page-name"
                                    name="name"
                                    required
                                    defaultValue={page.name}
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
                                    placeholder={t(
                                        'e.g. Restaurant, Studio, Club',
                                    )}
                                    defaultValue={page.category ?? ''}
                                />
                                <InputError message={errors.category} />
                            </div>

                            <div className="grid gap-2 md:col-span-2">
                                <Label htmlFor="page-description">
                                    {t('Description')}
                                </Label>
                                <textarea
                                    id="page-description"
                                    name="description"
                                    rows={4}
                                    maxLength={2000}
                                    defaultValue={page.description ?? ''}
                                    placeholder={t(
                                        'What the page is about, what you offer, opening times…',
                                    )}
                                    className={fieldClasses}
                                />
                                <InputError message={errors.description} />
                            </div>
                        </div>
                    </Panel>

                    <Panel
                        title={t('Contact buttons')}
                        description={t(
                            'Each one you fill in becomes a button on the page. Leave the rest empty.',
                        )}
                    >
                        <div className="grid gap-3 md:grid-cols-2">
                            <ContactField
                                id="page-phone"
                                name="phone"
                                label={t('Call')}
                                icon={Phone}
                                type="tel"
                                placeholder="+971 50 123 4567"
                                defaultValue={page.phone}
                                error={errors.phone}
                            />
                            <ContactField
                                id="page-whatsapp"
                                name="whatsapp"
                                label="WhatsApp"
                                icon={MessageCircle}
                                type="tel"
                                placeholder="+971 50 123 4567"
                                defaultValue={page.whatsapp}
                                error={errors.whatsapp}
                            />
                            <ContactField
                                id="page-email"
                                name="email"
                                label={t('Email')}
                                icon={Mail}
                                type="email"
                                placeholder="hello@example.com"
                                defaultValue={page.email}
                                error={errors.email}
                            />
                            <ContactField
                                id="page-website"
                                name="website"
                                label={t('Website')}
                                icon={Globe}
                                placeholder="example.com"
                                defaultValue={page.website}
                                error={errors.website}
                            />
                            <div className="md:col-span-2">
                                <ContactField
                                    id="page-address"
                                    name="address"
                                    label={t('Address')}
                                    icon={MapPin}
                                    placeholder={t('Street, city')}
                                    defaultValue={page.address}
                                    error={errors.address}
                                />
                            </div>
                        </div>
                    </Panel>

                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card p-4 shadow-xs">
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                name="is_published"
                                value="1"
                                defaultChecked={page.isPublished}
                                className="size-4 rounded border-input"
                            />
                            {t('Published — anyone with the link can see it')}
                        </label>
                        <Button type="submit">
                            {processing && <Spinner className="size-4" />}
                            {t('Save page')}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

function PostsPanel({
    page,
    posts,
}: {
    page: EditablePage;
    posts: PagePost[];
}) {
    const [preview, setPreview] = usePreview();

    return (
        <Panel
            title={t('Posts')}
            description={t(
                'News, offers and updates. Newest first on the page.',
            )}
        >
            <Form
                {...storePost.form(page.id)}
                options={{ preserveScroll: true }}
                disableWhileProcessing
                resetOnSuccess
                onSuccess={() => setPreview(undefined)}
                className="grid gap-3 rounded-xl border bg-muted/30 p-4"
            >
                {({ processing, errors }) => (
                    <>
                        <Label htmlFor="post-body" className="sr-only">
                            {t('Post')}
                        </Label>
                        <textarea
                            id="post-body"
                            name="body"
                            rows={3}
                            required
                            maxLength={3000}
                            placeholder={t(
                                'Share an update with your followers…',
                            )}
                            className={`bg-card ${fieldClasses}`}
                        />
                        <InputError message={errors.body} />

                        {preview && (
                            <img
                                src={preview}
                                alt=""
                                className="max-h-48 w-fit rounded-lg object-cover"
                            />
                        )}

                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <label className="flex cursor-pointer items-center gap-2 text-sm text-muted-foreground hover:text-foreground">
                                <ImagePlus className="size-4" aria-hidden />
                                {preview
                                    ? t('Change picture')
                                    : t('Add a picture')}
                                <input
                                    type="file"
                                    name="image"
                                    accept="image/*"
                                    className="sr-only"
                                    onChange={(event) =>
                                        setPreview(event.target.files?.[0])
                                    }
                                />
                            </label>
                            <Button type="submit" size="sm">
                                {processing && <Spinner className="size-4" />}
                                {t('Publish')}
                            </Button>
                        </div>
                        <InputError message={errors.image} />
                    </>
                )}
            </Form>

            {posts.length === 0 ? (
                <p className="mt-4 text-center text-sm text-muted-foreground">
                    {t('No posts yet.')}
                </p>
            ) : (
                <ul className="mt-4 grid gap-3">
                    {posts.map((post) => (
                        <li
                            key={post.id}
                            className="flex gap-3 rounded-xl border p-3"
                        >
                            {post.imageUrl && (
                                <img
                                    src={post.imageUrl}
                                    alt=""
                                    className="size-20 shrink-0 rounded-lg object-cover"
                                />
                            )}
                            <div className="min-w-0 flex-1">
                                <p className="line-clamp-3 text-sm whitespace-pre-line">
                                    {post.body}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {post.date}
                                </p>
                            </div>
                            <Button
                                size="sm"
                                variant="ghost"
                                aria-label={t('Delete post')}
                                onClick={() => {
                                    if (
                                        window.confirm(t('Delete this post?'))
                                    ) {
                                        router.delete(
                                            destroyPost.url({
                                                page: page.id,
                                                post: post.id,
                                            }),
                                            { preserveScroll: true },
                                        );
                                    }
                                }}
                            >
                                <Trash2 className="size-4" />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}

export default function PageEdit({
    page,
    posts,
}: {
    page: EditablePage;
    posts: PagePost[];
}) {
    const { props } = usePage();
    const flash = props.flash as { status?: string | null };

    return (
        <>
            <Head title={page.name} />

            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0">
                        <Link
                            href={index()}
                            className="mb-1 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >
                            <ArrowLeft className="size-4 rtl:rotate-180" />
                            {t('Pages')}
                        </Link>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                            {page.name}
                            <Badge variant="secondary">
                                {page.isPublished ? t('Published') : t('Draft')}
                            </Badge>
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            /p/{page.slug} ·{' '}
                            {page.memberCount === 1
                                ? t(':count follower', { count: 1 })
                                : t(':count followers', {
                                      count: page.memberCount,
                                  })}
                        </p>
                    </div>

                    {page.isPublished && (
                        <Button asChild variant="outline" size="sm">
                            <a
                                href={page.publicUrl}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <ExternalLink className="size-4" />
                                {t('View page')}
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

                <HeaderPanel
                    key={`${page.logoUrl}|${page.coverUrl}`}
                    page={page}
                />
                <DetailsPanel page={page} />
                <PostsPanel page={page} posts={posts} />
            </div>
        </>
    );
}

PageEdit.layout = {
    breadcrumbs: [{ title: 'Pages', href: index() }],
};
