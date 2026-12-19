import { router } from '@inertiajs/react';
import BottomNav from '@/components/public/bottom-nav';
import { profileTabs } from '@/components/public/tabs';
import { profileRoutes } from '@/lib/public-profile-routes';
import type { ProfileKey } from '@/lib/public-profile-routes';

type Props = {
    profileKey: ProfileKey;
};

/**
 * The profile's bar, on a page that is not the profile.
 *
 * Nothing is marked active, since none of the five sections is what you are
 * looking at; tapping one takes you back to the profile on that tab.
 */
export default function ProfileNav({ profileKey }: Props) {
    return (
        <BottomNav
            tabs={profileTabs}
            active=""
            onChange={(key) =>
                router.visit(
                    profileRoutes(profileKey).showUrl({ query: { tab: key } }),
                )
            }
        />
    );
}
