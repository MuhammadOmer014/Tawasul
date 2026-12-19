import { router } from '@inertiajs/react';
import { LogOut, Monitor, Smartphone, Tablet, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { destroy, destroyOthers } from '@/routes/security/sessions';

export type DeviceSession = {
    key: string;
    browser: string | null;
    platform: string | null;
    device: 'desktop' | 'phone' | 'tablet';
    ipAddress: string | null;
    current: boolean;
    lastActive: string;
};

const ICONS = { desktop: Monitor, phone: Smartphone, tablet: Tablet };

/** How many show before "Show all". */
const VISIBLE = 5;

function deviceName(session: DeviceSession): string {
    if (session.browser && session.platform) {
        return t(':browser on :platform', {
            browser: session.browser,
            platform: session.platform,
        });
    }

    return session.browser ?? session.platform ?? t('Unknown device');
}

/**
 * Every browser and device signed in to this account, with a way to sign
 * any of them out.
 */
export default function Devices({ sessions }: { sessions: DeviceSession[] }) {
    const [busy, setBusy] = useState<string | null>(null);
    const [showAll, setShowAll] = useState(false);
    const shown = showAll ? sessions : sessions.slice(0, VISIBLE);
    const others = sessions.filter((session) => !session.current);

    const signOut = (session: DeviceSession) => {
        if (
            !window.confirm(
                t('Sign out of :device?', { device: deviceName(session) }),
            )
        ) {
            return;
        }

        setBusy(session.key);
        router.delete(destroy.url(session.key), {
            preserveScroll: true,
            onFinish: () => setBusy(null),
        });
    };

    const signOutOthers = () => {
        if (
            !window.confirm(
                t(
                    'Sign out of every other browser and device? You stay signed in here.',
                ),
            )
        ) {
            return;
        }

        setBusy('others');
        router.delete(destroyOthers.url(), {
            preserveScroll: true,
            onFinish: () => setBusy(null),
        });
    };

    return (
        <section id="devices" className="scroll-mt-24">
            <div className="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 className="text-sm font-semibold">
                        {t('Browsers and devices')}
                    </h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {t(
                            'These browsers and devices are signed in to your account. Sign out any you do not recognise.',
                        )}
                    </p>
                </div>
                {others.length > 0 && (
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={signOutOthers}
                        disabled={busy !== null}
                    >
                        <LogOut className="size-4" />
                        {t('Sign out all other devices')}
                    </Button>
                )}
            </div>

            {sessions.length === 0 ? (
                <p className="mt-4 rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                    {t('Signed-in devices are not available here.')}
                </p>
            ) : (
                <ul className="mt-4 divide-y border-y">
                    {shown.map((session) => {
                        const Icon = ICONS[session.device];

                        return (
                            <li
                                key={session.key}
                                className="flex items-center gap-3 py-3.5"
                            >
                                <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted">
                                    <Icon
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                </span>
                                <div className="min-w-0 flex-1 sm:grid sm:grid-cols-[minmax(0,1fr)_10rem_9rem] sm:items-center sm:gap-4">
                                    <p className="truncate text-sm font-medium">
                                        {deviceName(session)}
                                    </p>
                                    <p className="truncate text-xs text-muted-foreground sm:text-sm">
                                        {session.ipAddress ?? '—'}
                                    </p>
                                    <p className="text-xs sm:text-sm">
                                        {session.current ? (
                                            <span className="inline-flex items-center gap-1.5 font-medium text-emerald-600 dark:text-emerald-400">
                                                <span className="size-1.5 rounded-full bg-current" />
                                                {t('Current session')}
                                            </span>
                                        ) : (
                                            <span className="text-muted-foreground">
                                                {session.lastActive}
                                            </span>
                                        )}
                                    </p>
                                </div>
                                {session.current ? (
                                    <span className="size-8 shrink-0" />
                                ) : (
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        className="size-8 shrink-0 text-muted-foreground hover:text-destructive"
                                        onClick={() => signOut(session)}
                                        disabled={busy !== null}
                                        aria-label={t('Sign out of :device', {
                                            device: deviceName(session),
                                        })}
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}

            {sessions.length > VISIBLE && (
                <button
                    type="button"
                    onClick={() => setShowAll((all) => !all)}
                    className="mt-3 text-sm font-medium text-muted-foreground hover:text-foreground"
                >
                    {showAll
                        ? t('Show fewer')
                        : t('Show all :count', { count: sessions.length })}
                </button>
            )}
        </section>
    );
}
