import { Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import { t } from '@/lib/i18n';

type Props = {
    title: string;
    back: string;
    /** Ringed chevron marks the top of a section rather than a step within it. */
    ringed?: boolean;
};

/**
 * The title bar on the pages that hang off the profile.
 */
export default function PageHeader({ title, back, ringed }: Props) {
    return (
        <header className="mb-6 flex items-center gap-3 border-b pb-4">
            <Link
                href={back}
                aria-label={t('Back')}
                className={
                    ringed
                        ? 'flex size-9 shrink-0 items-center justify-center rounded-full border transition-colors hover:bg-accent'
                        : 'shrink-0 text-muted-foreground transition-colors hover:text-foreground'
                }
            >
                <ChevronLeft className="size-5" />
            </Link>

            <h1 className="text-xl font-bold">{title}</h1>
        </header>
    );
}
