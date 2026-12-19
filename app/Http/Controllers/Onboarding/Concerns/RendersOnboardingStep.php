<?php

namespace App\Http\Controllers\Onboarding\Concerns;

use App\Enums\OnboardingStep;
use App\Onboarding\OnboardingSession;
use Inertia\Inertia;
use Inertia\Response;

trait RendersOnboardingStep
{
    /**
     * Render an onboarding page with the shared stepper state attached.
     *
     * @param  array<string, mixed>  $props
     */
    protected function renderStep(OnboardingSession $onboarding, OnboardingStep $step, string $page, array $props = []): Response
    {
        return Inertia::render($page, [
            ...$props,
            'stepper' => $this->stepper($onboarding, $step),
        ]);
    }

    /**
     * Build the progress data the stepper component renders.
     *
     * @return array{
     *     current: string,
     *     position: int,
     *     total: int,
     *     previousUrl: string|null,
     *     steps: array<int, array{key: string, label: string, status: string}>
     * }
     */
    protected function stepper(OnboardingSession $onboarding, OnboardingStep $step): array
    {
        $accountType = $onboarding->accountType();
        $reached = $onboarding->step();

        // The final "completed" marker is a destination, not a step to show.
        $visible = array_values(array_filter(
            OnboardingStep::sequenceFor($accountType),
            fn (OnboardingStep $item): bool => $item !== OnboardingStep::Completed,
        ));

        $index = array_search($step, $visible, true);
        $previous = $index === false || $index === 0 ? null : $visible[$index - 1];

        // Going back past account creation would mean un-creating the account,
        // so the first step after it has no way back.
        if ($previous === OnboardingStep::Account && ! $onboarding->isGuest()) {
            $previous = null;
        }

        return [
            'current' => $step->value,
            'position' => $index === false ? 1 : $index + 1,
            'total' => count($visible),
            'previousUrl' => $previous === null ? null : route($previous->route()),
            'steps' => array_map(
                fn (OnboardingStep $item): array => [
                    'key' => $item->value,
                    'label' => $item->label(),
                    'status' => match (true) {
                        $item === $step => 'current',
                        $item->reachedBy($reached, $accountType) => 'complete',
                        default => 'upcoming',
                    },
                ],
                $visible,
            ),
        ];
    }
}
