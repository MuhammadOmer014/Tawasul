import { Form, Head } from '@inertiajs/react';
import {
    ArrowRight,
    Check,
    Copy,
    CreditCard,
    ExternalLink,
    Link2,
    Users,
} from 'lucide-react';
import Confetti from '@/components/onboarding/confetti';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';
import { store } from '@/routes/onboarding/complete';

type Props = {
    accountType: string | null;
    userName: string;
    username: string | null;
    profile: {
        name: string;
        url: string;
        avatarUrl: string | null;
    } | null;
    departmentCount: number;
    teammateCount: number;
};

export default function Complete({
    accountType,
    userName,
    username,
    profile,
    departmentCount,
    teammateCount,
}: Props) {
    const [copiedText, copy] = useClipboard();
    const copied = profile !== null && copiedText === profile.url;
    const initial = userName.trim().charAt(0).toUpperCase() || 'T';

    return (
        <>
            <Head title={t("You're all set")} />
            <Confetti />

            <div className="relative text-center">
                <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                    {t('Congratulations! 🎉')}
                </h1>
                <p className="mt-3 text-sm text-muted-foreground">
                    {t('Your :type account has been set up.', {
                        type: accountType?.toLowerCase() ?? '',
                    })}
                </p>

                <div className="mx-auto mt-7 flex size-24 items-center justify-center rounded-full bg-linear-to-br from-emerald-50 to-emerald-100 shadow-lg dark:from-emerald-950 dark:to-emerald-900">
                    <span className="size-20 overflow-hidden rounded-full border-2 border-card bg-muted shadow-sm">
                        {profile?.avatarUrl ? (
                            <img
                                src={profile.avatarUrl}
                                alt=""
                                className="size-full object-cover"
                            />
                        ) : (
                            <span className="flex size-full items-center justify-center text-2xl font-bold text-muted-foreground">
                                {initial}
                            </span>
                        )}
                    </span>
                </div>

                <h2 className="mt-5 text-xl font-bold tracking-tight">
                    {t('Welcome, :name!', { name: userName })}
                </h2>
                {username && (
                    <p className="mt-1 text-sm text-muted-foreground">
                        @{username}
                    </p>
                )}
                <p className="mx-auto mt-2 max-w-sm text-sm text-pretty text-muted-foreground">
                    {t(
                        'Your journey begins now. Here is everything you set up.',
                    )}
                </p>

                <ul className="mt-7 grid gap-2.5 text-start">
                    {profile && (
                        <li className="flex items-center gap-3.5 rounded-xl border p-3.5">
                            <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Link2 className="size-4.5" aria-hidden />
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-semibold">
                                    {profile.name}
                                </p>
                                <p className="mt-0.5 truncate font-mono text-xs text-muted-foreground">
                                    {profile.url}
                                </p>
                            </div>
                            <div className="flex shrink-0 items-center gap-1">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => copy(profile.url)}
                                >
                                    {copied ? (
                                        <Check className="size-4" />
                                    ) : (
                                        <Copy className="size-4" />
                                    )}
                                    {copied ? t('Copied') : t('Copy')}
                                </Button>

                                <Button
                                    asChild
                                    variant="outline"
                                    size="sm"
                                    data-test="view-profile"
                                >
                                    <a
                                        href={profile.url}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <ExternalLink className="size-4" />
                                        {t('View')}
                                    </a>
                                </Button>
                            </div>
                        </li>
                    )}

                    <li className="flex items-center gap-3.5 rounded-xl border p-3.5">
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                            <CreditCard className="size-4.5" aria-hidden />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-sm font-semibold">
                                {t('Activate your card')}
                            </p>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {t(
                                    'Link a smart card to this profile from your dashboard whenever it arrives.',
                                )}
                            </p>
                        </div>
                    </li>

                    {(departmentCount > 0 || teammateCount > 0) && (
                        <li className="flex items-center gap-3.5 rounded-xl border p-3.5">
                            <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Users className="size-4.5" aria-hidden />
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-semibold">
                                    {t('Your team')}
                                </p>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    {t(':departments and :teammates invited.', {
                                        departments:
                                            departmentCount === 1
                                                ? t(':count department', {
                                                      count: departmentCount,
                                                  })
                                                : t(':count departments', {
                                                      count: departmentCount,
                                                  }),
                                        teammates:
                                            teammateCount === 1
                                                ? t(':count teammate', {
                                                      count: teammateCount,
                                                  })
                                                : t(':count teammates', {
                                                      count: teammateCount,
                                                  }),
                                    })}
                                </p>
                            </div>
                        </li>
                    )}
                </ul>

                <Form {...store.form()} disableWhileProcessing className="mt-7">
                    {({ processing }) => (
                        <Button
                            type="submit"
                            className="w-full rounded-lg"
                            data-test="onboarding-finish"
                        >
                            {processing && <Spinner />}
                            {t('Go to my dashboard')}
                            {!processing && <ArrowRight className="size-4" />}
                        </Button>
                    )}
                </Form>
            </div>
        </>
    );
}
