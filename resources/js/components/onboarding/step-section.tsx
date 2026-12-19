import type { ReactNode } from 'react';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Props = {
    title?: string;
    children: ReactNode;
    className?: string;
};

/**
 * A bordered group of related fields inside a wizard step.
 */
export default function StepSection({ title, children, className }: Props) {
    return (
        <section className={cn('rounded-xl border p-5', className)}>
            {title && (
                <h2 className="mb-4 text-sm font-semibold tracking-tight">
                    {t(title)}
                </h2>
            )}
            {children}
        </section>
    );
}
