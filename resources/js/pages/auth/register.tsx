import { Head, useForm } from '@inertiajs/react';
import { Check } from 'lucide-react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import { store } from '@/routes/register';

interface SignUpProps {
    /** For password managers: the rules as a passwordrules attribute. */
    passwordRules: string;
}

/** What a strong password has, each shown as a tick as it is met. */
const checks = [
    { label: '8+ characters', test: (p: string) => p.length >= 8 },
    {
        label: 'Upper & lower case',
        test: (p: string) => /[a-z]/.test(p) && /[A-Z]/.test(p),
    },
    { label: 'A number', test: (p: string) => /[0-9]/.test(p) },
    { label: 'A symbol', test: (p: string) => /[^A-Za-z0-9]/.test(p) },
];

const checkPasswordStrength = (password: string) => {
    const score = [
        password.length >= 8,
        password.length >= 12,
        /[A-Z]/.test(password),
        /[a-z]/.test(password),
        /[0-9]/.test(password),
        /[^A-Za-z0-9]/.test(password),
    ].filter(Boolean).length;

    // Three levels, shown as filled bars: no colour needed to read it.
    if (score <= 2) {
        return { score, level: 1, label: 'Weak' };
    }

    if (score <= 4) {
        return { score, level: 2, label: 'Fair' };
    }

    return { score, level: 3, label: 'Strong' };
};

type Field = 'name' | 'email' | 'password' | 'password_confirmation';

export default function SignUp({ passwordRules }: SignUpProps) {
    const {
        data,
        setData,
        post,
        processing,
        errors: serverErrors,
    } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const strength = data.password
        ? checkPasswordStrength(data.password)
        : { score: 0, level: 0, label: '' };

    const [errors, setErrors] = useState<Partial<Record<Field, string>>>({});

    // Whatever the server rejected shows in the same place as the checks below.
    const error = (field: Field) => errors[field] ?? serverErrors[field];

    const handleSignUp = (e: React.FormEvent) => {
        e.preventDefault();

        const next: Partial<Record<Field, string>> = {};

        if (!data.name.trim()) {
            next.name = t('Enter your name.');
        }

        if (!data.email) {
            next.email = t('Enter your email address.');
        } else if (!/\S+@\S+\.\S+/.test(data.email)) {
            next.email = t('That doesn’t look like an email address.');
        }

        if (!data.password) {
            next.password = t('Choose a password.');
        } else if (strength.score < 3) {
            next.password = t('Use a stronger password: see the hints below.');
        }

        if (!data.password_confirmation) {
            next.password_confirmation = t('Type the password again.');
        } else if (data.password !== data.password_confirmation) {
            next.password_confirmation = t('The passwords don’t match.');
        }

        setErrors(next);

        // Posted through Inertia so the session, CSRF token and onboarding
        // redirect all work the way the rest of the app expects.
        if (Object.keys(next).length === 0) {
            post(store.url());
        }
    };

    const change = (field: Field, value: string) => {
        setData(field, value);

        if (errors[field]) {
            setErrors({ ...errors, [field]: undefined });
        }
    };

    const described = (field: Field, extra?: string) =>
        [error(field) ? `${field}-error` : null, extra]
            .filter(Boolean)
            .join(' ') || undefined;

    return (
        <>
            <Head title={t('Create an account')} />

            <AuthShell
                title="Create your account"
                description="Set up your digital card in a couple of minutes."
                footer={
                    <p>
                        {t('Already have an account? :link', {
                            link: (
                                <TextLink
                                    href={login()}
                                    className={authLinkClass}
                                >
                                    {t('Sign in')}
                                </TextLink>
                            ),
                        })}
                    </p>
                }
            >
                <SocialAuthButtons mode="sign-up" />

                <form onSubmit={handleSignUp} noValidate className="grid gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="name">{t('Full name')}</Label>
                        <Input
                            id="name"
                            autoComplete="name"
                            autoFocus
                            value={data.name}
                            onChange={(e) => change('name', e.target.value)}
                            placeholder="Layla Haddad"
                            aria-invalid={!!error('name')}
                            aria-describedby={described('name')}
                        />
                        <InputError id="name-error" message={error('name')} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="email">{t('Email')}</Label>
                        <Input
                            id="email"
                            type="email"
                            autoComplete="email"
                            value={data.email}
                            onChange={(e) => change('email', e.target.value)}
                            placeholder="you@example.com"
                            aria-invalid={!!error('email')}
                            aria-describedby={described('email')}
                        />
                        <InputError id="email-error" message={error('email')} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password">{t('Password')}</Label>
                        <PasswordInput
                            id="password"
                            autoComplete="new-password"
                            value={data.password}
                            onChange={(e) => change('password', e.target.value)}
                            placeholder={t('Create a password')}
                            aria-invalid={!!error('password')}
                            aria-describedby={described(
                                'password',
                                'password-strength',
                            )}
                            {...{ passwordrules: passwordRules }}
                        />

                        <div id="password-strength" aria-live="polite">
                            <div className="flex items-center gap-3">
                                <div className="grid flex-1 grid-cols-3 gap-1.5">
                                    {[1, 2, 3].map((bar) => (
                                        <span
                                            key={bar}
                                            className={cn(
                                                'h-1 rounded-full transition-colors duration-200',
                                                bar <= strength.level
                                                    ? 'bg-foreground'
                                                    : 'bg-muted-foreground/20',
                                            )}
                                        />
                                    ))}
                                </div>
                                <span className="w-12 text-end text-xs font-medium">
                                    {strength.label && (
                                        <>
                                            <span className="sr-only">
                                                {t('Password strength:')}{' '}
                                            </span>
                                            {t(strength.label)}
                                        </>
                                    )}
                                </span>
                            </div>
                            <ul className="mt-2.5 grid grid-cols-2 gap-x-3 gap-y-1.5">
                                {checks.map((check) => {
                                    const met = check.test(data.password);

                                    return (
                                        <li
                                            key={check.label}
                                            className={cn(
                                                'flex items-center gap-1.5 text-xs transition-colors',
                                                met
                                                    ? 'text-foreground'
                                                    : 'text-muted-foreground',
                                            )}
                                        >
                                            <span
                                                className={cn(
                                                    'flex size-3.5 items-center justify-center rounded-full border transition-colors',
                                                    met
                                                        ? 'border-foreground bg-foreground text-background'
                                                        : 'border-strong',
                                                )}
                                                aria-hidden
                                            >
                                                {met && (
                                                    <Check
                                                        className="size-2.5"
                                                        strokeWidth={3}
                                                    />
                                                )}
                                            </span>
                                            {t(check.label)}
                                            <span className="sr-only">
                                                :{' '}
                                                {met ? t('done') : t('not yet')}
                                            </span>
                                        </li>
                                    );
                                })}
                            </ul>
                        </div>

                        <InputError
                            id="password-error"
                            message={error('password')}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password_confirmation">
                            {t('Confirm password')}
                        </Label>
                        <PasswordInput
                            id="password_confirmation"
                            autoComplete="new-password"
                            value={data.password_confirmation}
                            onChange={(e) =>
                                change('password_confirmation', e.target.value)
                            }
                            placeholder={t('Type it again')}
                            aria-invalid={!!error('password_confirmation')}
                            aria-describedby={described(
                                'password_confirmation',
                            )}
                        />
                        <InputError
                            id="password_confirmation-error"
                            message={error('password_confirmation')}
                        />
                    </div>

                    <AuthSubmit processing={processing}>
                        {t('Create account')}
                    </AuthSubmit>
                </form>
            </AuthShell>
        </>
    );
}
