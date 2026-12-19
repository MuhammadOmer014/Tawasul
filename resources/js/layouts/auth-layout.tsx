import { AuthShell } from '@/components/auth/auth-shell';
import { t } from '@/lib/i18n';

/**
 * The frame for the smaller sign-in screens (forgot and reset password, email
 * verification, confirming a password): the same AuthShell as sign in and
 * sign up, so every step of getting in looks like one place.
 */

export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: React.ReactNode;
}) {
    return (
        <AuthShell
            title={t(title)}
            description={description ? t(description) : undefined}
        >
            {children}
        </AuthShell>
    );
}
