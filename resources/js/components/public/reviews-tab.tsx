import { Form } from '@inertiajs/react';
import { Search, Star } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import EmptyNote from '@/components/public/empty-note';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { profileRoutes } from '@/lib/public-profile-routes';
import { cn } from '@/lib/utils';
import type {
    PublicProfile,
    PublicProfileReviews,
} from '@/types/public-profile';

type Props = {
    profile: PublicProfile;
    reviews: PublicProfileReviews;
};

const STARS = [1, 2, 3, 4, 5];

/**
 * A row of stars, filled up to `rating`.
 */
function Stars({ rating, className }: { rating: number; className?: string }) {
    return (
        <span className="flex" aria-label={t(':rating out of 5', { rating })}>
            {STARS.map((star) => (
                <Star
                    key={star}
                    aria-hidden
                    className={cn(
                        'size-4',
                        className,
                        star <= rating
                            ? 'fill-amber-400 text-amber-400'
                            : 'text-muted-foreground/30',
                    )}
                />
            ))}
        </span>
    );
}

export default function ReviewsTab({ profile, reviews }: Props) {
    const [filter, setFilter] = useState<number | 'all'>('all');
    const [search, setSearch] = useState('');
    const [writing, setWriting] = useState(false);
    const [rating, setRating] = useState(0);

    const visible = reviews.items.filter((item) => {
        if (filter !== 'all' && item.rating !== filter) {
            return false;
        }

        return item.comment.toLowerCase().includes(search.trim().toLowerCase());
    });

    return (
        <div className="space-y-5">
            <section className="rounded-xl bg-card p-6 shadow-sm">
                <div className="mb-5 flex items-start justify-between gap-4">
                    <div>
                        <div className="flex items-baseline gap-2">
                            <span className="text-3xl font-bold">
                                {reviews.total > 0
                                    ? reviews.average.toFixed(1)
                                    : '—'}
                            </span>
                            <Stars rating={Math.round(reviews.average)} />
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {reviews.total === 1
                                ? t(':count review', { count: reviews.total })
                                : t(':count reviews', { count: reviews.total })}
                        </p>
                    </div>

                    <Button
                        type="button"
                        className="shrink-0 rounded-lg"
                        onClick={() => setWriting((current) => !current)}
                    >
                        {writing ? t('Cancel') : t('Write a review')}
                    </Button>
                </div>

                <div className="space-y-2">
                    {[5, 4, 3, 2, 1].map((stars) => {
                        const count = reviews.distribution[String(stars)] ?? 0;
                        const percent =
                            reviews.total === 0
                                ? 0
                                : (count / reviews.total) * 100;

                        return (
                            <div
                                key={stars}
                                className="flex items-center gap-2"
                            >
                                <span className="flex w-10 items-center gap-1 text-sm">
                                    {stars}
                                    <Star
                                        aria-hidden
                                        className="size-3 fill-amber-400 text-amber-400"
                                    />
                                </span>
                                <div className="h-2 flex-1 overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full rounded-full bg-amber-400"
                                        style={{ width: `${percent}%` }}
                                    />
                                </div>
                                <span className="w-8 text-end text-sm text-muted-foreground">
                                    {count}
                                </span>
                            </div>
                        );
                    })}
                </div>
            </section>

            {writing && (
                <section className="rounded-xl bg-card p-6 shadow-sm">
                    <h2 className="mb-4 font-medium">{t('Write a review')}</h2>

                    <Form
                        {...profileRoutes(profile.key).review()}
                        disableWhileProcessing
                        options={{
                            preserveScroll: true,
                            preserveState: true,
                        }}
                        onSuccess={() => {
                            setWriting(false);
                            setRating(0);
                        }}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="rating"
                                    value={rating || ''}
                                />

                                <div>
                                    <p className="mb-2 text-sm text-muted-foreground">
                                        {t('Rating')}
                                    </p>
                                    <div className="flex gap-1">
                                        {STARS.map((star) => (
                                            <button
                                                key={star}
                                                type="button"
                                                onClick={() => setRating(star)}
                                                aria-label={
                                                    star === 1
                                                        ? t(':count star', {
                                                              count: star,
                                                          })
                                                        : t(':count stars', {
                                                              count: star,
                                                          })
                                                }
                                                aria-pressed={rating === star}
                                                className="p-1"
                                            >
                                                <Star
                                                    className={cn(
                                                        'size-6 transition-colors',
                                                        star <= rating
                                                            ? 'fill-amber-400 text-amber-400'
                                                            : 'text-muted-foreground/30',
                                                    )}
                                                />
                                            </button>
                                        ))}
                                    </div>
                                    <InputError message={errors.rating} />
                                </div>

                                <div>
                                    <input
                                        name="author_name"
                                        required
                                        placeholder={t('Your name')}
                                        className="w-full rounded-lg border bg-transparent p-3 text-sm outline-none focus-visible:ring-3 focus-visible:ring-ring/40"
                                    />
                                    <InputError message={errors.author_name} />
                                </div>

                                <div>
                                    <textarea
                                        name="comment"
                                        required
                                        rows={4}
                                        placeholder={t(
                                            'Share your experience working with :name…',
                                            {
                                                name: profile.name.split(
                                                    ' ',
                                                )[0],
                                            },
                                        )}
                                        className="w-full rounded-lg border bg-transparent p-3 text-sm outline-none focus-visible:ring-3 focus-visible:ring-ring/40"
                                    />
                                    <InputError message={errors.comment} />
                                </div>

                                <div className="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="rounded-lg"
                                        onClick={() => setWriting(false)}
                                    >
                                        {t('Cancel')}
                                    </Button>
                                    <Button
                                        type="submit"
                                        className="rounded-lg"
                                        disabled={rating === 0}
                                    >
                                        {processing && <Spinner />}
                                        {t('Submit review')}
                                    </Button>
                                </div>

                                <p className="text-xs text-muted-foreground">
                                    {t(
                                        'Reviews appear once :name approves them.',
                                        {
                                            name: profile.name.split(' ')[0],
                                        },
                                    )}
                                </p>
                            </>
                        )}
                    </Form>
                </section>
            )}

            <section className="rounded-xl bg-card p-6 shadow-sm">
                {reviews.total === 0 ? (
                    <EmptyNote>
                        {t('No reviews yet. Be the first to leave one.')}
                    </EmptyNote>
                ) : (
                    <>
                        <div className="relative mb-3">
                            <Search
                                aria-hidden
                                className="absolute start-3 top-3.5 size-5 text-muted-foreground"
                            />
                            <input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder={t('Search reviews')}
                                aria-label={t('Search reviews')}
                                className="w-full rounded-lg bg-muted/60 p-3 ps-10 text-sm outline-none focus-visible:ring-3 focus-visible:ring-ring/40"
                            />
                        </div>

                        <div className="flex gap-2 overflow-x-auto pb-2">
                            <button
                                type="button"
                                onClick={() => setFilter('all')}
                                className={cn(
                                    'shrink-0 rounded-full px-3 py-1.5 text-sm transition-colors',
                                    filter === 'all'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-muted hover:bg-accent',
                                )}
                            >
                                {t('All reviews')}
                            </button>

                            {[5, 4, 3, 2, 1].map((stars) => (
                                <button
                                    key={stars}
                                    type="button"
                                    onClick={() => setFilter(stars)}
                                    className={cn(
                                        'flex shrink-0 items-center gap-1 rounded-full px-3 py-1.5 text-sm transition-colors',
                                        filter === stars
                                            ? 'bg-primary text-primary-foreground'
                                            : 'bg-muted hover:bg-accent',
                                    )}
                                >
                                    {stars}
                                    <Star
                                        aria-hidden
                                        className={cn(
                                            'size-3',
                                            filter === stars
                                                ? 'fill-current'
                                                : 'fill-amber-400 text-amber-400',
                                        )}
                                    />
                                </button>
                            ))}
                        </div>

                        <ul className="mt-4 divide-y">
                            {visible.length === 0 ? (
                                <li className="py-8 text-center text-sm text-muted-foreground">
                                    {t('No reviews match your filters.')}
                                </li>
                            ) : (
                                visible.map((item) => (
                                    <li key={item.id} className="py-4">
                                        <p className="font-medium">
                                            {item.author}
                                        </p>
                                        <div className="mt-1 flex items-center gap-2">
                                            <Stars
                                                rating={item.rating}
                                                className="size-3"
                                            />
                                            {item.date && (
                                                <span className="text-xs text-muted-foreground">
                                                    {item.date}
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-2 text-sm text-pretty text-muted-foreground">
                                            {item.comment}
                                        </p>
                                    </li>
                                ))
                            )}
                        </ul>
                    </>
                )}
            </section>
        </div>
    );
}
