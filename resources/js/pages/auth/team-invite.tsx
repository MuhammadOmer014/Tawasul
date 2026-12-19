import { Form, Head, Link } from '@inertiajs/react';
import { Building2 } from 'lucide-react';
import { AuthSubmit } from '@/components/auth/auth-shell';
import { authField } from '@/components/auth/field';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import { login } from '@/routes';
import { store } from '@/routes/team-invite';

type Props = {
    invite: {
        company: string;
        companyLogoUrl: string | null;
        name: string;
        email: string;
        jobTitle: string | null;
    } | null;
    token: string;
    passwordRules: string;
};

/** Where a teammate's setup link lands. */
export default function TeamInvite({ invite, token, passwordRules }: Props) {
    if (invite === null) {
        return (
            <>
                <Head title={t('Setup link expired')} />
                <div className="grid gap-4 text-center">
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'This setup link has expired or was already used. Ask your company administrator to send a new one.',
                        )}
                    </p>
                    <Link
                        href={login()}
                        className="text-sm font-medium underline underline-offset-4"
                    >
                        {t('Sign in instead')}
                    </Link>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title={t('Join :company', { company: invite.company })} />

            <div className="mb-6 flex items-center gap-3 rounded-xl border bg-muted/40 p-3">
                <span className="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-card">
                    {invite.companyLogoUrl ? (
                        <img
                            src={invite.companyLogoUrl}
                            alt=""
                            className="size-full object-cover"
                        />
                    ) : (
                        <Building2
                            className="size-5 text-muted-foreground"
                            aria-hidden
                        />
                    )}
                </span>
                <div className="min-w-0">
                    <p className="truncate font-medium">{invite.company}</p>
                    <p className="truncate text-sm text-muted-foreground">
                        {invite.jobTitle ?? t('Team member')} · {invite.email}
                    </p>
                </div>
            </div>

            <Form
                {...store.form(token)}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <div className="grid gap-2">
                            <Label htmlFor="name">{t('Your name')}</Label>
                            <Input
                                id="name"
                                name="name"
                                required
                                autoComplete="name"
                                defaultValue={invite.name}
                                className={authField}
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">
                                {t('Choose a password')}
                            </Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                className={authField}
                                autoFocus
                                placeholder={t('Password')}
                                passwordrules={passwordRules}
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
                                className={authField}
                                placeholder={t('Confirm password')}
                                passwordrules={passwordRules}
                            />
                        </div>

                        <AuthSubmit processing={processing} className="mt-2">
                            {t('Continue to my card')}
                        </AuthSubmit>
                    </div>
                )}
            </Form>
        </>
    );
}

TeamInvite.layout = {
    title: 'Join your team',
    description: 'Choose a password, then set up your digital business card.',
};
