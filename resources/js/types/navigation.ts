import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    /** Light only on this exact URL, not on the screens beneath it. */
    exact?: boolean;
    /** A count of what is waiting there; hidden when zero. */
    badge?: number | null;
};

/** A titled block of links in the sidebar. */
export type NavGroup = {
    label: string;
    items: NavItem[];
};
