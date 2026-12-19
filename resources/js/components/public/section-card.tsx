import { ArrowRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    title?: string;
    action?: { label: string; onClick: () => void };
    className?: string;
    children: ReactNode;
};

/**
 * A white panel with the small dot-and-label heading used across the profile.
 */
export default function SectionCard({
    title,
    action,
    className,
    children,
}: Props) {
    return (
        <section className={cn('rounded-xl bg-card p-6 shadow-sm', className)}>
            {(title || action) && (
                <div className="mb-4 flex items-center justify-between gap-4">
                    {title && (
                        <h2 className="flex items-center gap-2 font-medium">
                            <span
                                aria-hidden
                                className="size-2 rounded-full bg-muted-foreground/40"
                            />
                            {title}
                        </h2>
                    )}

                    {action && (
                        <button
                            type="button"
                            onClick={action.onClick}
                            className="flex shrink-0 items-center gap-2 rounded-lg border bg-muted/50 px-3 py-2 text-xs font-semibold transition-colors hover:bg-muted focus-visible:ring-3 focus-visible:ring-ring/40 focus-visible:outline-none"
                        >
                            {action.label}
                            <ArrowRight
                                aria-hidden
                                className="size-3.5 text-muted-foreground"
                            />
                        </button>
                    )}
                </div>
            )}

            {children}
        </section>
    );
}
