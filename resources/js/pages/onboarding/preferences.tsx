import { Form, Head } from '@inertiajs/react';
import { Bell, Mail, Moon } from 'lucide-react';
import PreferenceSwitch from '@/components/onboarding/preference-switch';
import StepFooter from '@/components/onboarding/step-footer';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useAppearance } from '@/hooks/use-appearance';
import { t } from '@/lib/i18n';
import { store } from '@/routes/onboarding/preferences';

type Props = {
    preferences: {
        notifications: boolean;
        newsletter: boolean;
    };
};

export default function Preferences({ preferences }: Props) {
    const { resolvedAppearance, updateAppearance } = useAppearance();

    return (
        <>
            <Head title={t('Set your preferences')} />

            <Form {...store.form()} disableWhileProcessing>
                {({ processing }) => (
                    <>
                        <div className="grid gap-2.5">
                            <PreferenceSwitch
                                icon={Bell}
                                title="Notifications"
                                description="Get notified about taps, contacts and bookings."
                                name="notifications"
                                defaultChecked={preferences.notifications}
                            />

                            <PreferenceSwitch
                                icon={Mail}
                                title="Newsletter"
                                description="Occasional product news. No more than once a month."
                                name="newsletter"
                                defaultChecked={preferences.newsletter}
                            />

                            <PreferenceSwitch
                                icon={Moon}
                                title="Dark mode"
                                description="Saved on this device, changeable any time."
                                checked={resolvedAppearance === 'dark'}
                                onCheckedChange={(checked) =>
                                    updateAppearance(checked ? 'dark' : 'light')
                                }
                            />
                        </div>

                        <StepFooter>
                            <Button
                                type="submit"
                                className="rounded-lg px-6"
                                data-test="preferences-finish"
                            >
                                {processing && <Spinner />}
                                {t('Finish')}
                            </Button>
                        </StepFooter>
                    </>
                )}
            </Form>
        </>
    );
}

Preferences.layout = {
    title: 'Set your preferences',
    description: 'Customise your experience. You can change all of this later.',
};
