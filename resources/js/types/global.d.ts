import type { Auth } from '@/types/auth';

declare module 'react' {
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            managedCompany: { name: string } | null;
            navCounts: {
                inquiries: number;
                appointments: number;
                reviews: number;
                orders: number;
                pendingCards?: number;
            } | null;
            i18n: {
                /** The language this page is in. */
                locale: string;
                /** The language everyone gets until they choose another. */
                siteDefault: string;
                /** What a signed-in person chose themselves; null follows the default. */
                preference: string | null;
                available: { code: string; label: string }[];
            };
            [key: string]: unknown;
        };
    }
}
