import { Link, usePage } from '@inertiajs/react';
import AppWordmark from '@/components/app-wordmark';
import { t } from '@/lib/i18n';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <div className="relative grid h-dvh flex-col items-center justify-center px-8 sm:px-0 lg:max-w-none lg:grid-cols-2 lg:px-0">
            <div className="relative hidden h-full flex-col bg-muted p-10 text-white lg:flex dark:border-e">
                <div className="absolute inset-0 bg-zinc-900" />
                <Link
                    href={home()}
                    className="relative z-20 flex items-center text-lg font-medium"
                >
                    <AppWordmark
                        aria-label={name}
                        className="h-9 brightness-0 invert"
                    />
                </Link>
            </div>
            <div className="w-full lg:p-8">
                <div className="mx-auto flex w-full flex-col justify-center space-y-6 sm:w-[350px]">
                    <Link
                        href={home()}
                        className="relative z-20 flex items-center justify-center lg:hidden"
                    >
                        <AppWordmark className="h-10 sm:h-12 dark:brightness-0 dark:invert" />
                    </Link>
                    <div className="flex flex-col items-start gap-2 text-start sm:items-center sm:text-center">
                        <h1 className="text-xl font-medium">
                            {title && t(title)}
                        </h1>
                        <p className="text-sm text-balance text-muted-foreground">
                            {description && t(description)}
                        </p>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
