import { cn } from '@/lib/utils';

/**
 * The Tawasul wordmark, the original artwork. Size it by height; in dark
 * mode it turns white so it stays readable.
 */
export default function AppWordmark({
    className,
    'aria-label': label = 'Tawasul',
}: {
    className?: string;
    'aria-label'?: string;
}) {
    return (
        <img
            src="/images/tawasul-wordmark.png"
            alt={label}
            className={cn('w-auto object-contain', className)}
        />
    );
}
