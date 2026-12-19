import { Link, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { CommandMenu } from '@/components/command-menu';
import { ThemeToggle } from '@/components/theme-toggle';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { t } from '@/lib/i18n';
import { index as ownerInquiries } from '@/routes/owner/inquiries';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

/**
 * The bar across the top of every signed-in screen: where you are, search,
 * notifications, theme and your account. Sticky, with a light backdrop blur
 * so content scrolls under it without the bar losing its edge.
 */
export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { auth, navCounts } = usePage().props;
    const getInitials = useInitials();
    const unread = navCounts?.inquiries ?? 0;

    return (
        <header className="sticky top-0 z-20 flex h-14 shrink-0 items-center gap-2 border-b bg-background/80 px-3 backdrop-blur-md sm:gap-3 md:px-6 lg:px-10">
            <SidebarTrigger
                className="-ms-1 size-8"
                aria-label={t('Toggle sidebar')}
            />
            <Separator orientation="vertical" className="h-4!" />
            <div className="hidden min-w-0 md:block">
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            <div className="ms-auto flex items-center gap-1">
                <CommandMenu />
                <Button
                    variant="ghost"
                    size="icon"
                    className="relative ms-1"
                    asChild
                >
                    <Link
                        href={ownerInquiries()}
                        aria-label={
                            unread === 0
                                ? t('Notifications')
                                : unread === 1
                                  ? t('Notifications: :count unread enquiry', {
                                        count: unread,
                                    })
                                  : t(
                                        'Notifications: :count unread enquiries',
                                        {
                                            count: unread,
                                        },
                                    )
                        }
                    >
                        <Bell className="size-[18px]" strokeWidth={1.75} />
                        {unread > 0 && (
                            <span
                                className="absolute end-2 top-2 size-2 rounded-full bg-foreground ring-2 ring-background"
                                aria-hidden
                            />
                        )}
                    </Link>
                </Button>
                <ThemeToggle />

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <button
                            type="button"
                            className="ms-1.5 rounded-full"
                            aria-label={t('Account menu')}
                        >
                            <Avatar className="size-8 ring-1 ring-border transition-shadow hover:ring-strong">
                                <AvatarImage
                                    src={auth.user.avatar}
                                    alt={auth.user.name}
                                />
                                <AvatarFallback className="bg-muted text-xs font-semibold text-foreground">
                                    {getInitials(auth.user.name)}
                                </AvatarFallback>
                            </Avatar>
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-60">
                        <UserMenuContent user={auth.user} />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </header>
    );
}
