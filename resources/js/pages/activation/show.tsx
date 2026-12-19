import { Form, Head, usePage } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { CircleAlert, CreditCard, LockKeyhole } from 'lucide-react';
import { useState } from 'react';
import { AuthShell, AuthSubmit } from '@/components/auth/auth-shell';
import { authLink } from '@/components/auth/field';
import TextLink from '@/components/text-link';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import { store } from '@/routes/activation';

type Props = {
    serial: string;
    issuedToName: string | null;
    token: string;
};

/** The code is six digits, so the field is six boxes. */
const CODE_LENGTH = 6;

export default function ActivateCard({ serial, issuedToName, token }: Props) {
    const [code, setCode] = useState('');

    // Read off the page rather than the form: a refusal remounts the form,
    // which takes its own error bag with it, while the page's errors survive.
    const { props } = usePage();
    const pageErrors = props.errors as { code?: string };

    // The refusal stands until they start typing again, at which point the
    // boxes go back to normal rather than staying marked under fresh digits.
    const refused = Boolean(pageErrors.code) && code === '';

    return (
        <>
            <Head title={t('Activate your card')} />

            <AuthShell
                title={
                    issuedToName
                        ? t('Welcome, :name', { name: issuedToName })
                        : 'Activate your card'
                }
                description="Enter the six-digit code from your activation email to make this card yours."
                footer={
                    <p>
                        {t('Already have an account? :link', {
                            link: (
                                <TextLink href={login()} className={authLink}>
                                    {t('Sign in')}
                                </TextLink>
                            ),
                        })}
                    </p>
                }
            >
                {/* Which card this is, as printed on it. */}
                <div className="flex items-center gap-3 rounded-xl border bg-muted/50 px-4 py-3">
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-foreground text-background">
                        <CreditCard className="size-[18px]" aria-hidden />
                    </span>
                    <span className="min-w-0">
                        <span className="block text-xs text-muted-foreground">
                            {t('Card serial')}
                        </span>
                        <span className="block truncate font-mono text-sm font-medium tracking-wider">
                            {serial}
                        </span>
                    </span>
                </div>

                <Form
                    {...store.form(token)}
                    // A refusal remounts the page, which empties the boxes
                    // and restarts the shake without any state to reset.
                    options={{ preserveState: false }}
                    disableWhileProcessing
                    className="mt-7 grid gap-6"
                >
                    {({ processing }) => (
                        <>
                            <div className="grid gap-3">
                                <label
                                    htmlFor="code"
                                    className="text-sm font-medium"
                                >
                                    {t('Activation code')}
                                </label>

                                <InputOTP
                                    id="code"
                                    name="code"
                                    maxLength={CODE_LENGTH}
                                    value={code}
                                    onChange={setCode}
                                    pattern={REGEXP_ONLY_DIGITS}
                                    disabled={processing}
                                    autoFocus
                                    aria-invalid={refused}
                                    aria-describedby="code-hint"
                                    containerClassName="w-full"
                                >
                                    <InputOTPGroup
                                        className={cn(
                                            'grid w-full grid-cols-6 gap-2 sm:gap-2.5',
                                            refused && 'animate-shake',
                                        )}
                                    >
                                        {Array.from(
                                            { length: CODE_LENGTH },
                                            (_, index) => (
                                                <InputOTPSlot
                                                    key={index}
                                                    index={index}
                                                    className={cn(
                                                        'aspect-[4/5] h-auto w-full rounded-xl border bg-background text-2xl font-semibold shadow-xs transition-all',
                                                        'first:rounded-xl first:border-s last:rounded-xl',
                                                        'data-[active=true]:-translate-y-0.5 data-[active=true]:border-foreground data-[active=true]:shadow-md data-[active=true]:ring-4 data-[active=true]:ring-foreground/10',
                                                        refused &&
                                                            'border-destructive text-destructive data-[active=true]:border-destructive data-[active=true]:ring-destructive/15',
                                                    )}
                                                />
                                            ),
                                        )}
                                    </InputOTPGroup>
                                </InputOTP>

                                {refused ? (
                                    <p
                                        id="code-hint"
                                        role="alert"
                                        className="flex items-center gap-1.5 text-sm font-medium text-destructive"
                                    >
                                        <CircleAlert
                                            className="size-4 shrink-0"
                                            aria-hidden
                                        />
                                        {pageErrors.code}
                                    </p>
                                ) : (
                                    <p
                                        id="code-hint"
                                        className="text-xs text-muted-foreground"
                                    >
                                        {t(
                                            'Six digits, no spaces. You can paste the whole code into the first box.',
                                        )}
                                    </p>
                                )}
                            </div>

                            <AuthSubmit
                                processing={processing}
                                disabled={code.length < CODE_LENGTH}
                            >
                                {t('Activate card')}
                            </AuthSubmit>
                        </>
                    )}
                </Form>

                <p className="mt-7 flex gap-2.5 border-t pt-5 text-xs leading-relaxed text-muted-foreground">
                    <LockKeyhole
                        className="mt-0.5 size-3.5 shrink-0"
                        aria-hidden
                    />
                    {t(
                        'The code is in the email that brought you here. It is deliberately not part of this link, so the link alone cannot claim your card.',
                    )}
                </p>
            </AuthShell>
        </>
    );
}
