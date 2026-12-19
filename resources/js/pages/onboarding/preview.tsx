import { Form, Head, Link } from '@inertiajs/react';
import {
    Briefcase,
    Lightbulb,
    Link2,
    Mail,
    Phone,
    UserRound,
} from 'lucide-react';
import StepFooter from '@/components/onboarding/step-footer';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { profile as profileRoute } from '@/routes/onboarding';
import { store } from '@/routes/onboarding/preview';

type Props = {
    profile: {
        name: string;
        username: string | null;
        title: string | null;
        designation: string | null;
        companyName: string | null;
        category: string | null;
        about: string | null;
        email: string | null;
        phone: string | null;
        url: string | null;
        avatarUrl: string | null;
        avatarBackground: string | null;
    } | null;
};

export default function Preview({ profile }: Props) {
    if (profile === null) {
        return (
            <>
                <Head title={t('Preview your profile')} />
                <p className="text-center text-sm text-muted-foreground">
                    {t('There is nothing to preview yet. :link', {
                        link: (
                            <Link
                                href={profileRoute()}
                                className="underline underline-offset-4"
                            >
                                {t('Set up your profile first.')}
                            </Link>
                        ),
                    })}
                </p>
            </>
        );
    }

    const initial = profile.name.trim().charAt(0).toUpperCase() || 'T';

    return (
        <>
            <Head title={t('Preview your profile')} />

            <div className="mb-6 text-center">
                <h2 className="text-lg font-semibold">
                    {t('Preview your profile')}
                </h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    {t('This is how others will see you')}
                </p>
            </div>

            <div className="overflow-hidden rounded-2xl border p-6 shadow-lg">
                <div className="flex flex-col items-center">
                    <div
                        className="size-24 overflow-hidden rounded-full bg-muted ring-4 ring-card"
                        style={{
                            backgroundColor:
                                profile.avatarBackground ?? undefined,
                        }}
                    >
                        {profile.avatarUrl ? (
                            <img
                                src={profile.avatarUrl}
                                alt=""
                                className="size-full object-cover"
                            />
                        ) : (
                            <span className="flex size-full items-center justify-center text-2xl font-semibold text-muted-foreground">
                                {initial}
                            </span>
                        )}
                    </div>

                    <h2 className="mt-3 text-xl font-bold tracking-tight">
                        {profile.name}
                    </h2>

                    {profile.username && (
                        <p className="mt-1 text-sm text-muted-foreground">
                            @{profile.username}
                        </p>
                    )}

                    {(profile.title || profile.designation) && (
                        <p className="mt-0.5 text-sm text-muted-foreground">
                            {[profile.title, profile.designation]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    )}

                    {(profile.companyName || profile.category) && (
                        <span className="mt-3 inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1 text-xs font-medium">
                            <Briefcase className="size-3" aria-hidden />
                            {[profile.companyName, profile.category]
                                .filter(Boolean)
                                .join(' · ')}
                        </span>
                    )}

                    {profile.about && (
                        <p className="mt-4 text-center text-sm text-pretty text-muted-foreground">
                            {profile.about}
                        </p>
                    )}

                    <div className="mt-5 grid w-full gap-2 border-t pt-4 text-sm text-muted-foreground">
                        {profile.url && (
                            <div className="flex items-center gap-2">
                                <Link2
                                    className="size-4 shrink-0"
                                    aria-hidden
                                />
                                <span className="truncate font-mono text-xs">
                                    {profile.url}
                                </span>
                            </div>
                        )}

                        {profile.email && (
                            <div className="flex items-center gap-2">
                                <Mail className="size-4 shrink-0" aria-hidden />
                                <span className="truncate text-xs">
                                    {profile.email}
                                </span>
                            </div>
                        )}

                        {profile.phone && (
                            <div className="flex items-center gap-2">
                                <Phone
                                    className="size-4 shrink-0"
                                    aria-hidden
                                />
                                <span className="text-xs">{profile.phone}</span>
                            </div>
                        )}
                    </div>
                </div>
            </div>

            <div className="mt-4 flex gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 dark:border-sky-900 dark:bg-sky-950/40">
                <Lightbulb
                    className="size-4 shrink-0 text-sky-600 dark:text-sky-400"
                    aria-hidden
                />
                <p className="text-sm leading-relaxed text-sky-900 dark:text-sky-100">
                    {t(
                        ':tip you can update your profile any time from your account settings.',
                        {
                            tip: (
                                <span className="font-semibold">
                                    {t('Tip:')}
                                </span>
                            ),
                        },
                    )}
                </p>
            </div>

            <Form {...store.form()} disableWhileProcessing>
                {({ processing }) => (
                    <StepFooter>
                        <div className="flex items-center gap-2">
                            <Button
                                asChild
                                type="button"
                                variant="outline"
                                className="rounded-lg"
                            >
                                <Link href={profileRoute()}>
                                    <UserRound className="size-4" />
                                    {t('Edit')}
                                </Link>
                            </Button>

                            <Button
                                type="submit"
                                className="rounded-lg px-6"
                                data-test="preview-continue"
                            >
                                {processing && <Spinner />}
                                {t('Looks good')}
                            </Button>
                        </div>
                    </StepFooter>
                )}
            </Form>
        </>
    );
}

Preview.layout = {
    title: 'Preview your profile',
    description:
        'Here is how your card will look to the people you share it with.',
};
