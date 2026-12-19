import { Link } from '@inertiajs/react';
import { Building2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index as bookings } from '@/routes/company/bookings';
import { index as departments } from '@/routes/company/departments';
import { edit as settings } from '@/routes/company/settings';
import { index as team } from '@/routes/company/team';

type Props = {
    name: string;
    logoUrl?: string | null;
    subtitle?: string;
    active: 'team' | 'bookings' | 'departments' | 'settings';
    action?: ReactNode;
};

/** The company's name and the tabs shared by its screens. */
export default function CompanyHeader({
    name,
    logoUrl,
    subtitle,
    active,
    action,
}: Props) {
    const tabs = [
        { key: 'team', label: t('Team'), href: team() },
        { key: 'bookings', label: t('Team bookings'), href: bookings() },
        { key: 'departments', label: t('Departments'), href: departments() },
        { key: 'settings', label: t('Company settings'), href: settings() },
    ] as const;

    return (
        <div className="grid gap-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex min-w-0 items-center gap-3">
                    <span className="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border bg-muted">
                        {logoUrl ? (
                            <img
                                src={logoUrl}
                                alt=""
                                className="size-full object-cover"
                            />
                        ) : (
                            <Building2
                                className="size-5 text-muted-foreground"
                                aria-hidden
                            />
                        )}
                    </span>
                    <div className="min-w-0">
                        <h1 className="truncate text-2xl font-semibold tracking-tight">
                            {name}
                        </h1>
                        {subtitle && (
                            <p className="text-sm text-muted-foreground">
                                {subtitle}
                            </p>
                        )}
                    </div>
                </div>
                {action}
            </div>

            <nav
                aria-label={t('Company')}
                className="flex gap-1 overflow-x-auto border-b"
            >
                {tabs.map((tab) => (
                    <Link
                        key={tab.key}
                        href={tab.href}
                        aria-current={active === tab.key ? 'page' : undefined}
                        className={cn(
                            '-mb-px border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors',
                            active === tab.key
                                ? 'border-foreground text-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {tab.label}
                    </Link>
                ))}
            </nav>
        </div>
    );
}
