import { Form, Head, router, setLayoutProps } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { useState } from 'react';
import { authField, authLink } from '@/components/auth/field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Label } from '@/components/ui/label';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { t } from '@/lib/i18n';
import {
    send as sendEmailCode,
    store as storeEmailCode,
} from '@/routes/two-factor/email';
import { store } from '@/routes/two-factor/login';

type Mode = 'app' | 'email' | 'recovery';

type Props = {
    hasApp: boolean;
    hasEmail: boolean;
    maskedEmail: string | null;
    emailSent: boolean;
    hasRecovery: boolean;
};

const COPY: Record<
    Mode,
    { title: string; description: string; switchTo: string }
> = {
    app: {
        title: 'Authentication code',
        description:
            'Enter the authentication code provided by your authenticator application.',
        switchTo: 'use your authenticator app',
    },
    email: {
        title: 'Check your email',
        description: 'Enter the 6-digit code we sent to :email.',
        switchTo: 'email me a code',
    },
    recovery: {
        title: 'Recovery code',
        description:
            'Please confirm access to your account by entering one of your emergency recovery codes.',
        switchTo: 'use a recovery code',
    },
};

function CodeBoxes({ name, disabled }: { name: string; disabled: boolean }) {
    const [code, setCode] = useState('');

    return (
        <div className="flex w-full items-center justify-center">
            <InputOTP
                name={name}
                maxLength={OTP_MAX_LENGTH}
                value={code}
                onChange={setCode}
                disabled={disabled}
                pattern={REGEXP_ONLY_DIGITS}
                autoFocus
            >
                <InputOTPGroup>
                    {Array.from({ length: OTP_MAX_LENGTH }, (_, index) => (
                        <InputOTPSlot key={index} index={index} />
                    ))}
                </InputOTPGroup>
            </InputOTP>
        </div>
    );
}

/** "Skip the code here next time": sent with whichever code they enter. */
function TrustBox({
    checked,
    onChange,
}: {
    checked: boolean;
    onChange: (checked: boolean) => void;
}) {
    return (
        <div className="flex items-center gap-2">
            <input
                type="hidden"
                name="trust_device"
                value={checked ? '1' : '0'}
            />
            <Checkbox
                id="trust_device"
                checked={checked}
                onCheckedChange={(value) => onChange(value === true)}
            />
            <Label htmlFor="trust_device" className="font-normal">
                {t('Trust this device for :days days', { days: 30 })}
            </Label>
        </div>
    );
}

export default function TwoFactorChallenge({
    hasApp,
    hasEmail,
    maskedEmail,
    emailSent,
    hasRecovery,
}: Props) {
    const [mode, setMode] = useState<Mode>(hasApp ? 'app' : 'email');
    const [sending, setSending] = useState(false);
    const [trust, setTrust] = useState(false);

    setLayoutProps({
        title: t(COPY[mode].title),
        description: t(COPY[mode].description, { email: maskedEmail ?? '' }),
    });

    const sendCode = (then?: () => void) => {
        setSending(true);
        router.post(
            sendEmailCode.url(),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: then,
                onFinish: () => setSending(false),
            },
        );
    };

    // The other ways in for this account, besides the one on screen.
    const others = (
        [
            hasApp && 'app',
            hasEmail && 'email',
            hasRecovery && 'recovery',
        ] as const
    ).filter((other): other is Mode => !!other && other !== mode);

    const switchTo = (next: Mode) => {
        if (next === 'email') {
            sendCode(() => setMode('email'));
        } else {
            setMode(next);
        }
    };

    return (
        <>
            <Head title={t('Two-factor authentication')} />

            <div className="space-y-6">
                {mode === 'email' ? (
                    <Form
                        key="email"
                        {...storeEmailCode.form()}
                        className="space-y-4"
                        resetOnError
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="flex flex-col items-center justify-center space-y-3 text-center">
                                    <CodeBoxes
                                        name="email_code"
                                        disabled={processing}
                                    />
                                    <InputError message={errors.email_code} />
                                    {emailSent && !errors.email_code && (
                                        <p className="text-sm text-muted-foreground">
                                            {t(
                                                'Code sent. It may take a minute to arrive.',
                                            )}
                                        </p>
                                    )}
                                </div>

                                <TrustBox checked={trust} onChange={setTrust} />

                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={processing}
                                >
                                    {t('Continue')}
                                </Button>

                                <div className="text-center text-sm text-muted-foreground">
                                    {t('No email? :action', {
                                        action: (
                                            <button
                                                type="button"
                                                disabled={sending}
                                                className={`cursor-pointer ${authLink}`}
                                                onClick={() => sendCode()}
                                            >
                                                {t('Send a new code')}
                                            </button>
                                        ),
                                    })}
                                </div>
                            </>
                        )}
                    </Form>
                ) : (
                    <Form
                        key={mode}
                        {...store.form()}
                        className="space-y-4"
                        resetOnError
                        resetOnSuccess={mode === 'app'}
                    >
                        {({ errors, processing }) => (
                            <>
                                {mode === 'recovery' ? (
                                    <>
                                        <Input
                                            name="recovery_code"
                                            type="text"
                                            placeholder={t(
                                                'Enter recovery code',
                                            )}
                                            className={authField}
                                            autoFocus
                                            required
                                        />
                                        <InputError
                                            message={errors.recovery_code}
                                        />
                                    </>
                                ) : (
                                    <div className="flex flex-col items-center justify-center space-y-3 text-center">
                                        <CodeBoxes
                                            name="code"
                                            disabled={processing}
                                        />
                                        <InputError message={errors.code} />
                                    </div>
                                )}

                                <TrustBox checked={trust} onChange={setTrust} />

                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={processing}
                                >
                                    {t('Continue')}
                                </Button>
                            </>
                        )}
                    </Form>
                )}

                {others.length > 0 && (
                    <div className="space-y-1 text-center text-sm text-muted-foreground">
                        {others.map((other) => (
                            <div key={other}>
                                {t('or you can :action', {
                                    action: (
                                        <button
                                            type="button"
                                            disabled={sending}
                                            className={`cursor-pointer ${authLink}`}
                                            onClick={() => switchTo(other)}
                                        >
                                            {t(COPY[other].switchTo)}
                                        </button>
                                    ),
                                })}
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}
