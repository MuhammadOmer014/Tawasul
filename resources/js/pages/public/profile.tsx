import { Head, usePage } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect, useState } from 'react';
import BottomNav from '@/components/public/bottom-nav';
import HomeTab from '@/components/public/home-tab';
import InquiryTab from '@/components/public/inquiry-tab';
import MediaBottomNav from '@/components/public/media-bottom-nav';
import type { MediaKind } from '@/components/public/media-bottom-nav';
import MediaTab from '@/components/public/media-tab';
import MoreTab from '@/components/public/more-tab';
import PostsTab from '@/components/public/posts-tab';
import ProductsCard from '@/components/public/products-card';
import PublicShell from '@/components/public/public-shell';
import ReviewsTab from '@/components/public/reviews-tab';
import ShopTab from '@/components/public/shop-tab';
import StoryViewer from '@/components/public/story-viewer';
import { profileTabs, tabKeys } from '@/components/public/tabs';
import { useProfileStories } from '@/hooks/use-profile-stories';
import { t } from '@/lib/i18n';
import { profileRoutes } from '@/lib/public-profile-routes';
import type {
    OrderPlaced,
    PhoneCountry,
    PublicOffering,
    PublicProfile,
    PublicProfileContact,
    PublicProfileHour,
    PublicProfileLink,
    PublicProfileMedium,
    PublicProfilePost,
    PublicProfileProject,
    PublicProfileReviews,
    PublicProfileStory,
} from '@/types/public-profile';

type Props = {
    profile: PublicProfile;
    links: PublicProfileLink[];
    hours: PublicProfileHour[];
    contacts: PublicProfileContact[];
    projects: PublicProfileProject[];
    media: PublicProfileMedium[];
    stories: PublicProfileStory[];
    posts: PublicProfilePost[];
    reviews: PublicProfileReviews;
    offerings: PublicOffering[];
    countries: PhoneCountry[];
    ordered: OrderPlaced | null;
};

/** The tab named in the address bar, if it is one we have. */
function tabFromUrl(): string {
    const asked = new URLSearchParams(window.location.search).get('tab');

    return asked !== null && tabKeys.has(asked) ? asked : 'home';
}

export default function PublicProfilePage({
    profile,
    links,
    hours,
    contacts,
    projects,
    media,
    stories,
    posts,
    reviews,
    offerings,
    countries,
    ordered,
}: Props) {
    const hasShop = offerings.length > 0;
    const hasPosts = posts.length > 0 || stories.length > 0;

    const [tab, setTab] = useState(() => {
        const asked = tabFromUrl();

        if (
            (asked === 'shop' && !hasShop) ||
            (asked === 'posts' && !hasPosts)
        ) {
            return 'home';
        }

        return asked;
    });

    // Empty sections stay out of the bar, and booking fills the gap: it shows
    // whenever the shop or the posts are missing, and only when both are
    // there does the bar stay without it.
    const tabs = profileTabs
        .filter((item) => {
            switch (item.key) {
                case 'shop':
                    return hasShop;
                case 'posts':
                    return hasPosts;
                case 'book':
                    return !(hasShop && hasPosts);
                default:
                    return true;
            }
        })
        .map((item) =>
            item.key === 'book'
                ? { ...item, href: profileRoutes(profile.key).bookUrl() }
                : item,
        );

    const watching = useProfileStories(profile.key, stories, posts);
    const { markPostsSeen } = watching;

    // Reading the feed, however you got there, counts as seeing its posts.
    useEffect(() => {
        if (tab === 'posts') {
            markPostsSeen();
        }
    }, [tab, markPostsSeen]);
    const [mediaKind, setMediaKind] = useState<MediaKind>('image');

    // Which product a row on the home tab asked for.
    const [openOffering, setOpenOffering] = useState<number | null>(null);

    // Every tab is already on the page, so switching is a state change, not a
    // visit. The address bar is rewritten in place purely so that leaving for
    // a sign-in provider and coming back lands on the tab you were reading.
    const openTab = (key: string) => {
        setTab(key);

        const url = new URL(window.location.href);

        if (key === 'home') {
            url.searchParams.delete('tab');
        } else {
            url.searchParams.set('tab', key);
        }

        window.history.replaceState(window.history.state, '', url);
    };

    // Sign-in bounces the visitor back here, so anything that went wrong is
    // reported on arrival. Dismissal is keyed to the message itself, since
    // Inertia keeps this component mounted across the round trip.
    const { props } = usePage();
    // Only visitor messages: an owner's dashboard error must never show here.
    const flash = props.flash as { visitorError?: string | null };
    const [dismissed, setDismissed] = useState<string | null>(null);
    const notice =
        (flash.visitorError ?? null) === dismissed
            ? null
            : (flash.visitorError ?? null);

    return (
        <>
            <Head title={profile.name} />

            <PublicShell>
                <main className="mx-auto w-full max-w-md px-4 py-5 pb-36">
                    {notice && (
                        <div
                            role="status"
                            className="mb-4 flex items-start gap-2 rounded-xl border border-destructive/30 bg-card p-3 text-sm shadow-sm"
                        >
                            <span className="min-w-0 flex-1">{notice}</span>
                            <button
                                type="button"
                                aria-label={t('Dismiss')}
                                onClick={() => setDismissed(notice)}
                                className="shrink-0 text-muted-foreground transition-colors hover:text-foreground"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                    )}

                    {tab === 'home' && (
                        <HomeTab
                            profile={profile}
                            links={links}
                            hours={hours}
                            projects={projects}
                            contacts={contacts}
                            onOpenNew={
                                watching.hasNew
                                    ? () => {
                                          // An unwatched story plays first;
                                          // otherwise the new post is in
                                          // the feed.
                                          if (watching.unseenStory !== -1) {
                                              watching.openStory(
                                                  watching.unseenStory,
                                              );
                                          } else {
                                              openTab('posts');
                                          }
                                      }
                                    : null
                            }
                            shop={
                                hasShop && (
                                    <ProductsCard
                                        name={profile.name}
                                        offerings={offerings}
                                        onOpen={(id) => {
                                            setOpenOffering(id);
                                            openTab('shop');
                                            window.scrollTo(0, 0);
                                        }}
                                    />
                                )
                            }
                        />
                    )}

                    {tab === 'shop' && hasShop && (
                        <ShopTab
                            profile={profile}
                            offerings={offerings}
                            countries={countries}
                            ordered={ordered}
                            openId={openOffering}
                        />
                    )}

                    {tab === 'inquiry' && (
                        <InquiryTab profile={profile} links={links} />
                    )}

                    {tab === 'posts' && hasPosts && (
                        <PostsTab
                            profile={profile}
                            stories={stories}
                            posts={posts}
                            seen={watching.seen}
                            onOpenStory={watching.openStory}
                        />
                    )}

                    {watching.storyAt !== null && (
                        <StoryViewer
                            stories={stories}
                            startAt={watching.storyAt}
                            onClose={watching.closeStory}
                            onView={watching.recordView}
                            views={watching.views}
                        />
                    )}

                    {tab === 'media' && (
                        <MediaTab media={media} kind={mediaKind} />
                    )}

                    {tab === 'more' && (
                        <MoreTab
                            profileKey={profile.key}
                            reviewCount={reviews.total}
                            onOpenReviews={() => openTab('reviews')}
                        />
                    )}

                    {tab === 'reviews' && (
                        <ReviewsTab profile={profile} reviews={reviews} />
                    )}

                    {profile.username && (
                        <p className="mt-8 text-center text-xs text-muted-foreground">
                            @{profile.username}
                        </p>
                    )}
                </main>

                {/*
                    The bar floats over the page, so whatever is scrolling past
                    would otherwise run straight into it. This fades the page
                    up behind the bar instead of letting text collide with it,
                    stopping short of the frame on every side.
                */}
                <div
                    aria-hidden
                    className="pointer-events-none fixed bottom-3 left-1/2 z-10 h-32 w-[calc(100%-1.5rem)] max-w-md -translate-x-1/2 rounded-b-2xl bg-linear-to-t from-canvas from-40% to-transparent"
                />

                {/* Browsing media swaps the main bar for the media menu. */}
                {tab === 'media' ? (
                    <MediaBottomNav
                        active={mediaKind}
                        onChange={setMediaKind}
                        onBack={() => openTab('home')}
                    />
                ) : (
                    <BottomNav
                        tabs={tabs}
                        active={tab === 'reviews' ? 'more' : tab}
                        onChange={openTab}
                    />
                )}
            </PublicShell>
        </>
    );
}
