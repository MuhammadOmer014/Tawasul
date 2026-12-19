import { cn } from '@/lib/utils';

/**
 * The Tawasul calligraphic wordmark.
 *
 * Ships as an asset rather than inline SVG because the lockup is custom
 * lettering. Drop the artwork at `public/images/tawasul-logo.png`.
 */
export default function BrandWordmark({ className }: { className?: string }) {
    return (
        <img
            src="/images/tawasul-logo.png"
            alt="Tawasul"
            className={cn('h-auto w-full object-contain', className)}
        />
    );
}
