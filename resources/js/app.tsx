import { createInertiaApp, router } from '@inertiajs/react';
import { DirectionProvider } from '@radix-ui/react-direction';
import { MotionConfig } from 'motion/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import OnboardingLayout from '@/layouts/onboarding-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { direction, loadLocale, localeCode, t } from '@/lib/i18n';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// The page arrives in the language the server chose (see SetLocale), and its
// translations are fetched before anything is drawn in it.
loadLocale(document.documentElement.lang || 'en').then(() =>
    createInertiaApp({
        // Pages may pass their title in English through layout props; translating
        // here as well is harmless for one already translated.
        title: (title) => (title ? `${t(title)} - ${appName}` : appName),
        layout: (name) => {
            // Sign in and sign up bring their own full-page chrome, so the shared
            // auth shell would give them a second logo and a second card.
            const bare = [
                'welcome',
                'auth/login',
                'auth/register',
                'activation/show',
                'activation/claimed',
            ];

            switch (true) {
                case bare.includes(name):
                case name.startsWith('public/'):
                    return null;
                case name.startsWith('auth/'):
                    return AuthLayout;
                case name.startsWith('onboarding/'):
                    return OnboardingLayout;
                case name.startsWith('settings/'):
                    return [AppLayout, SettingsLayout];
                default:
                    return AppLayout;
            }
        },
        strictMode: true,
        withApp(app) {
            return (
                // Every animation follows the visitor's reduced-motion setting.
                <MotionConfig reducedMotion="user">
                    {/* Menus, popovers and keyboard arrows follow the page's
                        reading direction (mirrored for Arabic). */}
                    <DirectionProvider dir={direction()}>
                        <TooltipProvider delayDuration={0}>
                            {app}
                            <Toaster
                                dir={direction()}
                                position={
                                    direction() === 'rtl'
                                        ? 'bottom-left'
                                        : 'bottom-right'
                                }
                            />
                        </TooltipProvider>
                    </DirectionProvider>
                </MotionConfig>
            );
        },
        progress: {
            color: '#4B5563',
            // Show the bar at once, so a click always visibly does something.
            delay: 0,
        },
    }),
);

// Signing in, or choosing another language, can land on a page in a language
// other than the one loaded. Starting over in it is simpler than redrawing
// every memoised piece of the app in place.
//
// Both events are needed: "navigate" covers back and forward, but stays silent
// when a visit ends on the page it began on, as choosing a language does.
function reloadInNewLanguage(next: string | undefined): void {
    if (next && next !== localeCode()) {
        window.location.reload();
    }
}

router.on('navigate', (event) =>
    reloadInNewLanguage(event.detail.page.props.i18n?.locale),
);
router.on('success', (event) =>
    reloadInNewLanguage(event.detail.page.props.i18n?.locale),
);

// This will set light / dark mode on load...
initializeTheme();
