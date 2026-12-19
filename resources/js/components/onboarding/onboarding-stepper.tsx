import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { OnboardingStepItem } from '@/types';

type Props = {
    steps: OnboardingStepItem[];
    position: number;
    total: number;
};

/**
 * Progress shown at the top of the wizard: a widened pill for the step you are
 * on, small dots for the rest. The label lives in the screen-reader text so the
 * visual stays quiet at every step count.
 */
export default function OnboardingStepper({ steps, position, total }: Props) {
    return (
        <div className="flex flex-col items-center">
            <p className="sr-only" role="status">
                {t('Step :position of :total: :label', {
                    position,
                    total,
                    label: steps[position - 1]?.label ?? '',
                })}
            </p>

            <ol className="flex items-center gap-2" aria-hidden>
                {steps.map((step) => (
                    <li key={step.key}>
                        <span
                            className={cn(
                                'block h-1.5 rounded-full transition-all duration-300',
                                step.status === 'current'
                                    ? 'w-7 bg-foreground'
                                    : 'w-1.5',
                                step.status === 'complete' &&
                                    'bg-foreground/35',
                                step.status === 'upcoming' &&
                                    'bg-muted-foreground/25',
                            )}
                        />
                    </li>
                ))}
            </ol>
        </div>
    );
}
