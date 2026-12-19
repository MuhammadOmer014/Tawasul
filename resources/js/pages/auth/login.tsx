import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import type React from 'react';
import { useState } from 'react';
import {
    AuthShell,
    AuthSubmit,
    authLinkClass,
} from '@/components/auth/auth-shell';
import { SocialAuthButtons } from '@/components/auth/social-auth-buttons';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { resend } from '@/routes/verification';

interface LoginProps {
    status?: string;
    canResetPassword: boolean;
}

export default function Login({ status, canResetPassword }: LoginProps) {
    const {
        data,
        setData,
        post,
        processing,
        errors: serverErrors,
    } = useForm({
        email: '',
        password: '',
        remember: false as boolean,
    });

    const [errors, setErrors] = useState<{
        email?: string;
        password?: string;
    }>({});

    // Server errors show alongside the ones checked here, so a wrong password
    // reads the same as an empty one.
    const emailError = errors.email ?? serverErrors.email;
    const passwordError = errors.password ?? serverErrors.password;

    const handleSignIn = (e: React.FormEvent) => {
        e.preventDefault();

        const newErrors: { email?: string; password?: string } = {};

        if (!data.email) {
            newErrors.email = t('Enter your email address.');
        } else if (!/\S+@\S+\.\S+/.test(data.email)) {
            newErrors.email = t('That doesn’t look like an email address.');
        }

        if (!data.password) {
            newErrors.password = t('Enter your password.');
        }

        setErrors(newErrors);

        // Posted through Inertia so the session, CSRF token and onboarding
        // redirect all work the way the rest of the app expects.
        if (Object.keys(newErrors).length === 0) {
            post(store.url(), { onFinish: () => setData('password', '') });
        }
    };

    const change = (field: 'email' | 'password', value: string) => {
        setData(field, value);

        if (errors[field]) {
            setErrors({ ...errors, [field]: undefined });
        }
    };

    return (
        <>
            <Head title={t('Sign in')} />

            <AuthShell
                title="Welcome back"
                description="Sign in to manage your card, inbox and bookings."
                footer={
                    <div className="space-y-2">
                        <p>
                            {t('New here? :link', {
                                link: (
                                    <TextLink
                                        href={register()}
                                        className={authLinkClass}
                                    >
                                        {t('Create an account')}
                                    </TextLink>
                                ),
                            })}
                        </p>
                        <p>
                            {t('Didn’t get the verification email? :link', {
                                link: (
                                    <TextLink
                                        href={resend()}
                                        className={authLinkClass}
                                    >
                                        {t('Send it again')}
                                    </TextLink>
                                ),
                            })}
                        </p>
                    </div>
                }
            >
                {status && (
                    <p
                        role="status"
                        className="mb-6 flex items-start gap-2 rounded-lg border bg-muted px-3 py-2.5 text-sm"
                    >
                        <CheckCircle2 className="mt-0.5 size-4 shrink-0" />
                        {status}
                    </p>
                )}

                <SocialAuthButtons mode="sign-in" />

                <form onSubmit={handleSignIn} noValidate className="grid gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="email">{t('Email')}</Label>
                        <Input
                            id="email"
                            type="email"
                            autoComplete="email"
                            autoFocus
                            value={data.email}
                            onChange={(e) => change('email', e.target.value)}
                            placeholder="you@example.com"
                            aria-invalid={!!emailError}
                            aria-describedby={
                                emailError ? 'email-error' : undefined
                            }
                        />
                        <InputError id="email-error" message={emailError} />
                    </div>

                    <div className="grid gap-2">
                        <div className="flex items-center justify-between">
                            <Label htmlFor="password">{t('Password')}</Label>
                            {canResetPassword && (
                                <TextLink
                                    href={request()}
                                    className="text-[13px] text-muted-foreground no-underline hover:text-foreground"
                                >
                                    {t('Forgot password?')}
                                </TextLink>
                            )}
                        </div>
                        <PasswordInput
                            id="password"
                            autoComplete="current-password"
                            value={data.password}
                            onChange={(e) => change('password', e.target.value)}
                            placeholder={t('Your password')}
                            aria-invalid={!!passwordError}
                            aria-describedby={
                                passwordError ? 'password-error' : undefined
                            }
                        />
                        <InputError
                            id="password-error"
                            message={passwordError}
                        />
                    </div>

                    <div className="flex items-center gap-2.5">
                        <Checkbox
                            id="remember"
                            checked={data.remember}
                            onCheckedChange={(checked) =>
                                setData('remember', checked === true)
                            }
                        />
                        <Label htmlFor="remember" className="font-normal">
                            {t('Keep me signed in')}
                        </Label>
                    </div>

                    <AuthSubmit processing={processing}>
                        {t('Sign in')}
                    </AuthSubmit>
                </form>
            </AuthShell>
        </>
    );
}
