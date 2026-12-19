import { CircleAlert } from 'lucide-react';
import type { HTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/**
 * A field's validation message. It carries an icon as well as its colour,
 * so it never rests on colour alone.
 */
export default function InputError({
    message,
    className = '',
    ...props
}: HTMLAttributes<HTMLParagraphElement> & { message?: string }) {
    return message ? (
        <p
            {...props}
            role="alert"
            className={cn(
                'flex items-start gap-1.5 text-[13px] font-medium text-destructive-foreground',
                className,
            )}
        >
            <CircleAlert className="mt-0.5 size-3.5 shrink-0" aria-hidden />
            <span>{message}</span>
        </p>
    ) : null;
}
