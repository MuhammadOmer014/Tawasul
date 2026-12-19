import { Form, Head } from '@inertiajs/react';
import { authField, authLink } from '@/components/auth/field';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { login } from '@/routes';
import { store } from '@/routes/verification/resend';

export default function ResendVerification({ status }: { status?: string }) {
    return (
        <>
            <Head title={t('Verify email')} />

            {status && (
                <div className="mb-4 rounded-lg border bg-muted px-3 py-2.5 text-center text-sm font-medium">
                    {status}
                </div>
            )}

            <div className="space-y-6">
                <Form {...store.form()} resetOnSuccess className="space-y-4">
                    {({ processing, errors }) => (
                        <>
                            <div className="space-y-1">
                                <Label htmlFor="email">
                                    {t('Email address')}
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="email"
                                    autoFocus
                                    placeholder="email@example.com"
                                    className={authField}
                                />

                                <InputError message={errors.email} />
                            </div>

                            <Button
                                type="submit"
                                className="w-full"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                {t('Send verification link')}
                            </Button>
                        </>
                    )}
                </Form>

                <div className="space-x-1 text-center text-sm text-muted-foreground">
                    {t('Or, return to :link', {
                        link: (
                            <TextLink href={login()} className={authLink}>
                                {t('log in')}
                            </TextLink>
                        ),
                    })}
                </div>
            </div>
        </>
    );
}

ResendVerification.layout = {
    title: 'Verify email',
    description: 'Enter your email and we will send the link again',
};
