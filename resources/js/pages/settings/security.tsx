import { Form, Head } from '@inertiajs/react';
import { CheckCircle2, CircleAlert } from 'lucide-react';
import { useRef, useState } from 'react';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/input-error';
import type { Props as ManagePasskeysProps } from '@/components/manage-passkeys';
import ManagePasskeys from '@/components/manage-passkeys';
import PasswordInput from '@/components/password-input';
import type { DeviceSession } from '@/components/security/devices';
import Devices from '@/components/security/devices';
import { SecurityRow } from '@/components/security/security-row';
import type { TrustedDevice } from '@/components/security/trusted-devices';
import TwoStepRow from '@/components/security/two-step-row';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { locale, t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { edit } from '@/routes/security';

type Props = {
    passwordRules: string;
    passwordChangedAt: string | null;
    hasPassword: boolean;
    sessions: DeviceSession[];
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
    emailTwoFactorEnabled: boolean;
    trustedDevices: TrustedDevice[];
    email: string;
} & ManagePasskeysProps;

type Check = { key: string; label: string; done: boolean; weight: number };

const DISMISSED = 'tawasul.security-banner-dismissed';

/** A ring that fills with the score. */
function ScoreRing({ score }: { score: number }) {
    const r = 15;
    const length = 2 * Math.PI * r;

    return (
        <svg viewBox="0 0 36 36" className="size-11 shrink-0 -rotate-90">
            <circle
                cx="18"
                cy="18"
                r={r}
                fill="none"
                strokeWidth="4"
                className="stroke-muted"
            />
            <circle
                cx="18"
                cy="18"
                r={r}
                fill="none"
                strokeWidth="4"
                strokeLinecap="round"
                strokeDasharray={length}
                strokeDashoffset={length * (1 - score / 100)}
                className={cn(
                    'transition-[stroke-dashoffset] duration-700',
                    score === 100 ? 'stroke-emerald-500' : 'stroke-primary',
                )}
            />
        </svg>
    );
}

/** How safe the account is, and the first thing to do about it. */
function ScoreBanner({ checks }: { checks: Check[] }) {
    const score = checks
        .filter((check) => check.done)
        .reduce((sum, check) => sum + check.weight, 0);
    const next = checks.find((check) => !check.done);

    // Dismissing hides it until the score changes.
    const [dismissed, setDismissed] = useState(
        () =>
            typeof window !== 'undefined' &&
            window.localStorage.getItem(DISMISSED) === String(score),
    );

    if (dismissed || score === 100) {
        return null;
    }

    return (
        <div className="flex flex-col gap-4 rounded-xl border bg-card p-4 shadow-xs sm:flex-row sm:items-center">
            <div className="flex flex-1 items-center gap-4">
                <ScoreRing score={score} />
                <div className="min-w-0">
                    <p className="text-sm font-semibold">
                        {t('Your account security is :score%', { score })}
                    </p>
                    <p className="text-sm text-muted-foreground">
                        {next
                            ? t('Next step: :step.', { step: next.label })
                            : t(
                                  'Review your security settings regularly and update your password.',
                              )}
                    </p>
                </div>
            </div>
            <div className="flex gap-2">
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => {
                        window.localStorage.setItem(DISMISSED, String(score));
                        setDismissed(true);
                    }}
                >
                    {t('Dismiss')}
                </Button>
                {next && (
                    <Button
                        size="sm"
                        onClick={() =>
                            document
                                .getElementById(next.key)
                                ?.scrollIntoView({ behavior: 'smooth' })
                        }
                    >
                        {t('Review security')}
                    </Button>
                )}
            </div>
        </div>
    );
}

function PasswordRow({
    rules,
    changedAt,
}: {
    rules: string;
    changedAt: string | null;
}) {
    const [editing, setEditing] = useState(false);
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <SecurityRow
            id="password"
            title={t('Password')}
            description={
                changedAt
                    ? t('Last updated :date', {
                          date: new Date(changedAt).toLocaleDateString(
                              locale(),
                              {
                                  day: 'numeric',
                                  month: 'long',
                                  year: 'numeric',
                              },
                          ),
                      })
                    : undefined
            }
            action={
                !editing && (
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => setEditing(true)}
                    >
                        {t('Edit')}
                    </Button>
                )
            }
        >
            {!editing ? (
                <p className="flex items-center gap-3 text-sm">
                    <span className="tracking-widest">••••••••••••</span>
                </p>
            ) : (
                <Form
                    {...SecurityController.update.form()}
                    options={{ preserveScroll: true }}
                    resetOnError={[
                        'password',
                        'password_confirmation',
                        'current_password',
                    ]}
                    resetOnSuccess
                    onSuccess={() => setEditing(false)}
                    onError={(errors) => {
                        if (errors.password) {
                            passwordInput.current?.focus();
                        }

                        if (errors.current_password) {
                            currentPasswordInput.current?.focus();
                        }
                    }}
                    className="grid max-w-md gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="current_password">
                                    {t('Current password')}
                                </Label>
                                <PasswordInput
                                    id="current_password"
                                    ref={currentPasswordInput}
                                    name="current_password"
                                    autoComplete="current-password"
                                    autoFocus
                                />
                                <InputError message={errors.current_password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    {t('New password')}
                                </Label>
                                <PasswordInput
                                    id="password"
                                    ref={passwordInput}
                                    name="password"
                                    autoComplete="new-password"
                                    passwordrules={rules}
                                />
                                <InputError message={errors.password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    {t('Confirm password')}
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    passwordrules={rules}
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>
                            <div className="flex gap-2">
                                <Button
                                    size="sm"
                                    disabled={processing}
                                    data-test="update-password-button"
                                >
                                    {t('Save')}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => setEditing(false)}
                                >
                                    {t('Cancel')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            )}
        </SecurityRow>
    );
}

export default function Security(props: Props) {
    const passkeys = props.passkeys ?? [];
    const twoFactorEnabled = props.twoFactorEnabled ?? false;

    const checks: Check[] = [
        {
            key: 'two-step',
            label: t('turn on two-step verification'),
            done:
                twoFactorEnabled ||
                props.emailTwoFactorEnabled ||
                !props.canManageTwoFactor,
            weight: 50,
        },
        {
            key: 'password',
            label: t('set a password'),
            done: props.hasPassword,
            weight: 25,
        },
        {
            key: 'passkeys',
            label: t('add a passkey'),
            done: passkeys.length > 0 || !props.canManagePasskeys,
            weight: 25,
        },
    ];

    return (
        <>
            <Head title={t('Security settings')} />

            <h1 className="sr-only">{t('Security settings')}</h1>

            <div className="space-y-10">
                <ScoreBanner checks={checks} />

                <section>
                    <h2 className="mb-2 text-sm font-semibold">
                        {t('Basics')}
                    </h2>

                    <PasswordRow
                        rules={props.passwordRules}
                        changedAt={props.passwordChangedAt}
                    />

                    {props.canManageTwoFactor && (
                        <TwoStepRow
                            enabled={twoFactorEnabled}
                            requiresConfirmation={
                                props.requiresConfirmation ?? false
                            }
                            emailEnabled={props.emailTwoFactorEnabled}
                            email={props.email}
                            trustedDevices={props.trustedDevices}
                        />
                    )}

                    {props.canManagePasskeys && (
                        <SecurityRow
                            id="passkeys"
                            title={t('Passkeys')}
                            description={t(
                                'Sign in with your fingerprint, face or screen lock instead of a password.',
                            )}
                            className="border-b"
                        >
                            <div className="mb-3 flex items-center gap-1.5 text-sm">
                                {passkeys.length > 0 ? (
                                    <>
                                        <CheckCircle2 className="size-4 text-success" />
                                        {t(':count added', {
                                            count: passkeys.length,
                                        })}
                                    </>
                                ) : (
                                    <>
                                        <CircleAlert className="size-4 text-muted-foreground" />
                                        <span className="text-muted-foreground">
                                            {t('No passkeys yet')}
                                        </span>
                                    </>
                                )}
                            </div>
                            <ManagePasskeys
                                bare
                                canManagePasskeys={props.canManagePasskeys}
                                passkeys={passkeys}
                            />
                        </SecurityRow>
                    )}
                </section>

                <Devices sessions={props.sessions} />
            </div>
        </>
    );
}

Security.layout = {
    breadcrumbs: [
        {
            title: 'Security settings',
            href: edit(),
        },
    ],
};
