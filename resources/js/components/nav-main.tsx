import { Link } from '@inertiajs/react';
import { motion } from 'motion/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export function NavMain({
    items = [],
    label = 'Platform',
}: {
    items: NavItem[];
    label?: string;
}) {
    const { currentUrl, isCurrentUrl } = useCurrentUrl();

    // A section stays lit on its detail screens (/admin/cards/12 lights
    // Cards), unless the item asks for an exact match, as an overview does.
    const isActive = (item: NavItem): boolean => {
        if (isCurrentUrl(item.href) || item.exact) {
            return isCurrentUrl(item.href);
        }

        const raw = toUrl(item.href);
        const path = raw.startsWith('http') ? new URL(raw).pathname : raw;

        return currentUrl.startsWith(`${path.replace(/\/$/, '')}/`);
    };

    return (
        <SidebarGroup className="px-3 pt-3 pb-1">
            <SidebarGroupLabel className="mb-0.5 h-7 px-2.5 text-[11px] font-medium tracking-[0.08em] text-sidebar-muted uppercase">
                {t(label)}
            </SidebarGroupLabel>
            <SidebarMenu>
                {items.map((item) => {
                    const active = isActive(item);

                    return (
                        <SidebarMenuItem key={item.title}>
                            <SidebarMenuButton
                                asChild
                                isActive={active}
                                tooltip={{ children: t(item.title) }}
                                className="relative h-8 gap-2.5 rounded-md px-2.5 text-[13px] font-medium text-sidebar-foreground transition-colors duration-150 hover:bg-sidebar-accent/70 hover:text-sidebar-accent-foreground data-[active=true]:bg-transparent data-[active=true]:text-sidebar-accent-foreground [&>svg]:relative [&>svg]:size-[18px] [&>svg]:stroke-[1.75]"
                            >
                                <Link href={item.href} prefetch>
                                    {/* One highlight for the whole sidebar, so it slides to the item you pick. */}
                                    {active && (
                                        <motion.span
                                            layoutId="sidebar-active"
                                            aria-hidden
                                            className="absolute inset-0 rounded-md bg-sidebar-accent before:absolute before:start-0 before:top-1/2 before:h-4 before:w-0.5 before:-translate-y-1/2 before:rounded-full before:bg-sidebar-accent-foreground"
                                            transition={{
                                                type: 'spring',
                                                stiffness: 500,
                                                damping: 40,
                                            }}
                                        />
                                    )}
                                    {item.icon && <item.icon />}
                                    <span className="relative">
                                        {t(item.title)}
                                    </span>
                                </Link>
                            </SidebarMenuButton>
                            {item.badge ? (
                                <SidebarMenuBadge className="top-1.5! h-5 rounded-full border border-sidebar-border px-1.5 text-[11px] font-medium text-sidebar-foreground tabular-nums peer-hover/menu-button:text-sidebar-accent-foreground peer-data-[active=true]/menu-button:border-transparent peer-data-[active=true]/menu-button:bg-sidebar-primary peer-data-[active=true]/menu-button:text-sidebar-primary-foreground">
                                    {item.badge > 99 ? '99+' : item.badge}
                                </SidebarMenuBadge>
                            ) : null}
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
