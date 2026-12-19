import { Skeleton } from '@/components/ui/skeleton';
import { t } from '@/lib/i18n';

/**
 * Stands in for the next page while it loads, shaped like most of the app's
 * pages: a heading, a row of figures and a few panels.
 */
export default function PageSkeleton() {
    return (
        <div
            role="status"
            aria-live="polite"
            className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8"
        >
            <span className="sr-only">{t('Loading…')}</span>

            <div className="flex items-start justify-between gap-4">
                <div className="space-y-2">
                    <Skeleton className="h-7 w-48" />
                    <Skeleton className="h-4 w-72 max-w-[60vw]" />
                </div>
                <Skeleton className="h-9 w-32 rounded-lg" />
            </div>

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {Array.from({ length: 4 }, (_, index) => (
                    <div
                        key={index}
                        className="space-y-3 rounded-xl border bg-card p-5"
                    >
                        <Skeleton className="h-4 w-24" />
                        <Skeleton className="h-7 w-16" />
                        <Skeleton className="h-3 w-32" />
                    </div>
                ))}
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                {Array.from({ length: 2 }, (_, panel) => (
                    <div key={panel} className="rounded-xl border bg-card">
                        <div className="border-b px-5 py-4">
                            <Skeleton className="h-5 w-40" />
                        </div>
                        <div className="divide-y">
                            {Array.from({ length: 4 }, (_, row) => (
                                <div
                                    key={row}
                                    className="flex items-center gap-3 px-5 py-3"
                                >
                                    <Skeleton className="size-10 shrink-0 rounded-full" />
                                    <div className="flex-1 space-y-2">
                                        <Skeleton className="h-4 w-1/2" />
                                        <Skeleton className="h-3 w-1/3" />
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}
