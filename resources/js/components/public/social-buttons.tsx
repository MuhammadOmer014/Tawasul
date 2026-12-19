import type { ComponentType, SVGProps } from 'react';
import {
    AppleMark,
    FacebookMark,
    GoogleMark,
} from '@/components/public/brand-icons';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { redirect } from '@/routes/visitor';
import type { SocialProvider } from '@/types/public-profile';

type Look = {
    icon: ComponentType<SVGProps<SVGSVGElement>>;
    className: string;
};

const looks: Record<string, Look> = {
    google: { icon: GoogleMark, className: 'border bg-card hover:bg-accent' },
    apple: {
        icon: AppleMark,
        className: 'bg-black text-white hover:bg-black/90',
    },
    facebook: {
        icon: FacebookMark,
        className: 'border bg-card text-[#1877F2] hover:bg-accent',
    },
};

type Props = {
    providers: SocialProvider[];
    className?: string;
};

/**
 * The "Continue with ..." buttons, shared by every place a visitor can sign in.
 *
 * Plain links rather than Inertia visits: the provider is another origin.
 */
export default function SocialButtons({ providers, className }: Props) {
    return (
        <div className={cn('grid gap-3', className)}>
            {providers.map((provider) => {
                const look = looks[provider.key];
                const Icon = look?.icon;

                return (
                    <a
                        key={provider.key}
                        href={redirect({ provider: provider.key }).url}
                        className={cn(
                            'flex items-center justify-center gap-3 rounded-lg px-4 py-3 text-sm font-medium transition-colors',
                            look?.className ?? 'border bg-card hover:bg-accent',
                        )}
                    >
                        {Icon && <Icon className="size-5" />}
                        {t('Continue with :provider', {
                            provider: provider.label,
                        })}
                    </a>
                );
            })}
        </div>
    );
}
