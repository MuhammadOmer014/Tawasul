import { Form, usePage } from '@inertiajs/react';
import {
    Bookmark,
    Heart,
    LogIn,
    MessageSquare,
    MoreHorizontal,
    Send,
    Share,
    UserRound,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import MediaFrame from '@/components/public/media-frame';
import ShareSheet from '@/components/public/share-sheet';
import SignInSheet from '@/components/public/sign-in-sheet';
import StoriesStrip from '@/components/public/stories-strip';
import { Spinner } from '@/components/ui/spinner';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';
import { profileRoutes } from '@/lib/public-profile-routes';
import { cn } from '@/lib/utils';
import type {
    PublicProfile,
    PublicProfilePost,
    PublicProfileStory,
    SocialProvider,
    Visitor,
} from '@/types/public-profile';

type Props = {
    profile: PublicProfile;
    stories: PublicProfileStory[];
    posts: PublicProfilePost[];
    /** Stories this visitor has watched, shared with the avatar's ring. */
    seen: Set<number>;
    /** Opens the story player, which the page owns. */
    onOpenStory: (index: number) => void;
};

export default function PostsTab({
    profile,
    stories,
    posts,
    seen,
    onOpenStory,
}: Props) {
    const [open, setOpen] = useState<Record<number, boolean>>({});
    const [sharing, setSharing] = useState<number | null>(null);
    const [signingIn, setSigningIn] = useState(false);
    const [, copy] = useClipboard();

    const { props } = usePage();
    const visitor = props.visitor as Visitor | null;
    const socialProviders = props.socialProviders as SocialProvider[];

    const toggle = (
        setter: React.Dispatch<React.SetStateAction<Record<number, boolean>>>,
        id: number,
    ) => setter((current) => ({ ...current, [id]: !current[id] }));

    return (
        <div className="space-y-5">
            {stories.length > 0 && (
                <StoriesStrip
                    stories={stories}
                    seen={seen}
                    onOpen={onOpenStory}
                />
            )}

            {posts.length === 0 && (
                <p className="rounded-xl bg-card p-10 text-center text-sm text-muted-foreground shadow-sm">
                    {t(':name has not posted anything yet.', {
                        name: profile.name.split(' ')[0],
                    })}
                </p>
            )}

            {posts.map((post) => (
                <article
                    key={post.id}
                    className="rounded-xl bg-card p-4 shadow-sm"
                >
                    <header className="mb-3 flex items-center gap-2">
                        <span
                            className="size-8 shrink-0 overflow-hidden rounded-full bg-muted"
                            style={{
                                backgroundColor:
                                    profile.avatarBackground ?? undefined,
                            }}
                        >
                            {profile.avatarUrl && (
                                <img
                                    src={profile.avatarUrl}
                                    alt=""
                                    className="size-full object-cover"
                                />
                            )}
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-sm font-medium">
                                {profile.name}
                            </p>
                            {post.date && (
                                <p className="text-xs text-muted-foreground">
                                    {post.date}
                                </p>
                            )}
                        </div>

                        <button
                            type="button"
                            aria-label={t('Copy link to this profile')}
                            title={t('Copy link')}
                            onClick={() => copy(window.location.href)}
                            className="shrink-0 text-muted-foreground transition-colors hover:text-foreground"
                        >
                            <MoreHorizontal className="size-5" />
                        </button>
                    </header>

                    <MediaFrame
                        source={post.imageUrl}
                        alt={post.caption}
                        className="mb-3 aspect-square w-full rounded-lg"
                    />

                    <div className="mb-2 flex justify-between">
                        <div className="flex gap-4">
                            {visitor ? (
                                <Form
                                    {...profileRoutes(profile.key).like(
                                        post.id,
                                    )}
                                    options={{
                                        preserveScroll: true,
                                        preserveState: true,
                                    }}
                                >
                                    <button
                                        type="submit"
                                        aria-pressed={post.isLiked}
                                        aria-label={t('Like')}
                                        className={cn(
                                            'transition-colors',
                                            post.isLiked
                                                ? 'text-rose-500'
                                                : 'text-muted-foreground hover:text-foreground',
                                        )}
                                    >
                                        <Heart
                                            className={cn(
                                                'size-6',
                                                post.isLiked && 'fill-current',
                                            )}
                                        />
                                    </button>
                                </Form>
                            ) : (
                                <button
                                    type="button"
                                    aria-label={t('Like')}
                                    onClick={() => setSigningIn(true)}
                                    className="text-muted-foreground transition-colors hover:text-foreground"
                                >
                                    <Heart className="size-6" />
                                </button>
                            )}

                            <button
                                type="button"
                                aria-label={t('Comments')}
                                onClick={() => toggle(setOpen, post.id)}
                                className="text-muted-foreground transition-colors hover:text-foreground"
                            >
                                <MessageSquare className="size-6" />
                            </button>

                            <button
                                type="button"
                                aria-label={t('Share')}
                                onClick={() => setSharing(post.id)}
                                className="text-muted-foreground transition-colors hover:text-foreground"
                            >
                                <Share className="size-6" />
                            </button>
                        </div>

                        {visitor ? (
                            <Form
                                {...profileRoutes(profile.key).save(post.id)}
                                options={{
                                    preserveScroll: true,
                                    preserveState: true,
                                }}
                            >
                                <button
                                    type="submit"
                                    aria-pressed={post.isSaved}
                                    aria-label={t('Save')}
                                    className={cn(
                                        'transition-colors',
                                        post.isSaved
                                            ? 'text-foreground'
                                            : 'text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    <Bookmark
                                        className={cn(
                                            'size-6',
                                            post.isSaved && 'fill-current',
                                        )}
                                    />
                                </button>
                            </Form>
                        ) : (
                            <button
                                type="button"
                                aria-label={t('Save')}
                                onClick={() => setSigningIn(true)}
                                className="text-muted-foreground transition-colors hover:text-foreground"
                            >
                                <Bookmark className="size-6" />
                            </button>
                        )}
                    </div>

                    <div className="mb-1 flex items-center gap-4 text-sm">
                        <span className="font-medium">
                            {post.likes === 1
                                ? t(':count like', { count: post.likes })
                                : t(':count likes', { count: post.likes })}
                        </span>
                        <span className="flex items-center gap-1 text-muted-foreground">
                            <MessageSquare className="size-4" aria-hidden />
                            {post.comments.length === 1
                                ? t(':count comment', {
                                      count: post.comments.length,
                                  })
                                : t(':count comments', {
                                      count: post.comments.length,
                                  })}
                        </span>
                    </div>

                    <p className="mb-3 text-sm">
                        <span className="font-medium">{profile.name}</span>{' '}
                        {post.caption}
                    </p>

                    {post.comments.length > 0 && (
                        <>
                            <button
                                type="button"
                                onClick={() => toggle(setOpen, post.id)}
                                className="text-sm text-muted-foreground transition-colors hover:text-foreground"
                            >
                                {open[post.id]
                                    ? t('Hide comments')
                                    : t('View all :count comments', {
                                          count: post.comments.length,
                                      })}
                            </button>

                            {/* Collapsed still shows the newest, so a comment
                                you just left is visible without expanding. */}
                            <ul className="mt-2 space-y-3">
                                {(open[post.id]
                                    ? post.comments
                                    : post.comments.slice(-1)
                                ).map((item) => (
                                    <li
                                        key={item.id}
                                        className="flex items-start gap-2"
                                    >
                                        <span className="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-muted">
                                            <UserRound
                                                className="size-3.5 text-muted-foreground"
                                                aria-hidden
                                            />
                                        </span>
                                        <span className="min-w-0 flex-1 text-sm">
                                            <span className="font-medium">
                                                {item.author}
                                            </span>{' '}
                                            {item.body}
                                            {item.date && (
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.date}
                                                </span>
                                            )}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}

                    <div className="mt-3 border-t pt-3">
                        {visitor ? (
                            <Form
                                {...profileRoutes(profile.key).comment(post.id)}
                                resetOnSuccess
                                disableWhileProcessing
                                // Without these the page component remounts on
                                // success, throwing you back to the Home tab
                                // and to the top of the feed.
                                options={{
                                    preserveScroll: true,
                                    preserveState: true,
                                }}
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="flex items-center gap-2">
                                            <MediaFrame
                                                source={visitor.avatarUrl}
                                                alt={visitor.name}
                                                className="size-8 shrink-0 rounded-full bg-muted"
                                            />

                                            <input
                                                name="body"
                                                required
                                                placeholder={t(
                                                    'Add a comment...',
                                                )}
                                                aria-label={t('Add a comment')}
                                                className="min-w-0 flex-1 rounded-full bg-muted px-3 py-2 text-sm outline-none focus-visible:ring-3 focus-visible:ring-ring/40"
                                            />

                                            <button
                                                type="submit"
                                                aria-label={t('Post comment')}
                                                className="shrink-0 rounded-full p-2 text-foreground transition-colors hover:bg-accent"
                                            >
                                                {processing ? (
                                                    <Spinner className="size-4" />
                                                ) : (
                                                    <Send className="size-4" />
                                                )}
                                            </button>
                                        </div>

                                        <div className="ps-10">
                                            <InputError message={errors.body} />
                                        </div>
                                    </>
                                )}
                            </Form>
                        ) : (
                            <button
                                type="button"
                                onClick={() => setSigningIn(true)}
                                className="flex w-full items-center gap-2 text-start"
                            >
                                <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-muted">
                                    <LogIn
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                </span>
                                <span className="min-w-0 flex-1 rounded-full bg-muted px-3 py-2 text-sm text-muted-foreground">
                                    {t('Log in to comment')}
                                </span>
                                <Send
                                    className="size-4 shrink-0 text-foreground"
                                    aria-hidden
                                />
                            </button>
                        )}
                    </div>
                </article>
            ))}

            {signingIn && (
                <SignInSheet
                    providers={socialProviders}
                    message={t(
                        'Please log in to interact with posts and comments',
                    )}
                    onClose={() => setSigningIn(false)}
                />
            )}

            {sharing !== null && (
                <ShareSheet
                    url={window.location.href}
                    text={
                        posts.find((item) => item.id === sharing)?.caption ??
                        profile.name
                    }
                    onClose={() => setSharing(null)}
                />
            )}
        </div>
    );
}
