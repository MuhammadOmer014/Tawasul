import { Link } from '@inertiajs/react';
import { Mail, MapPin, Navigation, Save } from 'lucide-react';
import type { ReactNode } from 'react';
import CopyField from '@/components/public/copy-field';
import EmptyNote from '@/components/public/empty-note';
import FollowMe from '@/components/public/follow-me';
import MapLink, { mapHref } from '@/components/public/map-link';
import ProjectsCard from '@/components/public/projects-card';
import SectionCard from '@/components/public/section-card';
import { t } from '@/lib/i18n';
import { profileRoutes } from '@/lib/public-profile-routes';
import { cn } from '@/lib/utils';
import type {
    PublicProfile,
    PublicProfileContact,
    PublicProfileHour,
    PublicProfileLink,
    PublicProfileProject,
} from '@/types/public-profile';

type Props = {
    profile: PublicProfile;
    links: PublicProfileLink[];
    hours: PublicProfileHour[];
    projects: PublicProfileProject[];
    contacts: PublicProfileContact[];
    /**
     * Set while a story or post is waiting that this visitor has not seen:
     * the photo glows like a story, and tapping it opens what is new.
     */
    onOpenNew?: (() => void) | null;
    /** The shop's section, for profiles that have one. */
    shop?: ReactNode;
};

/**
 * The name of today, matching how the hours rows are labelled.
 */
function today(): string {
    return [
        'Sunday',
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
    ][new Date().getDay()];
}

export default function HomeTab({
    profile,
    links,
    hours,
    projects,
    contacts,
    onOpenNew = null,
    shop = null,
}: Props) {
    const initial = profile.name.trim().charAt(0).toUpperCase() || 'T';
    const currentDay = today();

    // A directions link rather than a search: with no starting point the
    // maps app routes from wherever the visitor is.
    const directionsUrl = profile.directions
        ? mapHref(profile.directions)
        : null;

    const photo = (size: string, framed: boolean) => (
        <div
            className={cn(
                'shrink-0 overflow-hidden rounded-full bg-muted',
                framed && 'border-4 border-card shadow-md',
                size,
            )}
            style={{
                backgroundColor: profile.avatarBackground ?? undefined,
            }}
        >
            {profile.avatarUrl ? (
                <img
                    src={profile.avatarUrl}
                    alt={profile.name}
                    className="size-full object-cover"
                />
            ) : (
                <span className="flex size-full items-center justify-center text-3xl font-semibold text-muted-foreground">
                    {initial}
                </span>
            )}
        </div>
    );

    // Something new waits: the photo wears a story ring, glowing softly,
    // and opens it. Once seen, the ring goes and the plain photo returns.
    const avatar = (size: string) =>
        onOpenNew ? (
            <button
                type="button"
                onClick={onOpenNew}
                aria-label={t('See what’s new from :name', {
                    name: profile.name,
                })}
                className="story-ring shrink-0 rounded-full bg-linear-to-tr from-amber-400 via-rose-500 to-fuchsia-600 p-[3px] transition-transform active:scale-95"
            >
                <span className="block rounded-full bg-card p-[3px]">
                    {photo(size, false)}
                </span>
            </button>
        ) : (
            photo(size, true)
        );

    const availability = profile.isAvailable && (
        <span className="ms-auto inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2 py-1 text-[11px] font-semibold tracking-wide text-emerald-700 uppercase dark:bg-emerald-950 dark:text-emerald-300">
            <span className="size-1.5 rounded-full bg-emerald-500" />
            {t('Available for work')}
        </span>
    );

    const hasContact = Boolean(
        profile.email || profile.phone || profile.location || contacts.length,
    );

    return (
        <div className="space-y-5">
            <SectionCard>
                <div className="mb-4 flex items-center gap-2">
                    <span
                        aria-hidden
                        className="size-2 rounded-full bg-muted-foreground/40"
                    />
                    <span className="font-medium">
                        {profile.title ?? profile.category ?? t('Profile')}
                    </span>

                    {availability}
                </div>

                <div className="flex items-start justify-between gap-4">
                    <div className="min-w-0 flex-1">
                        <h1 className="mb-1 text-2xl font-bold tracking-tight">
                            {t('I’m :name', { name: profile.name })}
                        </h1>

                        {profile.companyName && (
                            <p className="flex items-center gap-1.5 text-sm text-muted-foreground">
                                {profile.companyLogoUrl && (
                                    <img
                                        src={profile.companyLogoUrl}
                                        alt=""
                                        className="size-5 shrink-0 rounded object-cover"
                                    />
                                )}
                                {t('Currently at :company', {
                                    company: profile.companyName,
                                })}
                            </p>
                        )}
                        {profile.location && (
                            <p className="text-sm text-muted-foreground">
                                {profile.location}
                            </p>
                        )}
                        {profile.about && (
                            <p className="mt-2 text-sm text-pretty text-muted-foreground">
                                {profile.about}
                            </p>
                        )}

                        <div className="mt-4 flex flex-wrap items-center gap-2">
                            <a
                                href={profile.vcardUrl}
                                className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-2 text-xs font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                            >
                                <Save className="size-3.5" aria-hidden />
                                {t('Save contact')}
                            </a>

                            {profile.email && (
                                <a
                                    href={`mailto:${profile.email}`}
                                    aria-label={t('Email')}
                                    title={t('Email')}
                                    className="flex size-10 items-center justify-center rounded-lg border transition-colors hover:bg-accent"
                                >
                                    <Mail className="size-5" aria-hidden />
                                </a>
                            )}
                        </div>
                    </div>

                    {avatar('size-28')}
                </div>
            </SectionCard>

            {links.length > 0 && (
                <SectionCard className="p-4">
                    <FollowMe links={links} />
                </SectionCard>
            )}

            <SectionCard title={t('Working hours')}>
                {hours.length === 0 ? (
                    <EmptyNote>{t('No opening hours added yet.')}</EmptyNote>
                ) : (
                    <ul className="space-y-1">
                        {hours.map((hour) => {
                            const isToday = hour.day === currentDay;

                            return (
                                <li
                                    key={hour.day}
                                    className={cn(
                                        'flex justify-between rounded-lg p-3 text-sm',
                                        // Today gets a soft tint, not a filled
                                        // row: a solid dark band across the
                                        // card reads as a stray element.
                                        isToday
                                            ? 'bg-muted font-semibold'
                                            : 'hover:bg-accent/50',
                                    )}
                                >
                                    <span>
                                        {t(hour.day)}
                                        {isToday && (
                                            <span className="ms-2 text-xs font-normal text-muted-foreground">
                                                {t('Today')}
                                            </span>
                                        )}
                                    </span>
                                    <span
                                        className={cn(
                                            !isToday &&
                                                hour.isClosed &&
                                                'text-muted-foreground/70',
                                            !isToday &&
                                                !hour.isClosed &&
                                                'text-muted-foreground',
                                        )}
                                    >
                                        {hour.summary}
                                    </span>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </SectionCard>

            <ProjectsCard projects={projects} />

            {shop}

            <SectionCard title={t('Location & contact')}>
                {!hasContact ? (
                    <EmptyNote>{t('No contact details added yet.')}</EmptyNote>
                ) : (
                    <div className="space-y-3">
                        {profile.email && (
                            <CopyField
                                label={t('Email')}
                                value={profile.email}
                            />
                        )}
                        {profile.phone && (
                            <CopyField
                                label={t('Phone')}
                                value={profile.phone}
                            />
                        )}
                        {profile.location && (
                            <div className="rounded-lg bg-muted/60 p-3">
                                <p className="mb-1 text-xs text-muted-foreground">
                                    {t('Address')}
                                </p>
                                {profile.maps ? (
                                    <MapLink
                                        maps={profile.maps}
                                        address={profile.location}
                                        className="text-sm"
                                    />
                                ) : (
                                    <p className="text-sm">
                                        {profile.location}
                                    </p>
                                )}
                            </div>
                        )}

                        {contacts.map((contact) => (
                            <div
                                key={contact.id}
                                className="rounded-lg bg-muted/60 p-3"
                            >
                                <p className="mb-1 text-xs text-muted-foreground capitalize">
                                    {contact.label ?? contact.type}
                                </p>

                                {contact.maps ? (
                                    <MapLink
                                        maps={contact.maps}
                                        address={contact.value}
                                        className="text-sm"
                                    />
                                ) : (
                                    <CopyField
                                        label={contact.label ?? contact.type}
                                        value={contact.value}
                                    />
                                )}
                            </div>
                        ))}
                    </div>
                )}

                {profile.directions && directionsUrl && (
                    <>
                        <div className="relative mt-4 aspect-[4/3] overflow-hidden rounded-xl bg-muted">
                            <iframe
                                src={profile.directions.embed}
                                title={t('Map of :place', {
                                    place: profile.location ?? profile.name,
                                })}
                                loading="lazy"
                                referrerPolicy="no-referrer-when-downgrade"
                                className="absolute inset-0 size-full border-0"
                            />
                        </div>

                        {profile.location && (
                            <p className="mt-3 flex items-start gap-2 text-sm text-muted-foreground">
                                <MapPin
                                    className="mt-0.5 size-4 shrink-0"
                                    aria-hidden
                                />
                                {profile.location}
                            </p>
                        )}

                        <Link
                            href={profileRoutes(profile.key).directions()}
                            className="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-primary py-3 font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                        >
                            <Navigation className="size-5" aria-hidden />
                            {t('Get directions')}
                        </Link>
                        <p className="mt-2 text-center text-xs text-muted-foreground">
                            {t(
                                'See the route, distance and travel time from where you are.',
                            )}
                        </p>
                    </>
                )}
            </SectionCard>
        </div>
    );
}
