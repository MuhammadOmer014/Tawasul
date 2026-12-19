export type OnboardingStepStatus = 'complete' | 'current' | 'upcoming';

export type OnboardingStepItem = {
    key: string;
    label: string;
    status: OnboardingStepStatus;
};

export type OnboardingStepper = {
    current: string;
    position: number;
    total: number;
    previousUrl: string | null;
    steps: OnboardingStepItem[];
};

export type AccountTypeOption = {
    value: string;
    label: string;
    description: string;
    icon: string;
};

export type OnboardingPageProps = {
    stepper: OnboardingStepper;
};
