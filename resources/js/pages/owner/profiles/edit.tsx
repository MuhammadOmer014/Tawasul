import { Form, Head, usePage } from '@inertiajs/react';
import { MapPin, Plus, Trash2, Upload } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import AddLinkForm from '@/components/owner/add-link-form';
import type { Platform } from '@/components/owner/add-link-form';
import { CoverImageEditor } from '@/components/owner/cover-image-editor';
import type { CoverDesign } from '@/components/owner/cover-image-editor';
import LocationPinField from '@/components/owner/location-pin-field';
import { ProfilePictureEditor } from '@/components/owner/profile-picture-editor';
import type {
    AvatarGallery,
    CurrentAvatar,
} from '@/components/owner/profile-picture-editor';
import { mapHref } from '@/components/public/map-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index, update } from '@/routes/owner/profiles';
import { store as storeContact } from '@/routes/owner/profiles/contacts';
import { destroy as destroyContact } from '@/routes/owner/profiles/contacts';
import { update as updateHours } from '@/routes/owner/profiles/hours';
import { destroy as destroyLink } from '@/routes/owner/profiles/links';
import { store as storeMedium } from '@/routes/owner/profiles/media';
import { destroy as destroyMedium } from '@/routes/owner/profiles/media';
import type { MapUrls, PhoneCountry } from '@/types';

type EditableProfile = {
    id: number;
    name: string;
    title: string | null;
    companyName: string | null;
    category: string | null;
    about: string | null;
    email: string | null;
    phoneCountry: string | null;
    phoneNumber: string | null;
    location: string | null;
    latitude: number | null;
    longitude: number | null;
    locale: string | null;
    isAvailable: boolean;
    isActive: boolean;
    avatarUrl: string | null;
    avatar: CurrentAvatar;
    coverUrl: string | null;
    coverPreset: string | null;
};

type Link = { id: number; platform: string; label: string; url: string };
type Contact = {
    id: number;
    type: string;
    label: string | null;
    value: string;
    maps: MapUrls | null;
};
type Medium = {
    id: number;
    type: string;
    title: string;
    category: string | null;
    source: string | null;
};

type Hour = {
    day: number;
    name: string;
    isClosed: boolean;
    opensAt: string | null;
    closesAt: string | null;
};

type Props = {
    profile: EditableProfile;
    links: Link[];
    contacts: Contact[];
    media: Medium[];
    categories: string[];
    hours: Hour[];
    timezone: {
        /** The owner's own choice; null follows the country. */
        value: string | null;
        automatic: string;
        options: string[];
    };
    platforms: Platform[];
    countries: PhoneCountry[];
    avatarGallery: AvatarGallery;
    avatarBackgrounds: string[];
    coverDesigns: CoverDesign[];
};

// Each in its own language, so it can be found whatever the page is in.
const cardLanguages = [
    { code: 'en', label: 'English' },
    { code: 'de', label: 'Deutsch' },
    { code: 'ar', label: 'العربية' },
];

const tabs = [
    { key: 'details', label: 'Details' },
    { key: 'images', label: 'Picture & cover' },
    { key: 'links', label: 'Links' },
    { key: 'contacts', label: 'Contacts' },
    { key: 'hours', label: 'Hours' },
    { key: 'gallery', label: 'Gallery' },
    { key: 'videos', label: 'Videos' },
    { key: 'files', label: 'Files' },
] as const;

type TabKey = (typeof tabs)[number]['key'];

/** Contact types from the server, in words. */
const CONTACT_TYPES: Record<string, string> = {
    email: 'Email',
    phone: 'Phone',
    address: 'Address',
    website: 'Website',
};

/** A titled block inside a tab. */
function Panel({
    title,
    description,
    children,
    className,
}: {
    title: string;
    description?: string;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <section
            className={cn(
                'rounded-2xl border bg-card p-5 shadow-xs',
                className,
            )}
        >
            <h2 className="font-medium">{title}</h2>
            {description && (
                <p className="mt-0.5 mb-4 text-sm text-muted-foreground">
                    {description}
                </p>
            )}
            <div className={description ? '' : 'mt-4'}>{children}</div>
        </section>
    );
}

/**
 * One kind of media: the items already uploaded, and the form to add another.
 *
 * Images here are the gallery a visitor browses. The profile picture and the
 * cover live on their own tab, since they are the card's identity rather than
 * content on it.
 */
function MediaSection({
    profileId,
    kind,
    title,
    description,
    accept,
    items,
    categories,
}: {
    profileId: number;
    kind: 'image' | 'video' | 'file';
    title: string;
    description: string;
    accept?: string;
    items: Medium[];
    categories: string[];
}) {
    const listId = `categories-${kind}`;

    return (
        <Panel title={title} description={description}>
            <div className="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {items.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        {t('Nothing here yet.')}
                    </p>
                )}

                {items.map((item) => (
                    <div key={item.id} className="rounded-lg border p-3">
                        {kind === 'image' && item.source && (
                            <img
                                src={item.source}
                                alt=""
                                className="mb-2 aspect-square w-full rounded-md bg-muted object-cover"
                            />
                        )}

                        <p className="truncate text-sm font-medium">
                            {item.title}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {item.category ?? t('Uncategorised')}
                        </p>

                        <Form
                            {...destroyMedium.form([profileId, item.id])}
                            options={{ preserveScroll: true }}
                            className="mt-2"
                        >
                            <Button type="submit" size="sm" variant="ghost">
                                <Trash2 className="size-4" />
                                {t('Remove')}
                            </Button>
                        </Form>
                    </div>
                ))}
            </div>

            <Form
                {...storeMedium.form(profileId)}
                options={{ preserveScroll: true }}
                resetOnSuccess
                disableWhileProcessing
                className="flex flex-wrap items-end gap-3 border-t pt-4"
            >
                {({ processing, errors }) => (
                    <>
                        <input type="hidden" name="type" value={kind} />

                        <div className="grid min-w-48 flex-1 gap-2">
                            <Label htmlFor={`title-${kind}`}>
                                {t('Title')}
                            </Label>
                            <Input id={`title-${kind}`} name="title" required />
                            <InputError message={errors.title} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor={`category-${kind}`}>
                                {t('Category')}
                            </Label>
                            <Input
                                id={`category-${kind}`}
                                name="category"
                                list={listId}
                                placeholder={t('Optional')}
                                className="w-40"
                            />
                            <datalist id={listId}>
                                {categories.map((name) => (
                                    <option key={name} value={name} />
                                ))}
                            </datalist>
                            <InputError message={errors.category} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor={`upload-${kind}`}>
                                {t('File')}
                            </Label>
                            <Input
                                id={`upload-${kind}`}
                                type="file"
                                name="upload"
                                accept={accept}
                                required
                            />
                            <InputError message={errors.upload} />
                        </div>

                        <Button type="submit" variant="outline">
                            {processing ? (
                                <Spinner className="size-4" />
                            ) : (
                                <Upload className="size-4" />
                            )}
                            {t('Upload')}
                        </Button>
                    </>
                )}
            </Form>
        </Panel>
    );
}

export default function ProfileEdit({
    profile,
    links,
    contacts,
    media,
    categories,
    hours,
    timezone,
    platforms,
    countries,
    avatarGallery,
    avatarBackgrounds,
    coverDesigns,
}: Props) {
    const [tab, setTab] = useState<TabKey>('details');

    const { props } = usePage();
    const flash = props.flash as {
        status?: string | null;
        error?: string | null;
    };

    return (
        <>
            <Head title={profile.name} />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {profile.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'Everything a visitor sees when they tap your card.',
                        )}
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

                {flash.error && (
                    <div
                        role="alert"
                        className="rounded-lg border-2 border-foreground bg-card p-3 text-sm font-semibold"
                    >
                        {flash.error}
                    </div>
                )}

                <div className="flex flex-wrap gap-2 border-b pb-2">
                    {tabs.map((item) => (
                        <button
                            key={item.key}
                            type="button"
                            onClick={() => setTab(item.key)}
                            className={cn(
                                'rounded-full px-3 py-1.5 text-sm font-medium transition-colors',
                                tab === item.key
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {t(item.label)}
                        </button>
                    ))}
                </div>

                {tab === 'details' && (
                    <Panel title={t('Details')}>
                        <Form
                            {...update.form(profile.id)}
                            options={{
                                preserveScroll: true,
                                preserveState: true,
                            }}
                            disableWhileProcessing
                            className="grid gap-4 md:grid-cols-2"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            {t('Name')}
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            required
                                            defaultValue={profile.name}
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="title">
                                            {t('Job title')}
                                        </Label>
                                        <Input
                                            id="title"
                                            name="title"
                                            defaultValue={profile.title ?? ''}
                                        />
                                        <InputError message={errors.title} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="company_name">
                                            {t('Company')}
                                        </Label>
                                        <Input
                                            id="company_name"
                                            name="company_name"
                                            defaultValue={
                                                profile.companyName ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.company_name}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="category">
                                            {t('Category')}
                                        </Label>
                                        <Input
                                            id="category"
                                            name="category"
                                            defaultValue={
                                                profile.category ?? ''
                                            }
                                        />
                                        <InputError message={errors.category} />
                                    </div>

                                    <div className="grid gap-2 md:col-span-2">
                                        <Label htmlFor="about">
                                            {t('Bio')}
                                        </Label>
                                        <textarea
                                            id="about"
                                            name="about"
                                            rows={4}
                                            defaultValue={profile.about ?? ''}
                                            className="rounded-md border border-input bg-transparent p-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        />
                                        <InputError message={errors.about} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="email">
                                            {t('Email')}
                                        </Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            defaultValue={profile.email ?? ''}
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="phone_number">
                                            {t('Phone')}
                                        </Label>
                                        <div className="flex gap-2">
                                            <select
                                                name="phone_country"
                                                aria-label={t('Dialling code')}
                                                defaultValue={
                                                    profile.phoneCountry ?? 'AE'
                                                }
                                                className="h-9 w-28 shrink-0 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            >
                                                {countries.map((country) => (
                                                    <option
                                                        key={country.iso}
                                                        value={country.iso}
                                                    >
                                                        {country.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <Input
                                                id="phone_number"
                                                name="phone_number"
                                                type="tel"
                                                defaultValue={
                                                    profile.phoneNumber ?? ''
                                                }
                                            />
                                        </div>
                                        <InputError
                                            message={errors.phone_number}
                                        />
                                    </div>

                                    <div className="grid gap-2 md:col-span-2">
                                        <Label htmlFor="location">
                                            {t('Location')}
                                        </Label>
                                        <Input
                                            id="location"
                                            name="location"
                                            defaultValue={
                                                profile.location ?? ''
                                            }
                                        />
                                        <InputError message={errors.location} />
                                    </div>

                                    <div className="md:col-span-2">
                                        <LocationPinField
                                            latitude={profile.latitude}
                                            longitude={profile.longitude}
                                            errors={errors}
                                        />
                                    </div>

                                    <div className="grid gap-2 md:col-span-2">
                                        <Label htmlFor="locale">
                                            {t('Card language')}
                                        </Label>
                                        <select
                                            id="locale"
                                            name="locale"
                                            defaultValue={profile.locale ?? ''}
                                            aria-describedby="locale-hint"
                                            className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:max-w-xs"
                                        >
                                            <option value="">
                                                {t('Site default')}
                                            </option>
                                            {cardLanguages.map((language) => (
                                                <option
                                                    key={language.code}
                                                    value={language.code}
                                                    lang={language.code}
                                                >
                                                    {language.label}
                                                </option>
                                            ))}
                                        </select>
                                        <p
                                            id="locale-hint"
                                            className="text-xs text-muted-foreground"
                                        >
                                            {t(
                                                'Visitors see your card in this language, unless they have chosen their own.',
                                            )}
                                        </p>
                                        <InputError message={errors.locale} />
                                    </div>

                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            name="is_available"
                                            value="1"
                                            defaultChecked={profile.isAvailable}
                                            className="size-4 rounded border-input"
                                        />
                                        {t('Available for work')}
                                    </label>

                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            name="is_active"
                                            value="1"
                                            defaultChecked={profile.isActive}
                                            className="size-4 rounded border-input"
                                        />
                                        {t('Live on the card')}
                                    </label>

                                    <div className="md:col-span-2">
                                        <Button type="submit">
                                            {processing && (
                                                <Spinner className="size-4" />
                                            )}
                                            {t('Save details')}
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </Panel>
                )}

                {tab === 'images' && (
                    <div className="grid gap-4 md:grid-cols-2">
                        <p className="text-sm text-muted-foreground md:col-span-2">
                            {t(
                                'Your card’s identity. Photos for people to browse go in the Gallery.',
                            )}
                        </p>
                        <Panel
                            title={t('Profile picture')}
                            className="md:col-span-2"
                        >
                            <ProfilePictureEditor
                                // Starts over from what is saved after each save.
                                key={JSON.stringify(profile.avatar)}
                                profileId={profile.id}
                                name={profile.name}
                                current={profile.avatar}
                                gallery={avatarGallery}
                                backgrounds={avatarBackgrounds}
                            />
                        </Panel>

                        <Panel
                            title={t('Cover image')}
                            className="md:col-span-2"
                        >
                            <CoverImageEditor
                                // Starts over from what is saved after each save.
                                key={`${profile.coverUrl}|${profile.coverPreset}`}
                                profileId={profile.id}
                                currentUrl={profile.coverUrl}
                                currentPreset={profile.coverPreset}
                                designs={coverDesigns}
                            />
                        </Panel>
                    </div>
                )}

                {tab === 'links' && (
                    <Panel
                        title={t('Social links')}
                        description={t('Shown as icons under your name.')}
                    >
                        <ul className="mb-4 divide-y">
                            {links.length === 0 && (
                                <li className="py-3 text-sm text-muted-foreground">
                                    {t('No links yet.')}
                                </li>
                            )}
                            {links.map((link) => (
                                <li
                                    key={link.id}
                                    className="flex items-center gap-3 py-3"
                                >
                                    <span className="w-32 shrink-0 truncate text-sm font-medium">
                                        {link.label}
                                    </span>
                                    <span
                                        dir="ltr"
                                        className="min-w-0 flex-1 truncate text-sm text-muted-foreground rtl:text-right"
                                    >
                                        {link.url}
                                    </span>
                                    <Form
                                        {...destroyLink.form([
                                            profile.id,
                                            link.id,
                                        ])}
                                        options={{ preserveScroll: true }}
                                    >
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="ghost"
                                            aria-label={t('Remove link')}
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    </Form>
                                </li>
                            ))}
                        </ul>

                        <AddLinkForm
                            profileId={profile.id}
                            platforms={platforms}
                            countries={countries}
                            defaultCountry={profile.phoneCountry}
                        />
                    </Panel>
                )}

                {tab === 'contacts' && (
                    <Panel
                        title={t('Contact details')}
                        description={t(
                            'Extras beyond the email and phone on the Details tab.',
                        )}
                    >
                        <ul className="mb-4 divide-y">
                            {contacts.length === 0 && (
                                <li className="py-3 text-sm text-muted-foreground">
                                    {t('No extra contact details yet.')}
                                </li>
                            )}
                            {contacts.map((contact) => (
                                <li
                                    key={contact.id}
                                    className="flex items-center gap-3 py-3"
                                >
                                    <span className="w-24 shrink-0 text-sm font-medium capitalize">
                                        {t(
                                            CONTACT_TYPES[contact.type] ??
                                                contact.type,
                                        )}
                                    </span>
                                    <span className="w-32 shrink-0 truncate text-sm text-muted-foreground">
                                        {contact.label ?? '—'}
                                    </span>
                                    {contact.maps ? (
                                        <a
                                            href={mapHref(contact.maps)}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="flex min-w-0 flex-1 items-center gap-1.5 truncate text-sm underline-offset-4 hover:underline"
                                        >
                                            <MapPin
                                                className="size-3.5 shrink-0 text-muted-foreground"
                                                aria-hidden
                                            />
                                            {contact.value}
                                            <span className="text-xs text-muted-foreground">
                                                {t('Opens in maps')}
                                            </span>
                                        </a>
                                    ) : (
                                        <span className="min-w-0 flex-1 truncate text-sm">
                                            {contact.value}
                                        </span>
                                    )}
                                    <Form
                                        {...destroyContact.form([
                                            profile.id,
                                            contact.id,
                                        ])}
                                        options={{ preserveScroll: true }}
                                    >
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="ghost"
                                            aria-label={t(
                                                'Remove contact detail',
                                            )}
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    </Form>
                                </li>
                            ))}
                        </ul>

                        <Form
                            {...storeContact.form(profile.id)}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            disableWhileProcessing
                            className="flex flex-wrap items-end gap-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="contact-type">
                                            {t('Type')}
                                        </Label>
                                        <select
                                            id="contact-type"
                                            name="type"
                                            defaultValue="email"
                                            className="h-9 w-32 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        >
                                            <option value="email">
                                                {t('Email')}
                                            </option>
                                            <option value="phone">
                                                {t('Phone')}
                                            </option>
                                            <option value="address">
                                                {t('Address')}
                                            </option>
                                            <option value="website">
                                                {t('Website')}
                                            </option>
                                        </select>
                                        <InputError message={errors.type} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="label">
                                            {t('Label')}
                                        </Label>
                                        <Input
                                            id="label"
                                            name="label"
                                            placeholder={t('Work')}
                                            className="w-36"
                                        />
                                        <InputError message={errors.label} />
                                    </div>

                                    <div className="grid min-w-64 flex-1 gap-2">
                                        <Label htmlFor="value">
                                            {t('Value')}
                                        </Label>
                                        <Input
                                            id="value"
                                            name="value"
                                            required
                                        />
                                        <InputError message={errors.value} />
                                    </div>

                                    <Button type="submit" variant="outline">
                                        {processing ? (
                                            <Spinner className="size-4" />
                                        ) : (
                                            <Plus className="size-4" />
                                        )}
                                        {t('Add')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    </Panel>
                )}

                {tab === 'hours' && (
                    <Panel
                        title={t('Business hours')}
                        description={t(
                            'Shown on your card, and used to work out which appointment slots people can book.',
                        )}
                    >
                        <Form
                            {...updateHours.form(profile.id)}
                            options={{
                                preserveScroll: true,
                                preserveState: true,
                            }}
                            disableWhileProcessing
                            className="grid gap-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    {hours.map((hour, index) => (
                                        <div
                                            key={hour.day}
                                            className="flex flex-wrap items-center gap-3 border-b pb-3 last:border-b-0"
                                        >
                                            <input
                                                type="hidden"
                                                name={`days[${index}][day]`}
                                                value={hour.day}
                                            />

                                            <span className="w-28 shrink-0 text-sm font-medium">
                                                {hour.name}
                                            </span>

                                            <label className="flex w-28 shrink-0 items-center gap-2 text-sm">
                                                <input
                                                    type="checkbox"
                                                    name={`days[${index}][is_closed]`}
                                                    value="1"
                                                    defaultChecked={
                                                        hour.isClosed
                                                    }
                                                    className="size-4 rounded border-input"
                                                />
                                                {t('Closed')}
                                            </label>

                                            <Input
                                                type="time"
                                                name={`days[${index}][opens_at]`}
                                                defaultValue={
                                                    hour.opensAt ?? '09:00'
                                                }
                                                aria-label={t(':day opens at', {
                                                    day: hour.name,
                                                })}
                                                className="w-32"
                                            />

                                            <span className="text-sm text-muted-foreground">
                                                {t('to')}
                                            </span>

                                            <Input
                                                type="time"
                                                name={`days[${index}][closes_at]`}
                                                defaultValue={
                                                    hour.closesAt ?? '17:00'
                                                }
                                                aria-label={t(
                                                    ':day closes at',
                                                    {
                                                        day: hour.name,
                                                    },
                                                )}
                                                className="w-32"
                                            />
                                        </div>
                                    ))}

                                    <InputError message={errors.days} />

                                    <div className="mt-2 grid gap-2">
                                        <Label htmlFor="timezone">
                                            {t('Time zone')}
                                        </Label>
                                        <select
                                            id="timezone"
                                            name="timezone"
                                            defaultValue={timezone.value ?? ''}
                                            className="h-9 w-full max-w-sm rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                                        >
                                            <option value="">
                                                {t(
                                                    'Automatic, from your country (:zone)',
                                                    {
                                                        zone: timezone.automatic,
                                                    },
                                                )}
                                            </option>
                                            {timezone.options.map((zone) => (
                                                <option key={zone} value={zone}>
                                                    {zone.replaceAll('_', ' ')}
                                                </option>
                                            ))}
                                        </select>
                                        <p className="text-sm text-muted-foreground">
                                            {t(
                                                'Your hours, booking slots and appointment reminders follow this clock.',
                                            )}
                                        </p>
                                        <InputError message={errors.timezone} />
                                    </div>

                                    <Button
                                        type="submit"
                                        className="mt-2 justify-self-start"
                                    >
                                        {processing && (
                                            <Spinner className="size-4" />
                                        )}
                                        {t('Save hours')}
                                    </Button>
                                </>
                            )}
                        </Form>
                    </Panel>
                )}

                {tab === 'gallery' && (
                    <MediaSection
                        profileId={profile.id}
                        kind="image"
                        title={t('Image gallery')}
                        description={t(
                            'Photos shown in the media tab of your card. Separate from your profile picture and cover.',
                        )}
                        accept="image/*"
                        items={media.filter((item) => item.type === 'image')}
                        categories={categories}
                    />
                )}

                {tab === 'videos' && (
                    <MediaSection
                        profileId={profile.id}
                        kind="video"
                        title={t('Videos')}
                        description={t(
                            'Clips shown in the media tab of your card.',
                        )}
                        accept="video/*"
                        items={media.filter((item) => item.type === 'video')}
                        categories={categories}
                    />
                )}

                {tab === 'files' && (
                    <MediaSection
                        profileId={profile.id}
                        kind="file"
                        title={t('Files')}
                        description={t('Documents a visitor can download.')}
                        items={media.filter((item) => item.type === 'file')}
                        categories={categories}
                    />
                )}
            </div>
        </>
    );
}

ProfileEdit.layout = {
    breadcrumbs: [{ title: 'Profiles', href: index() }],
};
