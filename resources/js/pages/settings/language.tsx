import { Head, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import { chooseLocale, LanguageOptions } from '@/components/language-switcher';
import { t } from '@/lib/i18n';
import { edit as editLanguage } from '@/routes/language';

export default function Language() {
    const { i18n } = usePage().props;
    const siteDefault = i18n.available.find(
        (item) => item.code === i18n.siteDefault,
    );

    return (
        <>
            <Head title={t('Language settings')} />

            <h1 className="sr-only">{t('Language settings')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('Language settings')}
                    description={t(
                        'Choose the language you see the app and receive emails in',
                    )}
                />

                <LanguageOptions
                    value={i18n.preference}
                    onChange={(code) => chooseLocale(code)}
                    options={[
                        {
                            code: null,
                            label: t('Site default'),
                            hint: t('Currently :language', {
                                language:
                                    siteDefault?.label ?? i18n.siteDefault,
                            }),
                        },
                        ...i18n.available,
                    ]}
                />
            </div>
        </>
    );
}

Language.layout = {
    breadcrumbs: [
        {
            title: 'Language settings',
            href: editLanguage(),
        },
    ],
};
