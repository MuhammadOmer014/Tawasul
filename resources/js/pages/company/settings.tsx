import { Form, Head, usePage } from '@inertiajs/react';
import { Building2, ImagePlus } from 'lucide-react';
import { useEffect, useState } from 'react';
import CompanyHeader from '@/components/company/company-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { edit, logo, update } from '@/routes/company/settings';

type Props = {
    company: {
        name: string;
        industry: string | null;
        website: string | null;
        logoUrl: string | null;
        cardCount: number;
    };
};

export default function CompanySettings({ company }: Props) {
    const { props } = usePage();
    const flash = props.flash as { status?: string | null };
    const [preview, setPreview] = useState<string | null>(null);
    const [remove, setRemove] = useState(false);

    useEffect(
        () => () => {
            if (preview) {
                URL.revokeObjectURL(preview);
            }
        },
        [preview],
    );

    const shown = preview ?? (remove ? null : company.logoUrl);

    return (
        <>
            <Head title={t('Company settings')} />

            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <CompanyHeader
                    name={company.name}
                    logoUrl={company.logoUrl}
                    subtitle={
                        company.cardCount === 1
                            ? t('Shown on 1 team card.')
                            : t('Shown on :count team cards.', {
                                  count: company.cardCount,
                              })
                    }
                    active="settings"
                />

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-lg border bg-card p-3 text-sm font-medium shadow-xs"
                    >
                        {flash.status}
                    </div>
                )}

                <section className="rounded-2xl border bg-card p-5 shadow-xs">
                    <h2 className="font-medium">{t('Logo')}</h2>
                    <p className="mt-0.5 text-sm text-muted-foreground">
                        {t(
                            'Shown next to the company name on every team member’s card.',
                        )}
                    </p>

                    <Form
                        {...logo.form()}
                        options={{ preserveScroll: true }}
                        disableWhileProcessing
                        resetOnSuccess
                        onSuccess={() => {
                            setPreview(null);
                            setRemove(false);
                        }}
                        className="mt-4 flex flex-wrap items-center gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <span className="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border bg-muted">
                                    {shown ? (
                                        <img
                                            src={shown}
                                            alt=""
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        <Building2
                                            className="size-6 text-muted-foreground"
                                            aria-hidden
                                        />
                                    )}
                                </span>
                                <div className="grid gap-2">
                                    <Input
                                        name="logo"
                                        type="file"
                                        accept="image/*"
                                        aria-label={t('Logo')}
                                        onChange={(event) => {
                                            const file =
                                                event.target.files?.[0];
                                            setPreview(
                                                file
                                                    ? URL.createObjectURL(file)
                                                    : null,
                                            );
                                            setRemove(false);
                                        }}
                                    />
                                    {company.logoUrl && !preview && (
                                        <label className="flex items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                name="remove_logo"
                                                value="1"
                                                checked={remove}
                                                onChange={(event) =>
                                                    setRemove(
                                                        event.target.checked,
                                                    )
                                                }
                                                className="size-4 rounded border-input"
                                            />
                                            {t('Remove logo')}
                                        </label>
                                    )}
                                    <InputError message={errors.logo} />
                                </div>
                                <Button type="submit" size="sm">
                                    {processing ? (
                                        <Spinner className="size-4" />
                                    ) : (
                                        <ImagePlus className="size-4" />
                                    )}
                                    {t('Save logo')}
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <section className="rounded-2xl border bg-card p-5 shadow-xs">
                    <h2 className="font-medium">{t('Company details')}</h2>
                    <p className="mt-0.5 text-sm text-muted-foreground">
                        {t(
                            'Renaming the company updates the name on every team card.',
                        )}
                    </p>

                    <Form
                        {...update.form()}
                        options={{ preserveScroll: true }}
                        disableWhileProcessing
                        className="mt-4 grid gap-4 sm:grid-cols-2"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="company-name">
                                        {t('Company name')}
                                    </Label>
                                    <Input
                                        id="company-name"
                                        name="name"
                                        required
                                        defaultValue={company.name}
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="company-industry">
                                        {t('Industry')}
                                    </Label>
                                    <Input
                                        id="company-industry"
                                        name="industry"
                                        defaultValue={company.industry ?? ''}
                                    />
                                    <InputError message={errors.industry} />
                                </div>
                                <div className="grid gap-2 sm:col-span-2">
                                    <Label htmlFor="company-website">
                                        {t('Website')}
                                    </Label>
                                    <Input
                                        id="company-website"
                                        name="website"
                                        placeholder="example.com"
                                        defaultValue={company.website ?? ''}
                                    />
                                    <InputError message={errors.website} />
                                </div>
                                <div className="sm:col-span-2">
                                    <Button type="submit">
                                        {processing && (
                                            <Spinner className="size-4" />
                                        )}
                                        {t('Save')}
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </section>
            </div>
        </>
    );
}

CompanySettings.layout = {
    breadcrumbs: [{ title: 'Company settings', href: edit() }],
};
