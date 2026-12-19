import { usePage } from '@inertiajs/react';
import type { ComponentType, SVGProps } from 'react';
import { GoogleMark } from '@/components/connectors/google-connect';
import { AppleMark, FacebookMark } from '@/components/public/brand-icons';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { redirect } from '@/routes/social';
import type { SocialProvider } from '@/types/public-profile';

/** Each provider's mark, drawn in the text colour like every other icon. */
const marks: Record<string, ComponentType<SVGProps<SVGSVGElement>>> = {
    google: GoogleMark,
    apple: AppleMark,
    facebook: FacebookMark,
};

type Props = {
    /** `finish` is the last step of onboarding, where the card is ready. */
    mode: 'sign-in' | 'sign-up' | 'finish';
    className?: string;
    /** Small print under the buttons. */
    note?: string;
};

/**
 * Signing a card owner in through a provider.
 *
 * The visitor sheet has its own copy of these, pointed at the visitor guard:
 * the two flows land on different callbacks and create different records, so
 * the buttons cannot be shared.
 */
export function SocialAuthButtons({ mode, className, note }: Props) {
    const { props } = usePage();
    const stacked = mode === 'finish';
    const providers = props.socialProviders as SocialProvider[];

    if (providers.length === 0) {
        return null;
    }

    return (
        <div className={cn('w-full', className)}>
            {/* Side by side, named, so three providers take one row rather
                than three; a single provider keeps the full sentence. */}
            <div
                className="grid gap-2.5"
                style={{
                    gridTemplateColumns: `repeat(${stacked ? 1 : Math.min(providers.length, 3)}, minmax(0, 1fr))`,
                }}
            >
                {providers.map((provider) => {
                    const Mark = marks[provider.key];

                    return (
                        <a
                            key={provider.key}
                            href={redirect({ provider: provider.key }).url}
                            aria-label={t('Continue with :provider', {
                                provider: provider.label,
                            })}
                            className="flex h-11 items-center justify-center gap-1.5 rounded-xl border border-input bg-background px-2 text-[13px] font-medium shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-strong hover:shadow-md active:translate-y-0"
                        >
                            {Mark && <Mark className="size-[18px] shrink-0" />}
                            <span className="truncate">
                                {stacked || providers.length === 1
                                    ? t('Continue with :provider', {
                                          provider: provider.label,
                                      })
                                    : provider.label}
                            </span>
                        </a>
                    );
                })}
            </div>

            {note && (
                <p className="mt-3 text-center text-xs text-muted-foreground">
                    {note}
                </p>
            )}

            <div className="my-6 flex items-center gap-3" aria-hidden>
                <span className="h-px flex-1 bg-border" />
                <span className="text-xs text-muted-foreground">
                    {
                        {
                            'sign-in': t('or sign in with email'),
                            'sign-up': t('or sign up with email'),
                            finish: t('or use an email and password'),
                        }[mode]
                    }
                </span>
                <span className="h-px flex-1 bg-border" />
            </div>
        </div>
    );
}

export default SocialAuthButtons;
