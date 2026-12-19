import { Form, Link } from '@inertiajs/react';
import { CalendarDays, CalendarPlus, Clock, Sparkles, X } from 'lucide-react';
import { useState } from 'react';
import MediaFrame from '@/components/public/media-frame';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { BookerBooking } from '@/types/booker';

const tone: Record<string, string> = {
    pending:
        'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    confirmed:
        'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
    cancelled: 'bg-muted text-muted-foreground line-through',
    completed: 'bg-muted text-muted-foreground',
};

/** Status values from the server, in the booker's words. */
const STATUS_LABELS: Record<string, string> = {
    pending: 'Awaiting confirmation',
    confirmed: 'Confirmed',
    cancelled: 'Cancelled',
    completed: 'Completed',
};

type Props = {
    booking: BookerBooking;
    /** Link the card to the booking's own page, as the list does. */
    linkToDetails?: boolean;
    className?: string;
};

/**
 * One booking: with whom, when, where it stands, and what can be done.
 *
 * Cancelling asks twice, as it cannot be undone from here.
 */
export default function BookerBookingCard({
    booking,
    linkToDetails = false,
    className,
}: Props) {
    const [confirming, setConfirming] = useState(false);

    return (
        <article className={cn('rounded-xl border bg-card p-4', className)}>
            <header className="flex items-center gap-3">
                <span className="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted">
                    <MediaFrame
                        source={booking.with.avatarUrl}
                        alt={booking.with.name}
                        className="size-full"
                    />
                </span>
                <div className="min-w-0 flex-1">
                    <a
                        href={booking.with.url}
                        className="block truncate font-semibold hover:underline"
                    >
                        {booking.with.name}
                    </a>
                    <span
                        className={cn(
                            'mt-0.5 inline-block rounded-full px-2 py-0.5 text-xs font-medium',
                            tone[booking.status],
                        )}
                    >
                        {t(STATUS_LABELS[booking.status] ?? booking.status)}
                    </span>
                </div>
            </header>

            <dl className="mt-4 space-y-2 text-sm">
                {booking.service && (
                    <Row icon={Sparkles} label={t('Service')}>
                        {booking.service}
                    </Row>
                )}
                <Row icon={CalendarDays} label={t('Date')}>
                    {booking.date}
                </Row>
                <Row icon={Clock} label={t('Time')}>
                    {booking.time}
                </Row>
            </dl>

            {booking.status === 'pending' && (
                <p className="mt-3 text-xs text-muted-foreground">
                    {t('You will get an email as soon as :name confirms it.', {
                        name: booking.with.name,
                    })}
                </p>
            )}

            <div className="mt-4 flex flex-wrap gap-2">
                {booking.googleCalendarUrl &&
                    booking.status !== 'completed' && (
                        <a
                            href={booking.googleCalendarUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-medium transition-colors hover:bg-accent"
                        >
                            <CalendarPlus className="size-4" aria-hidden />
                            {t('Add to Google Calendar')}
                        </a>
                    )}

                {linkToDetails && (
                    <Link
                        href={booking.manageUrl}
                        className="inline-flex items-center rounded-full border px-3 py-1.5 text-sm font-medium transition-colors hover:bg-accent"
                    >
                        {t('Details')}
                    </Link>
                )}

                {booking.canCancel && !confirming && (
                    <button
                        type="button"
                        onClick={() => setConfirming(true)}
                        className="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium text-destructive transition-colors hover:bg-destructive/10"
                    >
                        <X className="size-4" aria-hidden />
                        {t('Cancel booking')}
                    </button>
                )}
            </div>

            {booking.canCancel && confirming && (
                <Form
                    action={booking.cancelUrl}
                    method="post"
                    options={{ preserveScroll: true }}
                    className="mt-4 rounded-lg border border-destructive/30 bg-destructive/5 p-3"
                >
                    {({ processing }) => (
                        <>
                            <p className="text-sm">
                                {t(
                                    'Cancel your appointment with :name? This cannot be undone.',
                                    { name: booking.with.name },
                                )}
                            </p>
                            <div className="mt-3 flex gap-2">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="inline-flex items-center gap-1.5 rounded-lg bg-destructive px-3 py-1.5 text-sm font-medium text-white transition-opacity hover:opacity-90 disabled:opacity-60"
                                >
                                    {processing && <Spinner />}
                                    {t('Yes, cancel it')}
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setConfirming(false)}
                                    className="rounded-lg border bg-card px-3 py-1.5 text-sm font-medium transition-colors hover:bg-accent"
                                >
                                    {t('Keep it')}
                                </button>
                            </div>
                        </>
                    )}
                </Form>
            )}
        </article>
    );
}

function Row({
    icon: Icon,
    label,
    children,
}: {
    icon: typeof Clock;
    label: string;
    children: string;
}) {
    return (
        <div className="flex items-center gap-2">
            <Icon
                className="size-4 shrink-0 text-muted-foreground"
                aria-hidden
            />
            <dt className="sr-only">{label}</dt>
            <dd className="font-medium">{children}</dd>
        </div>
    );
}
