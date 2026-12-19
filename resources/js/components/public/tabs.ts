import {
    CalendarDays,
    FolderOpen,
    Heart,
    Home,
    MessageSquare,
    MoreHorizontal,
    ShoppingBag,
} from 'lucide-react';
import type { Tab } from '@/components/public/bottom-nav';

/**
 * The sections of the profile, in the order the bar shows them. The page
 * leaves out the ones with nothing in them: the shop without products or
 * services, posts without posts or stories. Booking fills the gap whenever
 * either is missing; with both present it stays out of the bar.
 */
export const profileTabs: Tab[] = [
    { key: 'home', label: 'Home', icon: Home },
    { key: 'shop', label: 'Shop', icon: ShoppingBag },
    { key: 'book', label: 'Book', icon: CalendarDays },
    { key: 'inquiry', label: 'Enquiry', icon: MessageSquare },
    { key: 'posts', label: 'Posts', icon: Heart },
    { key: 'media', label: 'Media', icon: FolderOpen },
    { key: 'more', label: 'More', icon: MoreHorizontal },
];

/** Reviews sits outside the bar, reached from the More tab. */
export const tabKeys = new Set([
    ...profileTabs.map((tab) => tab.key).filter((key) => key !== 'book'),
    'reviews',
]);
