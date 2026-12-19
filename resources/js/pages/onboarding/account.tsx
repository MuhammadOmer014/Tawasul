import { Form, Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { SocialAuthButtons } from '@/components/auth/social-auth-buttons';
import InputError from '@/components/input-error';
import StepFooter from '@/components/onboarding/step-footer';
import StepSection from '@/components/onboarding/step-section';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { store } from '@/routes/onboarding/account';

type Props = {
    /** From the profile step; can be changed to sign in with another one. */
    email: string | null;
    passwordRules: string;
};

const STRENGTH_TIERS = [
    { label: 'Very weak', bar: 'bg-destructive' },
    { label: 'Weak', bar: 'bg-orange-500' },
    { label: 'Fair', bar: 'bg-amber-500' },
    { label: 'Strong', bar: 'bg-emerald-500' },
    { label: 'Very strong', bar: 'bg-emerald-600' },
];

/**
 * Score a password 0–6 on length and character variety.
 *
 * Advisory only: the server is what actually enforces the policy.
 */
function score(password: string): number {
    if (password === '') {
        return 0;
    }

    return [
        password.length >= 8,
        password.length >= 12,
        /[A-Z]/.test(password),
        /[a-z]/.test(password),
        /[0-9]/.test(password),
        /[^A-Za-z0-9]/.test(password),
    ].filter(Boolean).length;
}

export default function Account({ email, passwordRules }: Props) {
    const { props } = usePage();
    const error = (props.flash as { error?: string | null } | undefined)?.error;
    const [password, setPassword] = useState('');

    const points = score(password);
    const tier =
        points === 0
            ? null
            : STRENGTH_TIERS[Math.min(4, points - 2 < 0 ? 0 : points - 2)];

    return (
        <>
            <Head title={t('Create your account')} />

            {error && (
                <p
                    role="alert"
                    className="mb-6 rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive"
                >
                    {error}
                </p>
            )}

            <SocialAuthButtons
                mode="finish"
                note={t(
                    'By creating an account you agree to our Terms of Service and acknowledge that you have read our Privacy Policy.',
                )}
            />

            <Form {...store.form()} disableWhileProcessing>
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-4">
                            <StepSection title={t('Email and password')}>
                                <div className="grid gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="email">
                                            {t('Email')}
                                        </Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            required
                                            autoComplete="username"
                                            defaultValue={email ?? ''}
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="password">
                                            {t('Password')}
                                        </Label>
                                        <PasswordInput
                                            id="password"
                                            name="password"
                                            required
                                            autoComplete="new-password"
                                            placeholder={t(
                                                'Create a strong password',
                                            )}
                                            passwordrules={passwordRules}
                                            value={password}
                                            onChange={(event) =>
                                                setPassword(event.target.value)
                                            }
                                        />

                                        <div className="h-1.5 overflow-hidden rounded-full bg-muted">
                                            <div
                                                className={cn(
                                                    'h-full transition-all duration-300',
                                                    tier?.bar ??
                                                        'bg-transparent',
                                                )}
                                                style={{
                                                    width: `${(points / 6) * 100}%`,
                                                }}
                                            />
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            {t('Strength: :level', {
                                                level: (
                                                    <span className="font-medium text-foreground">
                                                        {t(
                                                            tier?.label ??
                                                                'None',
                                                        )}
                                                    </span>
                                                ),
                                            })}
                                        </p>

                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="password_confirmation">
                                            {t('Confirm password')}
                                        </Label>
                                        <PasswordInput
                                            id="password_confirmation"
                                            name="password_confirmation"
                                            required
                                            autoComplete="new-password"
                                            placeholder={t(
                                                'Confirm your password',
                                            )}
                                            passwordrules={passwordRules}
                                        />
                                        <InputError
                                            message={
                                                errors.password_confirmation
                                            }
                                        />
                                    </div>
                                </div>
                            </StepSection>

                            <StepSection title={t('Terms & conditions')}>
                                <div className="flex items-start gap-3">
                                    <Checkbox
                                        id="terms"
                                        name="terms"
                                        value="1"
                                        className="mt-0.5"
                                    />
                                    <div className="grid gap-1">
                                        <Label
                                            htmlFor="terms"
                                            className="font-normal"
                                        >
                                            {t(
                                                'I agree to the Terms of Service and Privacy Policy',
                                            )}
                                        </Label>
                                        <p className="text-xs leading-relaxed text-muted-foreground">
                                            {t(
                                                'By creating an account you agree to our Terms of Service and acknowledge that you have read our Privacy Policy.',
                                            )}
                                        </p>
                                        <InputError message={errors.terms} />
                                    </div>
                                </div>
                            </StepSection>
                        </div>

                        <StepFooter>
                            <Button
                                type="submit"
                                className="rounded-lg px-6"
                                data-test="account-continue"
                            >
                                {processing && <Spinner />}
                                {t('Create account')}
                            </Button>
                        </StepFooter>
                    </>
                )}
            </Form>
        </>
    );
}

Account.layout = {
    title: 'Create your account',
    description:
        'Your card is ready. Choose how you want to sign in to keep it.',
};
