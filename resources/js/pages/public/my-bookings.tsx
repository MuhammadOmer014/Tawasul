import { Head, usePage } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';
import BookerBookingCard from '@/components/public/booker-booking-card';
import PublicShell from '@/components/public/public-shell';
import SocialButtons from '@/components/public/social-buttons';
import { t } from '@/lib/i18n';
import type { BookerBooking } from '@/types/booker';
import type { SocialProvider } from '@/types/public-profile';

type Props = {
    signedIn: boolean;
    upcoming: BookerBooking[];
    past: BookerBooking[];
};

/**
 * Everything a signed-in visitor has booked. Signed out, it offers the
 * sign-in buttons, which come straight back here.
 */
export default function MyBookings({ signedIn, upcoming, past }: Props) {
    const { props } = usePage();
    const providers = props.socialProviders as SocialProvider[];
    const flash = props.flash as { visitorError?: string | null };

    return (
        <>
            <Head title={t('My bookings')} />

            <PublicShell>
                <main className="mx-auto w-full max-w-md px-4 py-6 pb-12">
                    <h1 className="text-2xl font-bold">{t('My bookings')}</h1>

                    {flash.visitorError && (
                        <p
                            role="alert"
                            className="mt-4 rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm"
                        >
                            {flash.visitorError}
                        </p>
                    )}

                    {!signedIn ? (
                        <section className="mt-6 rounded-xl border bg-card p-5 text-center">
                            <CalendarDays
                                className="mx-auto size-10 text-muted-foreground"
                                aria-hidden
                            />
                            <p className="mt-3 font-medium">
                                {t(
                                    'Sign in to see the appointments you booked.',
                                )}
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {t(
                                    'Booked as a guest? Use the link in your confirmation or reminder email.',
                                )}
                            </p>
                            <SocialButtons
                                providers={providers}
                                className="mt-5"
                            />
                        </section>
                    ) : (
                        <>
                            <section className="mt-6">
                                <h2 className="mb-3 text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                                    {t('Upcoming')}
                                </h2>
                                {upcoming.length === 0 ? (
                                    <p className="rounded-xl border border-dashed p-5 text-center text-sm text-muted-foreground">
                                        {t(
                                            'You have no upcoming appointments.',
                                        )}
                                    </p>
                                ) : (
                                    <div className="space-y-3">
                                        {upcoming.map((booking) => (
                                            <BookerBookingCard
                                                key={booking.id}
                                                booking={booking}
                                                linkToDetails
                                            />
                                        ))}
                                    </div>
                                )}
                            </section>

                            {past.length > 0 && (
                                <section className="mt-8">
                                    <h2 className="mb-3 text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                                        {t('Past and cancelled')}
                                    </h2>
                                    <div className="space-y-3 opacity-80">
                                        {past.map((booking) => (
                                            <BookerBookingCard
                                                key={booking.id}
                                                booking={booking}
                                            />
                                        ))}
                                    </div>
                                </section>
                            )}
                        </>
                    )}
                </main>
            </PublicShell>
        </>
    );
}
