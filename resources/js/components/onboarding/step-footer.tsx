import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { t } from '@/lib/i18n';
import type { OnboardingStepper } from '@/types';

type Props = {
    /** The primary action, normally the step's submit button. */
    children: ReactNode;
};

/**
 * The footer row of a wizard step: back on the left, the primary action on the
 * right. The back target comes from the stepper the controller shares, so the
 * first step renders it inert rather than hiding it and shifting the layout.
 */
export default function StepFooter({ children }: Props) {
    const { props } = usePage();
    const previousUrl = (props.stepper as OnboardingStepper | undefined)
        ?.previousUrl;

    return (
        <div className="mt-8 flex items-center justify-between gap-4">
            {previousUrl ? (
                <Link
                    href={previousUrl}
                    className="rounded-md px-1 py-1 text-sm text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring/40 focus-visible:outline-none"
                >
                    {t('Previous')}
                </Link>
            ) : (
                <span
                    aria-hidden
                    className="px-1 py-1 text-sm text-muted-foreground/40"
                >
                    {t('Previous')}
                </span>
            )}

            {children}
        </div>
    );
}
