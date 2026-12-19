import { router } from '@inertiajs/react';
import { CircleAlert, ShieldCheck } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { Connector } from '@/components/connectors/connector-ui';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { redirect } from '@/routes/owner/connectors/google';

type PopupResult = {
    type: 'tawasul:google';
    provider: string;
    ok: boolean;
    message: string;
};

/**
 * Google's consent screen in a popup. The callback page posts its result
 * back (see resources/views/connectors/google-callback.blade.php) and
 * closes; the page then reloads its props, which also brings the flash
 * message as a toast. If the browser blocks popups, the whole tab goes to
 * Google instead and comes back to Connectors.
 */
export function useGooglePopup(onConnected: () => void) {
    const [waiting, setWaiting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const popup = useRef<Window | null>(null);

    useEffect(() => {
        const finish = (data: Partial<PopupResult> | null) => {
            if (data?.type !== 'tawasul:google') {
                return;
            }

            popup.current = null;
            setWaiting(false);
            setError(data.ok ? null : (data.message ?? t('Not connected.')));
            router.reload({
                onSuccess: () => data.ok && onConnected(),
            });
        };

        const onMessage = (event: MessageEvent) => {
            if (event.origin === window.location.origin) {
                finish(event.data as Partial<PopupResult> | null);
            }
        };

        // Some Google pages cut the popup off from this tab, so the result
        // page also reports through the browser. Both are this site only.
        const channel =
            'BroadcastChannel' in window
                ? new BroadcastChannel('tawasul:google')
                : null;
        const onChannel = (event: MessageEvent) =>
            finish(event.data as Partial<PopupResult> | null);
        const onStorage = (event: StorageEvent) => {
            if (event.key !== 'tawasul:google' || !event.newValue) {
                return;
            }

            try {
                finish(JSON.parse(event.newValue) as Partial<PopupResult>);
            } catch {
                // Not ours to read.
            }

            window.localStorage.removeItem('tawasul:google');
        };

        // Closing the popup by hand ends the wait without a message. A popup
        // cut off from this tab also reads as closed; its result still
        // arrives through the channel above.
        const timer = window.setInterval(() => {
            if (popup.current?.closed) {
                popup.current = null;
                setWaiting(false);
            }
        }, 500);

        window.addEventListener('message', onMessage);
        window.addEventListener('storage', onStorage);
        channel?.addEventListener('message', onChannel);

        return () => {
            window.removeEventListener('message', onMessage);
            window.removeEventListener('storage', onStorage);
            channel?.close();
            window.clearInterval(timer);
        };
    }, [onConnected]);

    const start = useCallback((provider: string, events: string[]) => {
        const url = redirect.url(provider, { query: { events, popup: 1 } });
        const width = 520;
        const height = 680;
        const left = window.screenX + (window.outerWidth - width) / 2;
        const top = window.screenY + (window.outerHeight - height) / 2.5;

        setError(null);

        const opened = window.open(
            url,
            'tawasul-google',
            `popup=yes,width=${width},height=${height},left=${left},top=${top}`,
        );

        if (!opened) {
            window.location.assign(
                redirect.url(provider, { query: { events } }),
            );

            return;
        }

        popup.current = opened;
        opened.focus();
        setWaiting(true);
    }, []);

    const focus = () => popup.current?.focus();

    return { start, waiting, error, focus };
}

/** Google's "G", drawn in the text colour so it stays monochrome. */
export function GoogleMark({ className }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 24 24"
            className={className}
            fill="currentColor"
            aria-hidden
        >
            <path d="M21.35 11.1H12v2.98h5.35c-.23 1.4-1.66 4.1-5.35 4.1-3.22 0-5.85-2.67-5.85-5.96S8.78 6.26 12 6.26c1.83 0 3.06.78 3.76 1.45l2.57-2.47C16.7 3.72 14.56 2.8 12 2.8 6.92 2.8 2.8 6.92 2.8 12s4.12 9.2 9.2 9.2c5.31 0 8.83-3.73 8.83-8.99 0-.6-.07-1.06-.15-1.51Z" />
        </svg>
    );
}

/**
 * What signing in with Google will allow, and the button that opens the
 * popup. Used in the connect wizard for Google apps.
 */
export function GoogleConnectPanel({
    connector,
    waiting,
    error,
    onStart,
    onFocus,
}: {
    connector: Connector;
    waiting: boolean;
    error: string | null;
    onStart: () => void;
    onFocus: () => void;
}) {
    return (
        <div className="rounded-xl border bg-card p-4 shadow-xs">
            <div className="flex items-start gap-3">
                <span className="flex size-9 shrink-0 items-center justify-center rounded-lg border">
                    <GoogleMark className="size-4" />
                </span>
                <div className="min-w-0">
                    <p className="text-sm font-semibold">
                        {t('Sign in with Google')}
                    </p>
                    <p className="mt-0.5 text-[13px] text-muted-foreground">
                        {t(
                            'A Google window opens. Choose your account and allow access. It takes a few seconds.',
                        )}
                    </p>
                </div>
            </div>

            {connector.googleAccess && (
                <p className="mt-3 flex items-start gap-2 rounded-lg bg-muted px-3 py-2 text-[13px]">
                    <ShieldCheck
                        className="mt-0.5 size-4 shrink-0"
                        aria-hidden
                    />
                    <span>
                        <span className="font-medium">
                            {t(':name will be able to:', {
                                name: connector.label,
                            })}
                        </span>{' '}
                        {connector.googleAccess}
                    </span>
                </p>
            )}

            {error && (
                <p
                    role="alert"
                    className="mt-3 flex items-start gap-2 rounded-lg border border-danger/30 bg-danger-soft px-3 py-2 text-[13px] font-medium text-danger"
                >
                    <CircleAlert className="mt-0.5 size-4 shrink-0" />
                    {error}
                </p>
            )}

            {waiting ? (
                <div className="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-dashed border-strong px-3 py-2.5 text-[13px]">
                    <span className="flex items-center gap-2">
                        <Spinner className="size-4" />
                        {t('Waiting for Google… finish in the popup window.')}
                    </span>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={onFocus}
                    >
                        {t('Show window')}
                    </Button>
                </div>
            ) : (
                <Button
                    type="button"
                    size="lg"
                    className="mt-4 w-full"
                    onClick={onStart}
                >
                    <GoogleMark className="size-4" />
                    {connector.isConnected
                        ? t('Reconnect with Google')
                        : t('Continue with Google')}
                </Button>
            )}
            <p className="mt-2 text-center text-[11px] text-muted-foreground">
                {t('You can remove access any time at :url.', {
                    url: 'myaccount.google.com/permissions',
                })}
            </p>
        </div>
    );
}
