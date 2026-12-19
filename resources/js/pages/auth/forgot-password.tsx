// Components
import { Form, Head } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { AuthSubmit } from '@/components/auth/auth-shell';
import { authField, authLink } from '@/components/auth/field';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <>
            <Head title={t('Forgot password')} />

            {status && (
                <div
                    role="status"
                    className="mb-6 flex items-start gap-2 rounded-xl border bg-muted px-3.5 py-3 text-sm"
                >
                    <CheckCircle2
                        className="mt-0.5 size-4 shrink-0"
                        aria-hidden
                    />
                    {status}
                </div>
            )}

            <div className="space-y-6">
                <Form {...email.form()} className="grid gap-5">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    {t('Email address')}
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="off"
                                    autoFocus
                                    placeholder="you@example.com"
                                    className={authField}
                                />

                                <InputError message={errors.email} />
                            </div>

                            <AuthSubmit
                                processing={processing}
                                data-test="email-password-reset-link-button"
                            >
                                {t('Email me a reset link')}
                            </AuthSubmit>
                        </>
                    )}
                </Form>

                <div className="space-x-1 text-center text-sm text-muted-foreground">
                    <span>{t('Remembered it?')}</span>
                    <TextLink href={login()} className={authLink}>
                        {t('Back to sign in')}
                    </TextLink>
                </div>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Forgot your password?',
    description:
        'Enter the email you signed up with and we’ll send you a link to choose a new one.',
};
