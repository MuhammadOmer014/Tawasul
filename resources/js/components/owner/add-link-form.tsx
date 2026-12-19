import { Form } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { store as storeLink } from '@/routes/owner/profiles/links';
import type { PhoneCountry } from '@/types';

export type Platform = {
    value: string;
    label: string;
    /** What the owner types for it; the server builds the link. */
    kind: 'username' | 'phone' | 'url';
    /** The start of the address, shown before the username. */
    prefix: string | null;
};

const selectClass =
    'h-10 rounded-lg border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

/**
 * Adds a social link, asking for what people know by heart: a username for
 * Instagram, a phone number for WhatsApp, an address for a website.
 */
export default function AddLinkForm({
    profileId,
    platforms,
    countries,
    defaultCountry,
}: {
    profileId: number;
    platforms: Platform[];
    countries: PhoneCountry[];
    defaultCountry: string | null;
}) {
    const [selected, setSelected] = useState('website');
    const platform =
        platforms.find((option) => option.value === selected) ?? platforms[0];

    const fieldLabel = {
        username: t('Username'),
        phone: t('Phone number'),
        url: t('URL'),
    }[platform.kind];

    const hint = {
        username: t('Or paste the full link to your profile.'),
        phone: t('Visitors who tap it start a WhatsApp chat with you.'),
        url: null,
    }[platform.kind];

    return (
        <Form
            {...storeLink.form(profileId)}
            options={{ preserveScroll: true }}
            resetOnSuccess={['url', 'label']}
            disableWhileProcessing
            className="flex flex-wrap items-end gap-3"
        >
            {({ processing, errors, clearErrors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="platform">{t('Platform')}</Label>
                        <select
                            id="platform"
                            name="platform"
                            value={selected}
                            onChange={(event) => {
                                setSelected(event.target.value);
                                clearErrors();
                            }}
                            className={cn(selectClass, 'w-44')}
                        >
                            {platforms.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                        <InputError message={errors.platform} />
                    </div>

                    {/* A named platform already has a name; only a custom
                        link needs one typed. */}
                    {selected === 'custom' && (
                        <div className="grid gap-2">
                            <Label htmlFor="link-label">{t('Label')}</Label>
                            <Input
                                id="link-label"
                                name="label"
                                required
                                placeholder={t('Book a table')}
                                className="w-44"
                            />
                            <InputError message={errors.label} />
                        </div>
                    )}

                    {/* Keyed, so a username never carries over to the next
                        platform as a phone number. */}
                    <div key={selected} className="grid min-w-64 flex-1 gap-2">
                        <Label htmlFor="url">{fieldLabel}</Label>

                        {/* Addresses and numbers read left to right in
                            Arabic too. */}
                        <div dir="ltr" className="flex min-w-0 gap-2">
                            {platform.kind === 'phone' && (
                                <select
                                    name="country"
                                    aria-label={t('Country code')}
                                    defaultValue={defaultCountry ?? 'AE'}
                                    className={cn(selectClass, 'w-28 shrink-0')}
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
                            )}

                            <div className="flex min-w-0 flex-1">
                                {platform.prefix && (
                                    <span
                                        id="url-prefix"
                                        className="flex h-10 shrink-0 items-center rounded-s-lg border border-e-0 border-input bg-muted px-3 text-sm text-muted-foreground"
                                    >
                                        {platform.prefix}
                                    </span>
                                )}
                                <Input
                                    id="url"
                                    name="url"
                                    type={
                                        platform.kind === 'phone'
                                            ? 'tel'
                                            : 'text'
                                    }
                                    inputMode={
                                        platform.kind === 'url'
                                            ? 'url'
                                            : undefined
                                    }
                                    autoCapitalize="none"
                                    autoCorrect="off"
                                    spellCheck={false}
                                    autoComplete="off"
                                    required
                                    placeholder={
                                        {
                                            username: 'yourname',
                                            phone: '50 123 4567',
                                            url: 'https://',
                                        }[platform.kind]
                                    }
                                    aria-invalid={Boolean(errors.url)}
                                    aria-describedby={cn(
                                        platform.prefix && 'url-prefix',
                                        'url-help',
                                    )}
                                    className={cn(
                                        platform.prefix && 'rounded-s-none!',
                                    )}
                                />
                            </div>
                        </div>
                    </div>

                    <Button type="submit" variant="outline">
                        {processing ? (
                            <Spinner className="size-4" />
                        ) : (
                            <Plus className="size-4" />
                        )}
                        {t('Add link')}
                    </Button>

                    {/* On its own line, so it never pushes the fields out of
                        step with the button. */}
                    <div id="url-help" className="basis-full empty:hidden">
                        {errors.url ? (
                            <InputError message={errors.url} />
                        ) : (
                            hint && (
                                <p className="text-sm text-muted-foreground">
                                    {hint}
                                </p>
                            )
                        )}
                    </div>
                </>
            )}
        </Form>
    );
}
