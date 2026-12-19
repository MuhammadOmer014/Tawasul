import { LogIn, X } from 'lucide-react';
import SocialButtons from '@/components/public/social-buttons';
import { t } from '@/lib/i18n';
import type { SocialProvider } from '@/types/public-profile';

type Props = {
    providers: SocialProvider[];
    message: string;
    onClose: () => void;
};

/**
 * The sheet shown when a visitor tries to do something that needs an account.
 */
export default function SignInSheet({ providers, message, onClose }: Props) {
    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={t('Sign in')}
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            onClick={onClose}
        >
            <div
                className="w-full max-w-sm rounded-2xl bg-card p-6"
                onClick={(event) => event.stopPropagation()}
            >
                <button
                    type="button"
                    onClick={onClose}
                    aria-label={t('Close')}
                    className="float-end text-muted-foreground transition-colors hover:text-foreground"
                >
                    <X className="size-5" />
                </button>

                <div className="text-center">
                    <span className="mx-auto flex size-16 items-center justify-center rounded-full bg-muted">
                        <LogIn
                            className="size-6 text-muted-foreground"
                            aria-hidden
                        />
                    </span>

                    <h2 className="mt-4 text-xl font-bold">{t('Sign in')}</h2>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {message}
                    </p>
                </div>

                <SocialButtons providers={providers} className="mt-6" />

                <p className="mt-5 text-center text-xs text-muted-foreground">
                    {t(
                        'By continuing, you agree to our Terms of Service and Privacy Policy.',
                    )}
                </p>
            </div>
        </div>
    );
}
