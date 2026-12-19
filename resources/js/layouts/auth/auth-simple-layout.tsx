import { AuthShell } from '@/components/auth/auth-shell';
import { t } from '@/lib/i18n';
import type { AuthLayoutProps } from '@/types';

/**
 * The shell the auth pages other than sign in and sign up render in
 * (forgot password, reset, verify, two-factor). The same frame those two
 * use, so moving between them never looks like a different app.
 */
export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <AuthShell
            title={title ? t(title) : ''}
            description={description ? t(description) : description}
        >
            {children}
        </AuthShell>
    );
}
