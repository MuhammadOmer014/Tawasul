import { Link } from '@inertiajs/react';
import MediaFrame from '@/components/public/media-frame';
import { profileRoutes } from '@/lib/public-profile-routes';
import type { ProfileKey } from '@/lib/public-profile-routes';
import { cn } from '@/lib/utils';

export type PollOwner = {
    name: string;
    key: ProfileKey;
    title: string | null;
    avatarUrl: string | null;
    avatarBackground: string | null;
};

type Props = {
    owner: PollOwner;
    className?: string;
};

/**
 * Whose card this page belongs to, shown at the foot of the pages that hang
 * off the profile so the context is never lost.
 */
export default function OwnerCard({ owner, className }: Props) {
    return (
        <Link
            href={profileRoutes(owner.key).show()}
            className={cn(
                'flex items-center gap-3 transition-colors hover:bg-accent/50',
                className,
            )}
        >
            <span
                className="size-10 shrink-0 overflow-hidden rounded-full bg-muted"
                style={{ backgroundColor: owner.avatarBackground ?? undefined }}
            >
                <MediaFrame
                    source={owner.avatarUrl}
                    alt={owner.name}
                    className="size-full"
                />
            </span>

            <span className="min-w-0">
                <span className="block truncate text-sm font-medium">
                    {owner.name}
                </span>
                {owner.title && (
                    <span className="block truncate text-sm text-muted-foreground">
                        {owner.title}
                    </span>
                )}
            </span>
        </Link>
    );
}
