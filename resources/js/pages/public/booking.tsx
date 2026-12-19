import { Form, Head, Link, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    Check,
    ChevronLeft,
    ChevronRight,
    Clock,
    Mail,
    Sparkles,
} from 'lucide-react';
import InputError from '@/components/input-error';
import MediaFrame from '@/components/public/media-frame';
import PublicShell from '@/components/public/public-shell';
import SocialButtons from '@/components/public/social-buttons';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { locale, t } from '@/lib/i18n';
import { formatDuration, formatPrice } from '@/lib/money';
import { profileRoutes } from '@/lib/public-profile-routes';
import type { ProfileKey } from '@/lib/public-profile-routes';
import { cn } from '@/lib/utils';
import { bookings as visitorBookings } from '@/routes/visitor';
import type {
    BookingDay,
    BookingSlot,
    PhoneCountry,
    SocialProvider,
    Visitor,
} from '@/types/public-profile';

type BookingProfile = {
    name: string;
    username: string | null;
    key: ProfileKey;
    title: string | null;
    avatarUrl: string | null;
    avatarBackground: string | null;
};

type Props = {
    profile: BookingProfile;
    calendar: {
        month: string;
        label: string;
        previous: string | null;
        next: string;
        days: BookingDay[];
    };
    date: string | null;
    dateLabel: string | null;
    slots: BookingSlot[];
    time: string | null;
    timeLabel: string | null;
    countries: PhoneCountry[];
    service: {
        id: number;
        name: string;
        price: string | null;
        currency: string | null;
        durationMinutes: number | null;
    } | null;
    booked: {
        date: string;
        time: string;
        email: string | null;
        service: string | null;
    } | null;
};

const steps = ['Date', 'Time', 'Confirm'];

/**
 * Short weekday names, Sunday first, in the interface language. 7 January
 * 2024 was a Sunday, so the week that follows it gives the names in order.
 */
function weekdayNames(): string[] {
    const format = new Intl.DateTimeFormat(locale(), { weekday: 'short' });

    return Array.from({ length: 7 }, (_, index) =>
        format.format(new Date(2024, 0, 7 + index)),
    );
}

/** The 1–2–3 rail across the top, filled in as far as you have got. */
function Stepper({ at }: { at: number }) {
    return (
        <ol className="mb-8 flex items-start">
            {steps.map((step, index) => (
                <li
                    key={step}
                    className={cn(
                        'flex items-center',
                        index > 0 && 'flex-1 flex-row-reverse',
                    )}
                >
                    <span className="flex w-14 shrink-0 flex-col items-center gap-1.5">
                        <span
                            className={cn(
                                'flex size-8 items-center justify-center rounded-full text-sm font-semibold',
                                index <= at
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-muted-foreground',
                            )}
                        >
                            {index + 1}
                        </span>
                        <span className="text-xs text-muted-foreground">
                            {t(step)}
                        </span>
                    </span>

                    {index > 0 && (
                        <span
                            aria-hidden
                            className={cn(
                                'mt-4 h-0.5 flex-1',
                                index <= at ? 'bg-primary' : 'bg-muted',
                            )}
                        />
                    )}
                </li>
            ))}
        </ol>
    );
}

/** A labelled line in the summary panels. */
function Detail({
    icon: Icon,
    label,
    value,
}: {
    icon: typeof CalendarDays;
    label: string;
    value: string;
}) {
    return (
        <div className="flex items-start gap-3">
            <Icon className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
            <div className="min-w-0">
                <p className="text-sm text-muted-foreground">{label}</p>
                <p className="font-medium">{value}</p>
            </div>
        </div>
    );
}

export default function BookingPage({
    profile,
    calendar,
    date,
    dateLabel,
    slots,
    time,
    timeLabel,
    countries,
    service,
    booked,
}: Props) {
    const { props } = usePage();
    const visitor = props.visitor as Visitor | null;
    const socialProviders = props.socialProviders as SocialProvider[];

    const at = date === null ? 0 : time === null ? 1 : 2;

    const routes = profileRoutes(profile.key);

    // Every step is a URL, so signing in half-way through comes back to the
    // same place and the back button walks the flow in reverse.
    // A service chosen in the shop is carried through every step.
    const withService = (query: Record<string, string>) =>
        routes.bookUrl({
            query: service ? { ...query, service: String(service.id) } : query,
        });
    const stepUrl = (query: Record<string, string>) =>
        withService({ month: calendar.month, ...query });
    const serviceSummary = service
        ? [
              formatDuration(service.durationMinutes),
              formatPrice(service.price, service.currency),
          ]
              .filter(Boolean)
              .join(' · ')
        : '';

    return (
        <>
            <Head title={t('Book :name', { name: profile.name })} />

            <PublicShell>
                <main className="mx-auto w-full max-w-md px-4 py-5 pb-12">
                    {booked ? (
                        <div className="pt-10 text-center">
                            <span className="mx-auto flex size-16 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-950">
                                <Check
                                    className="size-8 text-emerald-600 dark:text-emerald-400"
                                    aria-hidden
                                />
                            </span>

                            <h1 className="mt-5 text-2xl font-bold">
                                {t('Booking request sent!')}
                            </h1>
                            <p className="mx-auto mt-2 max-w-xs text-muted-foreground">
                                {t(
                                    'You asked for :date at :time. :name still needs to confirm it.',
                                    {
                                        date: booked.date,
                                        time: booked.time,
                                        name: profile.name,
                                    },
                                )}
                            </p>

                            <div
                                role="status"
                                className="mt-5 flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 text-start text-sm text-sky-900 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-100"
                            >
                                <Mail
                                    className="mt-0.5 size-4 shrink-0"
                                    aria-hidden
                                />
                                <p>
                                    {booked.email
                                        ? t(
                                              'Once it is confirmed, you will get a confirmation email at :email.',
                                              { email: booked.email },
                                          )
                                        : t(
                                              'Once it is confirmed, you will get a confirmation email.',
                                          )}
                                </p>
                            </div>

                            <div className="mt-6 space-y-4 rounded-xl bg-muted/60 p-4 text-start">
                                {booked.service && (
                                    <Detail
                                        icon={Sparkles}
                                        label={t('Service')}
                                        value={booked.service}
                                    />
                                )}
                                <Detail
                                    icon={CalendarDays}
                                    label={t('Date')}
                                    value={booked.date}
                                />
                                <Detail
                                    icon={Clock}
                                    label={t('Time')}
                                    value={booked.time}
                                />
                            </div>

                            <Link
                                href={routes.show()}
                                className="mt-6 block rounded-lg bg-primary px-4 py-3 text-center font-medium text-primary-foreground transition-opacity hover:opacity-90"
                            >
                                {t('Back to Profile')}
                            </Link>

                            <Link
                                href={routes.book()}
                                className="mt-3 block rounded-lg border bg-card px-4 py-3 text-center font-medium transition-colors hover:bg-accent"
                            >
                                {t('Book Another Appointment')}
                            </Link>

                            {visitor && (
                                <Link
                                    href={visitorBookings()}
                                    className="mt-3 block rounded-lg border bg-card px-4 py-3 text-center font-medium transition-colors hover:bg-accent"
                                >
                                    {t('My bookings')}
                                </Link>
                            )}
                        </div>
                    ) : (
                        <>
                            <header className="mb-6 flex items-center gap-3">
                                <Link
                                    href={routes.show()}
                                    aria-label={t('Back to profile')}
                                    className="shrink-0 text-muted-foreground transition-colors hover:text-foreground"
                                >
                                    <ChevronLeft className="size-6" />
                                </Link>
                                <h1 className="text-xl font-bold">
                                    {t('Book an Appointment')}
                                </h1>
                            </header>

                            {service && (
                                <div className="mb-6 flex items-center gap-3 rounded-xl border bg-card p-3">
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                                        <Sparkles
                                            className="size-5"
                                            aria-hidden
                                        />
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate font-medium">
                                            {service.name}
                                        </p>
                                        {serviceSummary && (
                                            <p className="text-sm text-muted-foreground">
                                                {serviceSummary}
                                            </p>
                                        )}
                                    </div>
                                    <Link
                                        href={routes.bookUrl({
                                            query: { month: calendar.month },
                                        })}
                                        className="shrink-0 text-sm text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                                    >
                                        {t('Remove')}
                                    </Link>
                                </div>
                            )}

                            <Stepper at={at} />

                            {at === 0 && (
                                <section aria-label={t('Choose a date')}>
                                    <div className="mb-4 flex items-center justify-between">
                                        {calendar.previous === null ? (
                                            <ChevronLeft
                                                aria-hidden
                                                className="size-6 opacity-30"
                                            />
                                        ) : (
                                            <Link
                                                href={withService({
                                                    month: calendar.previous,
                                                })}
                                                aria-label={t('Previous month')}
                                                preserveScroll
                                                className="text-foreground transition-colors hover:text-muted-foreground"
                                            >
                                                <ChevronLeft className="size-6" />
                                            </Link>
                                        )}

                                        <h2 className="font-medium">
                                            {calendar.label}
                                        </h2>

                                        <Link
                                            href={withService({
                                                month: calendar.next,
                                            })}
                                            aria-label={t('Next month')}
                                            preserveScroll
                                            className="text-foreground transition-colors hover:text-muted-foreground"
                                        >
                                            <ChevronRight className="size-6" />
                                        </Link>
                                    </div>

                                    <div className="grid grid-cols-7 gap-y-2 text-center">
                                        {weekdayNames().map((weekday) => (
                                            <span
                                                key={weekday}
                                                className="py-2 text-sm text-muted-foreground"
                                            >
                                                {weekday}
                                            </span>
                                        ))}

                                        {calendar.days.map((day) =>
                                            day.available ? (
                                                <Link
                                                    key={day.date}
                                                    href={stepUrl({
                                                        date: day.date,
                                                    })}
                                                    preserveScroll
                                                    className={cn(
                                                        'mx-auto flex size-10 items-center justify-center rounded-full text-sm font-medium transition-colors hover:bg-accent',
                                                        day.isToday &&
                                                            'ring-1 ring-foreground',
                                                    )}
                                                >
                                                    {day.day}
                                                </Link>
                                            ) : (
                                                <span
                                                    key={day.date}
                                                    className={cn(
                                                        'mx-auto flex size-10 items-center justify-center rounded-full text-sm text-muted-foreground/50',
                                                        day.isToday &&
                                                            'ring-1 ring-border',
                                                    )}
                                                >
                                                    {day.day}
                                                </span>
                                            ),
                                        )}
                                    </div>

                                    <p className="mt-6 text-center text-xs text-muted-foreground">
                                        {t(
                                            'Days are open when :name is, going by the hours on their card.',
                                            {
                                                name: profile.name.split(
                                                    ' ',
                                                )[0],
                                            },
                                        )}
                                    </p>
                                </section>
                            )}

                            {at === 1 && (
                                <section aria-label={t('Choose a time')}>
                                    <div className="mb-4 flex items-center gap-3">
                                        <Link
                                            href={withService({
                                                month: calendar.month,
                                            })}
                                            aria-label={t(
                                                'Back to the calendar',
                                            )}
                                            preserveScroll
                                            className="shrink-0 text-muted-foreground transition-colors hover:text-foreground"
                                        >
                                            <ChevronLeft className="size-5" />
                                        </Link>
                                        <h2 className="font-medium">
                                            {dateLabel}
                                        </h2>
                                    </div>

                                    {slots.length === 0 ? (
                                        <p className="rounded-xl bg-card p-10 text-center text-sm text-muted-foreground shadow-sm">
                                            {t(
                                                'There are no times left on this day.',
                                            )}
                                        </p>
                                    ) : (
                                        <div className="grid grid-cols-2 gap-3">
                                            {slots.map((slot) =>
                                                slot.available ? (
                                                    <Link
                                                        key={slot.time}
                                                        href={stepUrl({
                                                            date: date ?? '',
                                                            time: slot.time,
                                                        })}
                                                        preserveScroll
                                                        className="rounded-lg border bg-card py-4 text-center text-sm font-medium transition-colors hover:bg-accent"
                                                    >
                                                        {slot.label}
                                                    </Link>
                                                ) : (
                                                    <span
                                                        key={slot.time}
                                                        className="rounded-lg border bg-muted/50 py-4 text-center text-sm font-medium text-muted-foreground/50"
                                                    >
                                                        {slot.label}
                                                    </span>
                                                ),
                                            )}
                                        </div>
                                    )}
                                </section>
                            )}

                            {at === 2 && (
                                <section aria-label={t('Confirm')}>
                                    <div className="mb-4 flex items-center gap-3">
                                        <Link
                                            href={stepUrl({
                                                date: date ?? '',
                                            })}
                                            aria-label={t('Back to the times')}
                                            preserveScroll
                                            className="shrink-0 text-muted-foreground transition-colors hover:text-foreground"
                                        >
                                            <ChevronLeft className="size-5" />
                                        </Link>
                                        <h2 className="font-medium">
                                            {t('Confirm Appointment')}
                                        </h2>
                                    </div>

                                    <div className="space-y-4 rounded-xl bg-muted/60 p-4">
                                        {service && (
                                            <Detail
                                                icon={Sparkles}
                                                label={t('Service')}
                                                value={service.name}
                                            />
                                        )}
                                        <Detail
                                            icon={CalendarDays}
                                            label={t('Date')}
                                            value={dateLabel ?? ''}
                                        />
                                        <Detail
                                            icon={Clock}
                                            label={t('Time')}
                                            value={timeLabel ?? ''}
                                        />
                                    </div>

                                    <div className="mt-4 flex items-center gap-3 rounded-xl bg-muted/60 p-4">
                                        <span
                                            className="size-12 shrink-0 overflow-hidden rounded-full bg-muted"
                                            style={{
                                                backgroundColor:
                                                    profile.avatarBackground ??
                                                    undefined,
                                            }}
                                        >
                                            <MediaFrame
                                                source={profile.avatarUrl}
                                                alt={profile.name}
                                                className="size-full"
                                            />
                                        </span>
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {profile.name}
                                            </p>
                                            {profile.title && (
                                                <p className="truncate text-sm text-muted-foreground">
                                                    {profile.title}
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    {visitor === null && (
                                        <>
                                            <SocialButtons
                                                providers={socialProviders}
                                                className="mt-6"
                                            />

                                            <div className="my-5 flex items-center gap-3">
                                                <span className="h-px flex-1 bg-border" />
                                                <span className="text-xs text-muted-foreground">
                                                    {t('or leave your details')}
                                                </span>
                                                <span className="h-px flex-1 bg-border" />
                                            </div>
                                        </>
                                    )}

                                    <Form
                                        {...routes.bookStore()}
                                        disableWhileProcessing
                                        className={cn(
                                            visitor === null
                                                ? 'grid gap-4'
                                                : 'mt-6',
                                        )}
                                    >
                                        {({ processing, errors }) => (
                                            <>
                                                <input
                                                    type="hidden"
                                                    name="date"
                                                    value={date ?? ''}
                                                />
                                                <input
                                                    type="hidden"
                                                    name="time"
                                                    value={time ?? ''}
                                                />
                                                {service && (
                                                    <input
                                                        type="hidden"
                                                        name="service_id"
                                                        value={service.id}
                                                    />
                                                )}
                                                <InputError
                                                    message={errors.service_id}
                                                />

                                                {visitor === null && (
                                                    <>
                                                        <div className="grid gap-2">
                                                            <Label htmlFor="guest_name">
                                                                {t('Full name')}
                                                            </Label>
                                                            <Input
                                                                id="guest_name"
                                                                name="guest_name"
                                                                required
                                                                autoComplete="name"
                                                                placeholder={t(
                                                                    'Your name',
                                                                )}
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.guest_name
                                                                }
                                                            />
                                                        </div>

                                                        <div className="grid gap-2">
                                                            <Label htmlFor="guest_email">
                                                                {t('Email')}
                                                            </Label>
                                                            <Input
                                                                id="guest_email"
                                                                name="guest_email"
                                                                type="email"
                                                                required
                                                                autoComplete="email"
                                                                placeholder="you@example.com"
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.guest_email
                                                                }
                                                            />
                                                        </div>

                                                        <div className="grid gap-2">
                                                            <Label htmlFor="guest_phone">
                                                                {t(
                                                                    'Phone number',
                                                                )}
                                                            </Label>
                                                            <div className="flex gap-2">
                                                                <select
                                                                    name="guest_phone_country"
                                                                    aria-label={t(
                                                                        'Country dialling code',
                                                                    )}
                                                                    defaultValue="AE"
                                                                    className="h-9 w-28 shrink-0 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                                                >
                                                                    {countries.map(
                                                                        (
                                                                            country,
                                                                        ) => (
                                                                            <option
                                                                                key={
                                                                                    country.iso
                                                                                }
                                                                                value={
                                                                                    country.iso
                                                                                }
                                                                            >
                                                                                {
                                                                                    country.label
                                                                                }
                                                                            </option>
                                                                        ),
                                                                    )}
                                                                </select>
                                                                <Input
                                                                    id="guest_phone"
                                                                    name="guest_phone"
                                                                    type="tel"
                                                                    required
                                                                    autoComplete="tel"
                                                                    placeholder="50 123 4567"
                                                                />
                                                            </div>
                                                            <InputError
                                                                message={
                                                                    errors.guest_phone ??
                                                                    errors.guest_phone_country
                                                                }
                                                            />
                                                        </div>
                                                    </>
                                                )}

                                                <button
                                                    type="submit"
                                                    className="flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-3 font-medium text-primary-foreground transition-opacity hover:opacity-90"
                                                >
                                                    {processing && (
                                                        <Spinner className="size-4" />
                                                    )}
                                                    {t('Confirm Booking')}
                                                </button>

                                                {errors.time && (
                                                    <p className="text-center text-sm text-destructive">
                                                        {errors.time}
                                                    </p>
                                                )}
                                            </>
                                        )}
                                    </Form>

                                    {visitor === null && (
                                        <p className="mt-4 text-center text-xs text-muted-foreground">
                                            {t(
                                                'Your details go to :name so they can reach you about the appointment.',
                                                {
                                                    name: profile.name.split(
                                                        ' ',
                                                    )[0],
                                                },
                                            )}
                                        </p>
                                    )}
                                </section>
                            )}
                        </>
                    )}
                </main>
            </PublicShell>
        </>
    );
}
