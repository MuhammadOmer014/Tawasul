import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * One line of the security page: what it is on the left, the setting in the
 * middle, the action on the right. Stacks on small screens.
 */
export function SecurityRow({
    id,
    title,
    description,
    action,
    children,
    className,
}: {
    id?: string;
    title: string;
    description?: ReactNode;
    action?: ReactNode;
    children?: ReactNode;
    className?: string;
}) {
    return (
        <div
            id={id}
            className={cn(
                'grid scroll-mt-24 gap-4 border-t py-6 md:grid-cols-[minmax(0,15rem)_minmax(0,1fr)_auto] md:gap-8',
                className,
            )}
        >
            <div>
                <h3 className="text-sm font-medium">{title}</h3>
                {description && (
                    <p className="mt-1 text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            <div className="min-w-0">{children}</div>
            {action && <div className="md:justify-self-end">{action}</div>}
        </div>
    );
}

/** A small on/off switch with its label. */
export function Toggle({
    checked,
    onChange,
    disabled,
    label,
}: {
    checked: boolean;
    onChange: (checked: boolean) => void;
    disabled?: boolean;
    label: string;
}) {
    return (
        <label
            className={cn(
                'flex w-fit cursor-pointer items-center gap-3 text-sm font-medium',
                disabled && 'cursor-not-allowed opacity-60',
            )}
        >
            <input
                type="checkbox"
                role="switch"
                checked={checked}
                disabled={disabled}
                onChange={(event) => onChange(event.target.checked)}
                className="peer sr-only"
            />
            <span
                aria-hidden
                className="relative h-5 w-9 shrink-0 rounded-full bg-input transition-colors peer-checked:bg-primary peer-focus-visible:ring-3 peer-focus-visible:ring-ring/40 after:absolute after:start-0.5 after:top-0.5 after:size-4 after:rounded-full after:bg-background after:shadow-sm after:transition-transform peer-checked:after:translate-x-4 rtl:peer-checked:after:-translate-x-4"
            />
            {label}
        </label>
    );
}
