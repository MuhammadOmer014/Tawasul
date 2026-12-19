import { router } from '@inertiajs/react';
import { Settings } from 'lucide-react';
import { useState } from 'react';
import { AdminPage, PageHeader, Panel } from '@/components/admin/admin-ui';
import { LanguageOptions } from '@/components/language-switcher';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { dashboard } from '@/routes/admin';
import { edit, update } from '@/routes/admin/settings';

export default function AdminSettings({
    defaultLocale,
    locales,
}: {
    defaultLocale: string;
    locales: { code: string; label: string }[];
}) {
    const [locale, setLocale] = useState(defaultLocale);
    const [saving, setSaving] = useState(false);

    return (
        <AdminPage title={t('Site settings')}>
            <PageHeader
                icon={Settings}
                title={t('Site settings')}
                description={t('Settings that apply to everyone on Tawasul.')}
            />

            <Panel
                title={t('Default language')}
                description={t(
                    'Everyone sees the app in this language until they choose their own in Settings.',
                )}
            >
                <form
                    className="grid gap-5"
                    onSubmit={(event) => {
                        event.preventDefault();
                        router.put(
                            update().url,
                            { default_locale: locale },
                            {
                                preserveScroll: true,
                                onStart: () => setSaving(true),
                                onFinish: () => setSaving(false),
                            },
                        );
                    }}
                >
                    <LanguageOptions
                        name="default_locale"
                        value={locale}
                        onChange={(code) => code && setLocale(code)}
                        options={locales}
                    />

                    <div>
                        <Button
                            type="submit"
                            disabled={saving || locale === defaultLocale}
                        >
                            {saving && <Spinner />}
                            {t('Save')}
                        </Button>
                    </div>
                </form>
            </Panel>
        </AdminPage>
    );
}

AdminSettings.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Site settings', href: edit() },
    ],
};
