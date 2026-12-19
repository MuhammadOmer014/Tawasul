import { CalendarDays, Package } from 'lucide-react';
import type { ReactNode } from 'react';
import { RowBadge } from '@/components/public/list-row';
import { formatDuration, formatPrice } from '@/lib/money';
import type { PublicOffering } from '@/types/public-profile';

/**
 * What a product or service row shows: picture, name, and its price as a tag.
 */
export default function OfferingRow({
    item,
    trailing,
}: {
    item: PublicOffering;
    trailing: ReactNode;
}) {
    const price = formatPrice(item.price, item.currency);
    const duration = formatDuration(item.durationMinutes);
    const Icon = item.type === 'service' ? CalendarDays : Package;

    return (
        <>
            <RowBadge className="bg-foreground text-background">
                {item.imageUrl ? (
                    <img
                        src={item.imageUrl}
                        alt=""
                        loading="lazy"
                        className="size-full object-cover"
                    />
                ) : (
                    <Icon className="size-5" />
                )}
            </RowBadge>

            {/* The price sits under the name: beside it, it left no room for
                anything but the shortest names on a phone. */}
            <span className="min-w-0 flex-1">
                <span className="line-clamp-2 font-medium">{item.name}</span>
                {(price || duration) && (
                    <span className="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                        {price && (
                            <span className="rounded-full bg-foreground/10 px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                {price}
                            </span>
                        )}
                        {duration}
                    </span>
                )}
            </span>

            {trailing}
        </>
    );
}
