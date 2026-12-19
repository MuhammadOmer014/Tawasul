import { Form, Head, usePage } from '@inertiajs/react';
import { Check, EyeOff, Star } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index, respond, toggle } from '@/routes/owner/reviews';

type OwnerReview = {
    id: number;
    author: string;
    rating: number;
    comment: string;
    response: string | null;
    isPublished: boolean;
    date: string | null;
};

export default function Reviews({
    reviews,
    waiting,
}: {
    reviews: OwnerReview[];
    waiting: number;
}) {
    const { props } = usePage();
    const flash = props.flash as { status?: string | null };

    return (
        <>
            <Head title={t('Reviews')} />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {t('Reviews')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {waiting > 0
                            ? t(':count waiting for your approval.', {
                                  count: waiting,
                              })
                            : t('Nothing waiting for approval.')}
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

                {reviews.length === 0 && (
                    <p className="rounded-xl border p-10 text-center text-sm text-muted-foreground">
                        {t('Nobody has left a review yet.')}
                    </p>
                )}

                {reviews.map((review) => (
                    <article
                        key={review.id}
                        className="rounded-2xl border bg-card p-5 shadow-xs"
                    >
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div className="flex items-center gap-2">
                                    <h2 className="font-medium">
                                        {review.author}
                                    </h2>
                                    {!review.isPublished && (
                                        <Badge variant="secondary">
                                            {t('Waiting')}
                                        </Badge>
                                    )}
                                </div>

                                <div
                                    className="mt-1 flex items-center gap-0.5"
                                    aria-label={t(':rating out of 5', {
                                        rating: review.rating,
                                    })}
                                >
                                    {[1, 2, 3, 4, 5].map((star) => (
                                        <Star
                                            key={star}
                                            aria-hidden
                                            className={cn(
                                                'size-4',
                                                star <= review.rating
                                                    ? 'fill-primary text-primary'
                                                    : 'text-muted-foreground/40',
                                            )}
                                        />
                                    ))}
                                    <span className="ms-2 text-xs text-muted-foreground">
                                        {review.date}
                                    </span>
                                </div>
                            </div>

                            <Form
                                {...toggle.form(review.id)}
                                options={{ preserveScroll: true }}
                            >
                                <Button
                                    type="submit"
                                    size="sm"
                                    variant={
                                        review.isPublished ? 'ghost' : 'default'
                                    }
                                >
                                    {review.isPublished ? (
                                        <EyeOff className="size-4" />
                                    ) : (
                                        <Check className="size-4" />
                                    )}
                                    {review.isPublished
                                        ? t('Hide')
                                        : t('Approve')}
                                </Button>
                            </Form>
                        </div>

                        <p className="mt-3 text-sm">{review.comment}</p>

                        <Form
                            {...respond.form(review.id)}
                            options={{ preserveScroll: true }}
                            disableWhileProcessing
                            className="mt-4 grid gap-2 border-t pt-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <label
                                        htmlFor={`response-${review.id}`}
                                        className="text-sm font-medium"
                                    >
                                        {t('Your reply')}
                                    </label>
                                    <textarea
                                        id={`response-${review.id}`}
                                        name="response"
                                        rows={2}
                                        required
                                        defaultValue={review.response ?? ''}
                                        className="rounded-md border border-input bg-transparent p-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    />
                                    <InputError message={errors.response} />

                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="outline"
                                        className="justify-self-start"
                                    >
                                        {processing && (
                                            <Spinner className="size-4" />
                                        )}
                                        {review.response
                                            ? t('Update reply')
                                            : t('Reply')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    </article>
                ))}
            </div>
        </>
    );
}

Reviews.layout = {
    breadcrumbs: [{ title: 'Reviews', href: index() }],
};
