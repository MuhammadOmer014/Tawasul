import { Head, usePage } from '@inertiajs/react';
import { Check } from 'lucide-react';
import BookerBookingCard from '@/components/public/booker-booking-card';
import PublicShell from '@/components/public/public-shell';
import { t } from '@/lib/i18n';
import type { BookerBooking } from '@/types/booker';

type Props = {
    booking: BookerBooking;
    /** Just cancelled from this page. */
    cancelled: boolean;
};

/**
 * One booking, opened from the link in a confirmation or reminder email.
 */
export default function MyBooking({ booking, cancelled }: Props) {
    const { props } = usePage();
    const flash = props.flash as { visitorError?: string | null };

    return (
        <>
            <Head title={t('Your booking')} />

            <PublicShell>
                <main className="mx-auto w-full max-w-md px-4 py-6 pb-12">
                    <h1 className="mb-5 text-2xl font-bold">
                        {t('Your booking')}
                    </h1>

                    {cancelled && (
                        <p
                            role="status"
                            className="mb-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100"
                        >
                            <Check
                                className="mt-0.5 size-4 shrink-0"
                                aria-hidden
                            />
                            {t(
                                'Your booking was cancelled and :name has been told.',
                                { name: booking.with.name },
                            )}
                        </p>
                    )}

                    {flash.visitorError && (
                        <p
                            role="alert"
                            className="mb-4 rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm"
                        >
                            {flash.visitorError}
                        </p>
                    )}

                    <BookerBookingCard booking={booking} />

                    <a
                        href={booking.with.url}
                        className="mt-6 block rounded-lg border bg-card px-4 py-3 text-center font-medium transition-colors hover:bg-accent"
                    >
                        {t('Visit :name', { name: booking.with.name })}
                    </a>
                </main>
            </PublicShell>
        </>
    );
}
