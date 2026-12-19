import { Link, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Building2,
    CalendarDays,
    CreditCard,
    FileText,
    Gauge,
    IdCard,
    LayoutGrid,
    MessageSquare,
    Network,
    CalendarRange,
    Newspaper,
    Plug,
    Settings,
    ShoppingBag,
    ShoppingCart,
    Star,
    UserRound,
    Users,
    UsersRound,
} from 'lucide-react';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { t } from '@/lib/i18n';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as cardsIndex } from '@/routes/admin/cards';
import { index as adminCompanies } from '@/routes/admin/companies';
import { index as adminProfiles } from '@/routes/admin/profiles';
import { edit as adminSettings } from '@/routes/admin/settings';
import { index as adminUsers } from '@/routes/admin/users';
import { index as companyBookings } from '@/routes/company/bookings';
import { index as companyDepartments } from '@/routes/company/departments';
import { edit as companySettings } from '@/routes/company/settings';
import { index as companyTeam } from '@/routes/company/team';
import { index as ownerAppointments } from '@/routes/owner/appointments';
import { index as ownerConnectors } from '@/routes/owner/connectors';
import { index as ownerGroups } from '@/routes/owner/groups';
import { index as ownerInquiries } from '@/routes/owner/inquiries';
import { index as ownerOrders } from '@/routes/owner/orders';
import { index as ownerPages } from '@/routes/owner/pages';
import { index as ownerPolls } from '@/routes/owner/polls';
import { index as ownerPosts } from '@/routes/owner/posts';
import { index as ownerProfiles } from '@/routes/owner/profiles';
import { index as ownerReviews } from '@/routes/owner/reviews';
import { index as ownerShop } from '@/routes/owner/shop';
import { edit as editProfile } from '@/routes/profile';
import type { NavGroup, User } from '@/types';

export type NavCounts = {
    inquiries: number;
    appointments: number;
    reviews: number;
    orders: number;
    pendingCards?: number;
} | null;

/**
 * The sidebar sections, keyed to who is allowed to see them.
 *
 * Sections are built from the signed-in user's role rather than hidden with
 * CSS, so a link a person may not follow is never in the markup at all. The
 * search palette reads the same list, so it can only offer what the sidebar
 * would.
 */
export function navGroupsFor(
    user: User,
    counts: NavCounts,
    company: { name: string } | null = null,
): NavGroup[] {
    const groups: NavGroup[] = [
        {
            label: t('Overview'),
            items: [
                {
                    title: t('Dashboard'),
                    href: dashboard(),
                    icon: LayoutGrid,
                    exact: true,
                },
            ],
        },
    ];

    if (user.role === 'super_admin') {
        groups.push({
            label: t('Administration'),
            items: [
                {
                    title: t('Admin overview'),
                    href: adminDashboard(),
                    icon: Gauge,
                    exact: true,
                },
                {
                    title: t('Cards'),
                    href: cardsIndex(),
                    icon: CreditCard,
                    badge: counts?.pendingCards,
                },
                { title: t('Users'), href: adminUsers(), icon: Users },
                {
                    title: t('Companies'),
                    href: adminCompanies(),
                    icon: Building2,
                },
                {
                    title: t('All profiles'),
                    href: adminProfiles(),
                    icon: IdCard,
                },
                {
                    title: t('Site settings'),
                    href: adminSettings(),
                    icon: Settings,
                },
            ],
        });
    }

    if (company !== null) {
        groups.push({
            label: company.name,
            items: [
                { title: t('Team'), href: companyTeam(), icon: Users },
                {
                    title: t('Team bookings'),
                    href: companyBookings(),
                    icon: CalendarRange,
                },
                {
                    title: t('Departments'),
                    href: companyDepartments(),
                    icon: Network,
                },
                {
                    title: t('Company settings'),
                    href: companySettings(),
                    icon: Building2,
                },
            ],
        });
    }

    groups.push(
        {
            label: t('Inbox'),
            items: [
                {
                    title: t('Enquiries'),
                    href: ownerInquiries(),
                    icon: MessageSquare,
                    badge: counts?.inquiries,
                },
                {
                    title: t('Appointments'),
                    href: ownerAppointments(),
                    icon: CalendarDays,
                    badge: counts?.appointments,
                },
                {
                    title: t('Orders'),
                    href: ownerOrders(),
                    icon: ShoppingCart,
                    badge: counts?.orders,
                },
                {
                    title: t('Reviews'),
                    href: ownerReviews(),
                    icon: Star,
                    badge: counts?.reviews,
                },
            ],
        },
        {
            label: t('My card'),
            items: [
                { title: t('Profiles'), href: ownerProfiles(), icon: IdCard },
                { title: t('Shop'), href: ownerShop(), icon: ShoppingBag },
                { title: t('Posts'), href: ownerPosts(), icon: Newspaper },
                { title: t('Polls'), href: ownerPolls(), icon: BarChart3 },
                { title: t('Pages'), href: ownerPages(), icon: FileText },
                { title: t('Groups'), href: ownerGroups(), icon: UsersRound },
                { title: t('Connectors'), href: ownerConnectors(), icon: Plug },
            ],
        },
        {
            label: t('Account'),
            items: [
                ...(user.username
                    ? [
                          {
                              title: t('View my card'),
                              href: `/@${user.username}`,
                              icon: UserRound,
                          },
                      ]
                    : []),
                { title: t('Settings'), href: editProfile(), icon: Settings },
            ],
        },
    );

    return groups;
}

export function AppSidebar() {
    const { auth, navCounts, name, managedCompany } = usePage().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="px-3 pt-3 pb-1">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="hover:bg-transparent hover:text-sidebar-foreground"
                        >
                            <Link href={dashboard()} prefetch>
                                <img
                                    src="/images/tawasul-mark.png"
                                    alt=""
                                    className="size-8 shrink-0 object-contain dark:brightness-0 dark:invert"
                                />
                                <span className="grid flex-1 text-start leading-tight">
                                    <span className="truncate text-sm font-semibold tracking-tight text-sidebar-accent-foreground">
                                        {name}
                                    </span>
                                    <span className="truncate text-xs text-sidebar-muted">
                                        {auth.user.role === 'super_admin'
                                            ? t('Admin console')
                                            : t('Digital card studio')}
                                    </span>
                                </span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="scrollbar-quiet gap-0 pb-2">
                {navGroupsFor(auth.user, navCounts, managedCompany).map(
                    (group) => (
                        <NavMain
                            key={group.label}
                            label={group.label}
                            items={group.items}
                        />
                    ),
                )}
            </SidebarContent>

            <SidebarFooter className="border-t border-sidebar-border p-3">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
