import { Form, Head, usePage } from '@inertiajs/react';
import { Eye, EyeOff, Send, Trash2, Upload } from 'lucide-react';
import { useState } from 'react';
import { ImageSizeHint, useImageSize } from '@/components/image-size-hint';
import InputError from '@/components/input-error';
import { StoryViewers } from '@/components/owner/story-viewers';
import type { StoryViewer } from '@/components/owner/story-viewers';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { destroy as destroyComment, toggle } from '@/routes/owner/comments';
import { destroy as destroyPost, index, store } from '@/routes/owner/posts';
import {
    destroy as destroyStory,
    store as storeStory,
} from '@/routes/owner/stories';

type OwnerComment = {
    id: number;
    author: string;
    body: string;
    isPublished: boolean;
    date: string | null;
};

type OwnerPost = {
    id: number;
    caption: string;
    imageUrl: string | null;
    likes: number;
    saves: number;
    date: string | null;
    comments: OwnerComment[];
};

type OwnerStory = {
    id: number;
    caption: string | null;
    imageUrl: string | null;
    hasExpired: boolean;
    expiresAt: string | null;
    viewers: number;
    views: number;
    viewerList: StoryViewer[];
};

type Props = {
    profileName: string;
    posts: OwnerPost[];
    stories: OwnerStory[];
};

export default function OwnerPosts({ profileName, posts, stories }: Props) {
    const [tab, setTab] = useState<'posts' | 'stories'>('posts');
    const postImage = useImageSize();
    const storyImage = useImageSize();

    const { props } = usePage();
    const flash = props.flash as { status?: string | null };

    return (
        <>
            <Head title={t('Posts')} />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {t('Posts and stories')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t('Publishing as :name.', { name: profileName })}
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

                <div className="flex gap-2 border-b pb-2">
                    {(['posts', 'stories'] as const).map((key) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => setTab(key)}
                            className={cn(
                                'rounded-full px-3 py-1.5 text-sm font-medium capitalize transition-colors',
                                tab === key
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {key === 'posts' ? t('Posts') : t('Stories')}
                        </button>
                    ))}
                </div>

                {tab === 'posts' && (
                    <>
                        <section className="rounded-2xl border bg-card p-5 shadow-xs">
                            <h2 className="mb-4 font-medium">
                                {t('New post')}
                            </h2>

                            <Form
                                {...store.form()}
                                options={{ preserveScroll: true }}
                                onSuccess={postImage.clear}
                                resetOnSuccess
                                disableWhileProcessing
                                className="grid gap-3"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="caption">
                                                {t('Caption')}
                                            </Label>
                                            <textarea
                                                id="caption"
                                                name="caption"
                                                rows={3}
                                                required
                                                className="rounded-md border border-input bg-transparent p-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            />
                                            <InputError
                                                message={errors.caption}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="post-image">
                                                {t('Picture')}
                                            </Label>
                                            <Input
                                                id="post-image"
                                                type="file"
                                                name="image"
                                                accept="image/*"
                                                onChange={postImage.onChange}
                                            />
                                            <InputError
                                                message={errors.image}
                                            />
                                            {/* Posts show about 400 px wide, twice that on sharp screens. */}
                                            <ImageSizeHint
                                                picked={postImage.picked}
                                                minWidth={800}
                                            />
                                        </div>

                                        <Button
                                            type="submit"
                                            className="justify-self-start"
                                        >
                                            {processing ? (
                                                <Spinner className="size-4" />
                                            ) : (
                                                <Send className="size-4" />
                                            )}
                                            {t('Publish')}
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </section>

                        {posts.length === 0 && (
                            <p className="rounded-xl border p-10 text-center text-sm text-muted-foreground">
                                {t('Nothing published yet.')}
                            </p>
                        )}

                        {posts.map((post) => (
                            <article
                                key={post.id}
                                className="rounded-2xl border bg-card p-5 shadow-xs"
                            >
                                <div className="flex items-start gap-4">
                                    {post.imageUrl && (
                                        <img
                                            src={post.imageUrl}
                                            alt=""
                                            className="size-20 shrink-0 rounded-lg bg-muted object-cover"
                                        />
                                    )}

                                    <div className="min-w-0 flex-1">
                                        <p className="text-sm">
                                            {post.caption}
                                        </p>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {post.date} ·{' '}
                                            {post.likes === 1
                                                ? t(':count like', { count: 1 })
                                                : t(':count likes', {
                                                      count: post.likes,
                                                  })}{' '}
                                            ·{' '}
                                            {post.saves === 1
                                                ? t(':count save', { count: 1 })
                                                : t(':count saves', {
                                                      count: post.saves,
                                                  })}{' '}
                                            ·{' '}
                                            {post.comments.length === 1
                                                ? t(':count comment', {
                                                      count: 1,
                                                  })
                                                : t(':count comments', {
                                                      count: post.comments
                                                          .length,
                                                  })}
                                        </p>
                                    </div>

                                    <Form
                                        {...destroyPost.form(post.id)}
                                        options={{ preserveScroll: true }}
                                    >
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="ghost"
                                            aria-label={t('Delete post')}
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    </Form>
                                </div>

                                {post.comments.length > 0 && (
                                    <ul className="mt-4 divide-y border-t pt-2">
                                        {post.comments.map((item) => (
                                            <li
                                                key={item.id}
                                                className="flex items-center gap-3 py-2"
                                            >
                                                <span className="min-w-0 flex-1 text-sm">
                                                    <span className="font-medium">
                                                        {item.author}
                                                    </span>{' '}
                                                    {item.body}
                                                </span>

                                                {!item.isPublished && (
                                                    <Badge variant="secondary">
                                                        {t('Hidden')}
                                                    </Badge>
                                                )}

                                                <Form
                                                    {...toggle.form(item.id)}
                                                    options={{
                                                        preserveScroll: true,
                                                    }}
                                                >
                                                    <Button
                                                        type="submit"
                                                        size="sm"
                                                        variant="ghost"
                                                        aria-label={
                                                            item.isPublished
                                                                ? t(
                                                                      'Hide comment',
                                                                  )
                                                                : t(
                                                                      'Show comment',
                                                                  )
                                                        }
                                                    >
                                                        {item.isPublished ? (
                                                            <EyeOff className="size-4" />
                                                        ) : (
                                                            <Eye className="size-4" />
                                                        )}
                                                    </Button>
                                                </Form>

                                                <Form
                                                    {...destroyComment.form(
                                                        item.id,
                                                    )}
                                                    options={{
                                                        preserveScroll: true,
                                                    }}
                                                >
                                                    <Button
                                                        type="submit"
                                                        size="sm"
                                                        variant="ghost"
                                                        aria-label={t(
                                                            'Delete comment',
                                                        )}
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                </Form>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </article>
                        ))}
                    </>
                )}

                {tab === 'stories' && (
                    <>
                        <section className="rounded-2xl border bg-card p-5 shadow-xs">
                            <h2 className="font-medium">{t('New story')}</h2>
                            <p className="mt-0.5 mb-4 text-sm text-muted-foreground">
                                {t('Disappears from your card after a day.')}
                            </p>

                            <Form
                                {...storeStory.form()}
                                options={{ preserveScroll: true }}
                                onSuccess={storyImage.clear}
                                resetOnSuccess
                                disableWhileProcessing
                                className="flex flex-wrap items-end gap-3"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid min-w-48 flex-1 gap-2">
                                            <Label htmlFor="story-caption">
                                                {t('Caption')}
                                            </Label>
                                            <Input
                                                id="story-caption"
                                                name="caption"
                                                placeholder={t('Optional')}
                                            />
                                            <InputError
                                                message={errors.caption}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="story-image">
                                                {t('Picture')}
                                            </Label>
                                            <Input
                                                id="story-image"
                                                type="file"
                                                name="image"
                                                accept="image/*"
                                                required
                                                onChange={storyImage.onChange}
                                            />
                                            <InputError
                                                message={errors.image}
                                            />
                                            {/* Stories fill a phone screen. */}
                                            <ImageSizeHint
                                                picked={storyImage.picked}
                                                minWidth={720}
                                            />
                                        </div>

                                        <Button type="submit">
                                            {processing ? (
                                                <Spinner className="size-4" />
                                            ) : (
                                                <Upload className="size-4" />
                                            )}
                                            {t('Post story')}
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </section>

                        <div className="grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
                            {stories.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    {t('No stories yet.')}
                                </p>
                            )}

                            {stories.map((story) => (
                                <div
                                    key={story.id}
                                    className={cn(
                                        'rounded-xl border p-3',
                                        story.hasExpired && 'opacity-50',
                                    )}
                                >
                                    {story.imageUrl && (
                                        <img
                                            src={story.imageUrl}
                                            alt=""
                                            className="mb-2 aspect-[9/16] w-full rounded-lg bg-muted object-cover"
                                        />
                                    )}
                                    <p className="truncate text-sm">
                                        {story.caption ?? t('No caption')}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {story.hasExpired
                                            ? t('Expired')
                                            : story.expiresAt
                                              ? t('Expires :time', {
                                                    time: story.expiresAt,
                                                })
                                              : t('Doesn’t expire')}
                                    </p>
                                    <StoryViewers
                                        views={story.views}
                                        viewers={story.viewers}
                                        list={story.viewerList}
                                    />

                                    <Form
                                        {...destroyStory.form(story.id)}
                                        options={{ preserveScroll: true }}
                                        className="mt-2"
                                    >
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="ghost"
                                        >
                                            <Trash2 className="size-4" />
                                            {t('Delete')}
                                        </Button>
                                    </Form>
                                </div>
                            ))}
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

OwnerPosts.layout = {
    breadcrumbs: [{ title: 'Posts', href: index() }],
};
