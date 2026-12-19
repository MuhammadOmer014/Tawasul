import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type Tab = {
    key: string;
    label: string;
    icon: LucideIcon;
    /** A tab that leaves the page, such as booking, rather than switching. */
    href?: string;
};

type Props = {
    tabs: Tab[];
    active: string;
    onChange: (key: string) => void;
};

/**
 * The floating pill of tabs at the bottom of the public profile.
 *
 * The active tab expands to show its label; the rest stay icon-only.
 */
export default function BottomNav({ tabs, active, onChange }: Props) {
    return (
        <nav
            aria-label={t('Profile sections')}
            className="fixed bottom-6 left-1/2 z-20 -translate-x-1/2"
        >
            <div className="no-scrollbar flex max-w-[95vw] items-center gap-1 overflow-x-auto rounded-full bg-card px-3 py-2.5 shadow-lg ring-1 ring-black/5 dark:ring-white/10">
                {tabs.map((tab) => {
                    const isActive = tab.key === active;

                    if (tab.href) {
                        return (
                            <Link
                                key={tab.key}
                                href={tab.href}
                                className="flex shrink-0 items-center gap-2 rounded-full p-2 text-sm font-medium whitespace-nowrap text-foreground transition-colors hover:text-muted-foreground"
                            >
                                <tab.icon className="size-5" aria-hidden />
                                <span className="sr-only">{t(tab.label)}</span>
                            </Link>
                        );
                    }

                    return (
                        <button
                            key={tab.key}
                            type="button"
                            onClick={() => onChange(tab.key)}
                            aria-current={isActive ? 'page' : undefined}
                            className={cn(
                                'flex shrink-0 items-center gap-2 rounded-full text-sm font-medium whitespace-nowrap transition-colors',
                                isActive
                                    ? 'bg-primary px-4 py-2 text-primary-foreground'
                                    : 'p-2 text-foreground hover:text-muted-foreground',
                            )}
                        >
                            <tab.icon className="size-5" aria-hidden />
                            {isActive ? t(tab.label) : null}
                            {!isActive && (
                                <span className="sr-only">{t(tab.label)}</span>
                            )}
                        </button>
                    );
                })}
            </div>
        </nav>
    );
}
