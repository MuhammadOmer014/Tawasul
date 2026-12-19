import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import PageSkeleton from '@/components/page-skeleton';
import { useAdminSurface } from '@/hooks/use-admin-surface';
import { usePageLoading } from '@/hooks/use-page-loading';
import { t } from '@/lib/i18n';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    useAdminSurface();
    // A click on a slow page shows its outline at once, rather than seeming
    // to do nothing until the server answers.
    const loading = usePageLoading();

    return (
        <AppShell variant="sidebar">
            <a
                href="#main-content"
                className="sr-only z-50 rounded-md bg-primary px-3 py-2 text-sm font-medium text-primary-foreground focus:not-sr-only focus:fixed focus:start-3 focus:top-3"
            >
                {t('Skip to content')}
            </a>
            <AppSidebar />
            <AppContent
                variant="sidebar"
                id="main-content"
                className="overflow-x-hidden"
            >
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {loading ? <PageSkeleton /> : children}
            </AppContent>
        </AppShell>
    );
}
