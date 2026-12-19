import { ArrowUpRight } from 'lucide-react';
import { listRow, listRowLink } from '@/components/public/list-row';
import OfferingRow from '@/components/public/offering-row';
import SectionCard from '@/components/public/section-card';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PublicOffering } from '@/types/public-profile';

type Props = {
    name: string;
    offerings: PublicOffering[];
    /** Opens the shop, on one item when its row was tapped. */
    onOpen: (id: number | null) => void;
};

/** How many rows the home tab shows; the shop has the rest. */
const PREVIEW = 4;

/**
 * A taste of the shop on the home tab.
 */
export default function ProductsCard({ name, offerings, onOpen }: Props) {
    const hasServices = offerings.some((item) => item.type === 'service');
    const hasProducts = offerings.some((item) => item.type === 'product');

    const [label, title, text] =
        hasServices && hasProducts
            ? [
                  t('Products & services'),
                  t('Explore my products & services'),
                  t('Book a service or order a product from :name.', { name }),
              ]
            : hasServices
              ? [
                    t('Services'),
                    t('Explore my services'),
                    t('Book a service with :name.', { name }),
                ]
              : [
                    t('Products'),
                    t('Explore my products'),
                    t('Order a product from :name.', { name }),
                ];

    return (
        <SectionCard
            title={label}
            action={{ label: t('View all'), onClick: () => onOpen(null) }}
        >
            <p className="text-2xl font-bold tracking-tight text-balance">
                {title}
            </p>
            <p className="mt-1 mb-5 text-sm text-muted-foreground">{text}</p>

            <ul className="space-y-3">
                {offerings.slice(0, PREVIEW).map((item) => (
                    <li key={item.id}>
                        <button
                            type="button"
                            onClick={() => onOpen(item.id)}
                            className={cn(listRow, listRowLink)}
                        >
                            <OfferingRow
                                item={item}
                                trailing={
                                    <ArrowUpRight
                                        aria-hidden
                                        className="size-5 shrink-0 text-muted-foreground"
                                    />
                                }
                            />
                        </button>
                    </li>
                ))}
            </ul>
        </SectionCard>
    );
}
