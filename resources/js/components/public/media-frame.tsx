import { ImageIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

type Props = {
    source: string | null;
    alt: string;
    className?: string;
    style?: React.CSSProperties;
    /** `contain` letterboxes rather than cropping, as stories do. */
    fit?: 'cover' | 'contain';
};

/**
 * An image, or the muted placeholder shown until one is uploaded.
 */
export default function MediaFrame({
    source,
    alt,
    className,
    style,
    fit = 'cover',
}: Props) {
    if (source === null) {
        return (
            <div
                style={style}
                className={cn(
                    'flex items-center justify-center bg-muted',
                    className,
                )}
            >
                <ImageIcon
                    className="size-8 text-muted-foreground/40"
                    aria-hidden
                />
                <span className="sr-only">{alt}</span>
            </div>
        );
    }

    return (
        <img
            src={source}
            alt={alt}
            style={style}
            className={cn(
                fit === 'contain' ? 'object-contain' : 'object-cover',
                className,
            )}
        />
    );
}
