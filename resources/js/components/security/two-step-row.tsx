import type { FormComponentRef } from '@inertiajs/core';
import { Form, router } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { Check, Copy, Mail, ShieldCheck, Smartphone } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import AlertError from '@/components/alert-error';
import InputError from '@/components/input-error';
import { SecurityRow, Toggle } from '@/components/security/security-row';
import TrustedDevices from '@/components/security/trusted-devices';
import type { TrustedDevice } from '@/components/security/trusted-devices';
import TwoFactorRecoveryCodes from '@/components/two-factor-recovery-codes';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { useClipboard } from '@/hooks/use-clipboard';
import { OTP_MAX_LENGTH, useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import { t } from '@/lib/i18n';
import {
    disable as disableEmail,
    enable as enableEmail,
} from '@/routes/security/two-factor-email';
import { confirm, disable, enable } from '@/routes/two-factor';

/**
 * Two-step verification, set up right in the row. An authenticator app:
 * switch it on, scan the code, type the six digits, keep the recovery codes.
 * Or codes by email: one switch, since the address is already verified.
 */
export default function TwoStepRow({
    enabled,
    requiresConfirmation,
    emailEnabled,
    email,
    trustedDevices,
}: {
    enabled: boolean;
    requiresConfirmation: boolean;
    emailEnabled: boolean;
    email: string;
    trustedDevices: TrustedDevice[];
}) {
    const {
        qrCodeSvg,
        manualSetupKey,
        hasSetupData,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchSetupData,
        recoveryCodesList,
        fetchRecoveryCodes,
        errors,
    } = useTwoFactorAuth();
    const [busy, setBusy] = useState(false);
    const [emailBusy, setEmailBusy] = useState(false);
    const [code, setCode] = useState('');
    const [justEnabled, setJustEnabled] = useState(false);
    const [copied, copy] = useClipboard();
    const form = useRef<FormComponentRef>(null);

    const settingUp = !enabled && (busy || hasSetupData);

    const [emailJustEnabled, setEmailJustEnabled] = useState(false);

    // Recovery codes cover both methods, so they last while either is on.
    const anyOn = enabled || emailEnabled;

    // A method switched off (here or elsewhere): drop what was fetched, so
    // the codes are read again for whatever is still on.
    const was = useRef({ enabled, emailEnabled });
    useEffect(() => {
        if (
            (was.current.enabled && !enabled) ||
            (was.current.emailEnabled && !emailEnabled)
        ) {
            clearTwoFactorAuthData();
        }

        was.current = { enabled, emailEnabled };
    }, [enabled, emailEnabled, clearTwoFactorAuthData]);

    const turnOn = () => {
        setBusy(true);
        router.post(
            enable.url(),
            {},
            {
                preserveScroll: true,
                onSuccess: async () => {
                    await fetchSetupData();

                    if (!requiresConfirmation) {
                        setJustEnabled(true);
                    }
                },
                onFinish: () => setBusy(false),
            },
        );
    };

    const turnOff = (ask: boolean) => {
        if (
            ask &&
            !window.confirm(
                emailEnabled
                    ? t(
                          'Turn off the authenticator app? Codes will still come by email.',
                      )
                    : t(
                          'Turn off two-step verification? Signing in will only need your password.',
                      ),
            )
        ) {
            return;
        }

        setBusy(true);
        router.delete(disable.url(), {
            preserveScroll: true,
            onSuccess: () => {
                clearSetupData();
                setJustEnabled(false);
            },
            onFinish: () => setBusy(false),
        });
    };

    const toggleEmail = (on: boolean) => {
        if (
            !on &&
            !window.confirm(
                enabled
                    ? t(
                          'Turn off codes by email? Your authenticator app will still be asked for.',
                      )
                    : t(
                          'Turn off two-step verification? Signing in will only need your password.',
                      ),
            )
        ) {
            return;
        }

        setEmailBusy(true);
        const options = {
            preserveScroll: true,
            onSuccess: () => setEmailJustEnabled(on),
            onFinish: () => setEmailBusy(false),
        };

        if (on) {
            router.post(enableEmail.url(), {}, options);
        } else {
            router.delete(disableEmail.url(), options);
        }
    };

    return (
        <SecurityRow
            id="two-step"
            title={t('Two-step verification')}
            description={t(
                'We recommend requiring a verification code in addition to your password.',
            )}
        >
            <div className="space-y-4">
                <MethodLine
                    icon={Smartphone}
                    on={enabled}
                    hint={t('A code from an app on your phone. Works offline.')}
                >
                    <Toggle
                        label={t('Authenticator app')}
                        checked={enabled || settingUp}
                        disabled={busy}
                        onChange={(on) => (on ? turnOn() : turnOff(enabled))}
                    />
                </MethodLine>

                {settingUp && (
                    <div className="flex flex-col gap-5 rounded-xl border bg-muted/40 p-4 sm:flex-row">
                        <div className="flex size-36 shrink-0 items-center justify-center self-center overflow-hidden rounded-lg border bg-white p-2 sm:self-start">
                            {qrCodeSvg ? (
                                <div
                                    className="size-full [&_svg]:size-full"
                                    // Fortify's own QR code for this account.
                                    dangerouslySetInnerHTML={{
                                        __html: qrCodeSvg,
                                    }}
                                />
                            ) : (
                                <Spinner />
                            )}
                        </div>

                        <div className="min-w-0 flex-1 space-y-3">
                            <div>
                                <p className="text-sm font-medium">
                                    {t('Enable 2FA')}
                                </p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {t(
                                        'Scan this QR code with an authenticator app such as Google Authenticator or Microsoft Authenticator, then enter the 6-digit code it shows.',
                                    )}
                                </p>
                            </div>

                            {manualSetupKey && (
                                <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                                    <span className="text-muted-foreground">
                                        {t('Or enter this key:')}
                                    </span>
                                    <code className="rounded bg-background px-1.5 py-0.5 font-mono break-all select-all">
                                        {manualSetupKey}
                                    </code>
                                    <button
                                        type="button"
                                        onClick={() => copy(manualSetupKey)}
                                        aria-label={t('Copy setup key')}
                                        className="shrink-0 rounded p-1 hover:bg-background"
                                    >
                                        {copied === manualSetupKey ? (
                                            <Check className="size-3.5" />
                                        ) : (
                                            <Copy className="size-3.5" />
                                        )}
                                    </button>
                                </div>
                            )}

                            {requiresConfirmation && hasSetupData && (
                                <Form
                                    ref={form}
                                    {...confirm.form()}
                                    options={{ preserveScroll: true }}
                                    resetOnError
                                    onSuccess={() => {
                                        clearSetupData();
                                        setJustEnabled(true);
                                    }}
                                    className="space-y-2"
                                >
                                    {({
                                        processing,
                                        errors: formErrors,
                                    }: {
                                        processing: boolean;
                                        errors?: {
                                            confirmTwoFactorAuthentication?: {
                                                code?: string;
                                            };
                                        };
                                    }) => (
                                        <>
                                            <div className="flex flex-wrap items-center gap-3">
                                                <InputOTP
                                                    name="code"
                                                    maxLength={OTP_MAX_LENGTH}
                                                    pattern={REGEXP_ONLY_DIGITS}
                                                    disabled={processing}
                                                    onChange={setCode}
                                                    // Six digits in: check them straight away.
                                                    onComplete={() =>
                                                        setTimeout(() =>
                                                            form.current?.submit(),
                                                        )
                                                    }
                                                    autoFocus
                                                >
                                                    <InputOTPGroup>
                                                        {Array.from(
                                                            {
                                                                length: OTP_MAX_LENGTH,
                                                            },
                                                            (_, index) => (
                                                                <InputOTPSlot
                                                                    key={index}
                                                                    index={
                                                                        index
                                                                    }
                                                                    className="bg-background"
                                                                />
                                                            ),
                                                        )}
                                                    </InputOTPGroup>
                                                </InputOTP>
                                                <Button
                                                    type="submit"
                                                    size="sm"
                                                    disabled={
                                                        processing ||
                                                        code.length <
                                                            OTP_MAX_LENGTH
                                                    }
                                                >
                                                    {processing && (
                                                        <Spinner className="size-4" />
                                                    )}
                                                    {t('Verify')}
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    disabled={processing}
                                                    onClick={() =>
                                                        turnOff(false)
                                                    }
                                                >
                                                    {t('Cancel')}
                                                </Button>
                                            </div>
                                            <InputError
                                                message={
                                                    formErrors
                                                        ?.confirmTwoFactorAuthentication
                                                        ?.code
                                                }
                                            />
                                        </>
                                    )}
                                </Form>
                            )}

                            {errors.length > 0 && (
                                <AlertError errors={errors} />
                            )}
                        </div>
                    </div>
                )}

                {enabled && justEnabled && (
                    <p className="rounded-lg border border-emerald-600/20 bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                        {t(
                            'Two-step verification is on. Save your recovery codes somewhere safe: each one signs you in once if you lose your phone.',
                        )}
                    </p>
                )}

                <MethodLine
                    icon={Mail}
                    on={emailEnabled}
                    hint={t('A code sent to :email each time you sign in.', {
                        email,
                    })}
                >
                    <Toggle
                        label={t('Email address')}
                        checked={emailEnabled}
                        disabled={emailBusy}
                        onChange={toggleEmail}
                    />
                </MethodLine>

                {emailEnabled && emailJustEnabled && (
                    <p className="rounded-lg border border-emerald-600/20 bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                        {t(
                            'Codes by email are on. Save your recovery codes somewhere safe: each one signs you in once if you cannot get to your email.',
                        )}
                    </p>
                )}

                {anyOn && (
                    <TwoFactorRecoveryCodes
                        recoveryCodesList={recoveryCodesList}
                        fetchRecoveryCodes={fetchRecoveryCodes}
                        errors={errors}
                    />
                )}

                {anyOn && <TrustedDevices devices={trustedDevices} />}
            </div>
        </SecurityRow>
    );
}

/** One way of getting a code: its switch, a line about it, and "On". */
function MethodLine({
    icon: Icon,
    on,
    hint,
    children,
}: {
    icon: LucideIcon;
    on: boolean;
    hint: string;
    children: ReactNode;
}) {
    return (
        <div className="flex items-start gap-3">
            <Icon
                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                aria-hidden
            />
            <div className="min-w-0 flex-1 space-y-1">
                <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                    {children}
                    {on && (
                        <span className="flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                            <ShieldCheck className="size-3.5" aria-hidden />
                            {t('On')}
                        </span>
                    )}
                </div>
                <p className="text-xs break-words text-muted-foreground">
                    {hint}
                </p>
            </div>
        </div>
    );
}
