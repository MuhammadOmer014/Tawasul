import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AppWordmark from '@/components/app-wordmark';
import OnboardingStepper from '@/components/onboarding/onboarding-stepper';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { login, logout } from '@/routes';
import type { OnboardingStepper as Stepper } from '@/types';

export default function OnboardingLayout({
    children,
    title,
    description,
    width = 'default',
}: {
    children: ReactNode;
    title?: string;
    description?: string;
    /** `wide` gives multi-column steps room to breathe. */
    width?: 'default' | 'wide';
}) {
    const { props } = usePage();
    const stepper = props.stepper as Stepper | undefined;

    return (
        <div className="relative flex min-h-svh flex-col">
            <header className="flex items-center justify-between px-5 py-5 sm:px-8">
                <AppWordmark
                    aria-label={props.name}
                    className="h-7 dark:brightness-0 dark:invert"
                />

                {props.auth.user ? (
                    <Link
                        href={logout()}
                        as="button"
                        className="rounded-md px-2 py-1 text-sm text-muted-foreground underline-offset-4 transition-colors hover:text-foreground hover:underline focus-visible:ring-3 focus-visible:ring-ring/40 focus-visible:outline-none"
                    >
                        {t('Log out')}
                    </Link>
                ) : (
                    <Link
                        href={login()}
                        className="rounded-md px-2 py-1 text-sm text-muted-foreground underline-offset-4 transition-colors hover:text-foreground hover:underline focus-visible:ring-3 focus-visible:ring-ring/40 focus-visible:outline-none"
                    >
                        {t('Already have an account? Log in')}
                    </Link>
                )}
            </header>

            <main className="flex flex-1 items-center justify-center px-4 pb-12 sm:px-6">
                <div
                    className={cn(
                        'w-full rounded-2xl bg-card p-6 shadow-[0_18px_50px_-12px_rgb(0_0_0/0.18)] ring-1 ring-black/5 sm:p-10 md:p-12 dark:ring-white/10',
                        width === 'wide' ? 'max-w-4xl' : 'max-w-2xl',
                    )}
                >
                    {stepper && (
                        <div className="mb-10">
                            <OnboardingStepper
                                steps={stepper.steps}
                                position={stepper.position}
                                total={stepper.total}
                            />
                        </div>
                    )}

                    {(title || description) && (
                        <header className="mb-10 text-center">
                            {title && (
                                <h1 className="text-xl font-bold tracking-tight text-balance sm:text-2xl md:text-3xl">
                                    {t(title)}
                                </h1>
                            )}
                            {description && (
                                <p className="mx-auto mt-3 max-w-lg text-sm text-pretty text-muted-foreground sm:text-base">
                                    {t(description)}
                                </p>
                            )}
                        </header>
                    )}

                    {children}
                </div>
            </main>
        </div>
    );
}
