import { router } from '@inertiajs/react';
import { Monitor, Smartphone, Tablet, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { locale, t } from '@/lib/i18n';
import { destroy, destroyAll } from '@/routes/security/trusted-devices';

export type TrustedDevice = {
    id: number;
    browser: string | null;
    platform: string | null;
    device: 'desktop' | 'phone' | 'tablet';
    ipAddress: string | null;
    isCurrent: boolean;
    lastUsedAt: string | null;
    expiresAt: string;
};

const ICONS = { desktop: Monitor, phone: Smartphone, tablet: Tablet };

function name(device: TrustedDevice): string {
    if (device.browser && device.platform) {
        return t(':browser on :platform', {
            browser: device.browser,
            platform: device.platform,
        });
    }

    return device.browser ?? device.platform ?? t('Unknown device');
}

/**
 * Browsers that skip the two-step code for now, each with a way to make it
 * ask again.
 */
export default function TrustedDevices({
    devices,
}: {
    devices: TrustedDevice[];
}) {
    const [busy, setBusy] = useState<number | 'all' | null>(null);

    if (devices.length === 0) {
        return null;
    }

    const remove = (device: TrustedDevice) => {
        setBusy(device.id);
        router.delete(destroy.url(device.id), {
            preserveScroll: true,
            onFinish: () => setBusy(null),
        });
    };

    const removeAll = () => {
        if (
            !window.confirm(
                t(
                    'Ask for a code again on every trusted device, this one too?',
                ),
            )
        ) {
            return;
        }

        setBusy('all');
        router.delete(destroyAll.url(), {
            preserveScroll: true,
            onFinish: () => setBusy(null),
        });
    };

    return (
        <div className="rounded-xl border">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
                <div>
                    <p className="text-sm font-medium">
                        {t('Trusted devices')}
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {t(
                            'These skip the code when you sign in, until the date shown.',
                        )}
                    </p>
                </div>
                {devices.length > 1 && (
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        disabled={busy !== null}
                        onClick={removeAll}
                    >
                        {t('Remove all')}
                    </Button>
                )}
            </div>
            <ul className="divide-y">
                {devices.map((device) => {
                    const Icon = ICONS[device.device];

                    return (
                        <li
                            key={device.id}
                            className="flex items-center gap-3 px-4 py-3"
                        >
                            <Icon
                                className="size-4 shrink-0 text-muted-foreground"
                                aria-hidden
                            />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">
                                    {name(device)}
                                    {device.isCurrent && (
                                        <span className="ms-2 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                            {t('This device')}
                                        </span>
                                    )}
                                </p>
                                <p className="truncate text-xs text-muted-foreground">
                                    {[
                                        device.ipAddress,
                                        t('Trusted until :date', {
                                            date: new Date(
                                                device.expiresAt,
                                            ).toLocaleDateString(locale(), {
                                                day: 'numeric',
                                                month: 'long',
                                                year: 'numeric',
                                            }),
                                        }),
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => remove(device)}
                                disabled={busy !== null}
                                aria-label={t('Stop trusting :device', {
                                    device: name(device),
                                })}
                                className="shrink-0 rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground disabled:opacity-50"
                            >
                                <Trash2 className="size-4" />
                            </button>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
