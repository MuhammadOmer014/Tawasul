import {
    Facebook,
    Github,
    Globe,
    Instagram,
    Linkedin,
    Link2,
    Youtube,
} from 'lucide-react';
import type { ComponentType, SVGProps } from 'react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PublicProfileLink } from '@/types/public-profile';
import brandPaths from '../../../icons/social.json';

const platformIcons: Record<string, ComponentType<SVGProps<SVGSVGElement>>> = {
    website: Globe,
    linkedin: Linkedin,
    instagram: Instagram,
    facebook: Facebook,
    youtube: Youtube,
    github: Github,
    custom: Link2,
};

/**
 * A platform's mark: its logo, or a line icon for the few that have none.
 *
 * The logos are in resources/icons/social.json (from Simple Icons, CC0),
 * which the page-not-found screen reads as well.
 */
function PlatformIcon({ platform }: { platform: string }) {
    const path = (brandPaths as Record<string, string>)[platform];

    if (path) {
        return (
            <svg
                viewBox="0 0 24 24"
                fill="currentColor"
                className="size-4"
                aria-hidden
            >
                <path d={path} />
            </svg>
        );
    }

    const Icon = platformIcons[platform] ?? Globe;

    return <Icon className="size-4" aria-hidden />;
}

/**
 * Where else to find this person: a label, then a round button for each place.
 */
export default function FollowMe({
    links,
    className,
}: {
    links: PublicProfileLink[];
    className?: string;
}) {
    return (
        <div
            className={cn('flex items-center justify-between gap-2', className)}
        >
            <h2 className="flex shrink-0 items-center gap-2 font-medium">
                <span
                    aria-hidden
                    className="size-2 rounded-full bg-muted-foreground/40"
                />
                {t('Follow me')}
            </h2>

            {/* Always one line: more buttons than fit are swiped sideways. */}
            <div className="flex min-w-0 [scrollbar-width:none] gap-1 overflow-x-auto min-[390px]:gap-1.5 [&::-webkit-scrollbar]:hidden">
                {links.map((link) => (
                    <a
                        key={`${link.platform}-${link.url}`}
                        href={link.url}
                        target="_blank"
                        rel="noreferrer"
                        aria-label={link.label}
                        title={link.label}
                        className="flex size-8 shrink-0 items-center justify-center rounded-full bg-muted transition-colors hover:bg-foreground hover:text-background focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none focus-visible:ring-inset min-[390px]:size-9"
                    >
                        <PlatformIcon platform={link.platform} />
                    </a>
                ))}
            </div>
        </div>
    );
}
