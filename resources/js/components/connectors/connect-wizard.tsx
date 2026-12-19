import { Form } from '@inertiajs/react';
import {
    ArrowLeft,
    Check,
    CheckCircle2,
    Lock,
    Send,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';
import { useCallback, useRef, useState } from 'react';
import type {
    Connector,
    ConnectorEvent,
} from '@/components/connectors/connector-ui';
import {
    ConnectorLogo,
    SetupGuide,
} from '@/components/connectors/connector-ui';
import {
    GoogleConnectPanel,
    useGooglePopup,
} from '@/components/connectors/google-connect';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { store, test } from '@/routes/owner/connectors';

type Step = 'choose' | 'setup' | 'done';

/**
 * Connecting a tool in three steps: pick it, paste its address and choose
 * what it hears about, then send a test to see it arrive.
 */
export function ConnectWizard({
    open,
    onOpenChange,
    connectors,
    events,
    initial,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    connectors: Connector[];
    events: ConnectorEvent[];
    /** Skip straight to setting this one up. */
    initial: string | null;
}) {
    const [step, setStep] = useState<Step>(initial ? 'setup' : 'choose');
    const [selected, setSelected] = useState<string | null>(initial);
    const chosen = connectors.find((c) => c.key === selected) ?? null;

    const categories = [...new Set(connectors.map((c) => c.category))];

    // Signing in with Google: the popup reports back, the props reload, and
    // the wizard moves on to the test step.
    const toDone = useCallback(() => setStep('done'), []);
    const google = useGooglePopup(toDone);
    const body = useRef<HTMLDivElement>(null);
    const checkedEvents = () =>
        Array.from(
            body.current?.querySelectorAll<HTMLInputElement>(
                'input[name="events[]"]:checked',
            ) ?? [],
        ).map((input) => input.value);
    const stepIndex = { choose: 0, setup: 1, done: 2 }[step];

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="gap-0 overflow-hidden p-0 sm:max-w-4xl [&>*]:min-w-0">
                <DialogTitle className="sr-only">
                    {t('Connect a tool')}
                </DialogTitle>
                <div className="grid min-w-0 md:grid-cols-[17rem_minmax(0,1fr)]">
                    {/* Side panel: reassurance, and help for the chosen tool. */}
                    <aside className="hidden flex-col gap-6 border-e bg-muted p-6 text-foreground md:flex">
                        <div className="flex items-center gap-2 text-sm font-semibold">
                            <Sparkles className="size-4" />
                            {t('Connectors')}
                        </div>

                        {chosen && step !== 'choose' ? (
                            <div>
                                <ConnectorLogo provider={chosen.key} />
                                <p className="mt-3 font-semibold">
                                    {chosen.label}
                                </p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {chosen.description}
                                </p>
                                <p className="mt-4 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                    {chosen.setup === 'apps_script'
                                        ? t('How this one works')
                                        : t('Setup')}
                                </p>
                                <p className="mt-1 text-sm text-text-secondary">
                                    {chosen.google
                                        ? t(
                                              'Sign in with Google and allow one permission. We never see your Google password, and you can remove access from your Google account at any time.',
                                          )
                                        : chosen.setup === 'apps_script'
                                          ? t(
                                                'You copy a short script into your own Google account and publish it as a web app. It runs as you, so we never see your Google password or data.',
                                            )
                                          : t(
                                                ':name gives you a private address. Paste it here and we post each event to it.',
                                                { name: chosen.label },
                                            )}
                                </p>
                            </div>
                        ) : (
                            <div>
                                <p className="text-lg leading-snug font-semibold">
                                    {t(
                                        'Send your card’s activity where you already work.',
                                    )}
                                </p>
                                <p className="mt-2 text-sm text-muted-foreground">
                                    {t(
                                        'New enquiries, bookings and reviews, the moment they come in.',
                                    )}
                                </p>
                            </div>
                        )}

                        <ul className="mt-auto space-y-3 text-sm text-text-secondary">
                            <li className="flex gap-2.5">
                                <ShieldCheck className="mt-0.5 size-4 shrink-0" />
                                {t(
                                    'You choose exactly which events each tool receives.',
                                )}
                            </li>
                            <li className="flex gap-2.5">
                                <Lock className="mt-0.5 size-4 shrink-0" />
                                {t(
                                    'Addresses and Google access are stored encrypted and never shown in full.',
                                )}
                            </li>
                            <li className="flex gap-2.5">
                                <Send className="mt-0.5 size-4 shrink-0" />
                                {t(
                                    'Send a test any time to check it still works.',
                                )}
                            </li>
                        </ul>
                    </aside>

                    <div className="flex max-h-[88vh] min-h-[34rem] flex-col">
                        <div className="flex items-center gap-1.5 px-6 pt-6">
                            {[0, 1, 2].map((i) => (
                                <span
                                    key={i}
                                    className={cn(
                                        'h-1.5 rounded-full transition-all',
                                        i === stepIndex
                                            ? 'w-6 bg-primary'
                                            : i < stepIndex
                                              ? 'w-1.5 bg-primary/60'
                                              : 'w-1.5 bg-muted-foreground/25',
                                    )}
                                />
                            ))}
                            <span className="ms-2 text-xs text-muted-foreground">
                                {t('Step :current of :total', {
                                    current: stepIndex + 1,
                                    total: 3,
                                })}
                            </span>
                        </div>

                        {step === 'choose' && (
                            <>
                                <div className="min-w-0 flex-1 overflow-y-auto px-6 py-5">
                                    <h2 className="text-2xl font-semibold tracking-tight">
                                        {t('Connect your tools')}
                                    </h2>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {t(
                                            'Choose where your card’s activity should go.',
                                        )}
                                    </p>

                                    {categories.map((category) => (
                                        <div key={category} className="mt-6">
                                            <p className="mb-2.5 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                                {category}
                                            </p>
                                            <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                                                {connectors
                                                    .filter(
                                                        (c) =>
                                                            c.category ===
                                                            category,
                                                    )
                                                    .map((c) => (
                                                        <button
                                                            key={c.key}
                                                            type="button"
                                                            disabled={
                                                                !c.available
                                                            }
                                                            onClick={() =>
                                                                setSelected(
                                                                    c.key,
                                                                )
                                                            }
                                                            aria-pressed={
                                                                selected ===
                                                                c.key
                                                            }
                                                            className={cn(
                                                                'relative flex flex-col items-center gap-2 rounded-xl border bg-card p-4 text-center text-sm font-medium transition-all',
                                                                c.available
                                                                    ? 'hover:-translate-y-0.5 hover:shadow-md'
                                                                    : 'cursor-not-allowed opacity-55',
                                                                selected ===
                                                                    c.key &&
                                                                    'border-foreground bg-accent ring-1 ring-foreground',
                                                            )}
                                                        >
                                                            {selected ===
                                                                c.key && (
                                                                <span className="absolute end-2 top-2 flex size-4 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                                                    <Check className="size-3" />
                                                                </span>
                                                            )}
                                                            <ConnectorLogo
                                                                provider={c.key}
                                                            />
                                                            {c.label}
                                                            {c.isConnected ? (
                                                                <span className="text-[11px] font-normal text-foreground">
                                                                    {t(
                                                                        'Connected',
                                                                    )}
                                                                </span>
                                                            ) : (
                                                                !c.available && (
                                                                    <span className="text-[11px] font-normal text-muted-foreground">
                                                                        {t(
                                                                            'Coming soon',
                                                                        )}
                                                                    </span>
                                                                )
                                                            )}
                                                        </button>
                                                    ))}
                                            </div>
                                        </div>
                                    ))}
                                </div>

                                <footer className="flex items-center justify-between gap-3 border-t px-6 py-4">
                                    <Button
                                        variant="ghost"
                                        onClick={() => onOpenChange(false)}
                                    >
                                        {t('Skip for now')}
                                    </Button>
                                    <Button
                                        disabled={!chosen}
                                        onClick={() => setStep('setup')}
                                    >
                                        {chosen
                                            ? t('Connect :name', {
                                                  name: chosen.label,
                                              })
                                            : t('Choose a tool')}
                                    </Button>
                                </footer>
                            </>
                        )}

                        {step === 'setup' && chosen && (
                            <Form
                                {...store.form(chosen.key)}
                                options={{ preserveScroll: true }}
                                onSuccess={() => setStep('done')}
                                className="flex min-w-0 flex-1 flex-col overflow-hidden"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div
                                            ref={body}
                                            className="min-w-0 flex-1 overflow-y-auto px-6 py-5"
                                        >
                                            <div className="flex items-center gap-3">
                                                <ConnectorLogo
                                                    provider={chosen.key}
                                                    className="md:hidden"
                                                />
                                                <h2 className="text-2xl font-semibold tracking-tight">
                                                    {t('Connect :name', {
                                                        name: chosen.label,
                                                    })}
                                                </h2>
                                            </div>
                                            <p className="mt-1 text-sm text-muted-foreground">
                                                {chosen.google
                                                    ? t(
                                                          'Sign in with Google, choose what to send, and you are done.',
                                                      )
                                                    : chosen.setup ===
                                                        'apps_script'
                                                      ? t(
                                                            'Takes about three minutes. Follow the steps, then paste the web app URL at the bottom.',
                                                        )
                                                      : t(
                                                            'Takes about a minute. Follow the steps, then paste the address at the bottom.',
                                                        )}
                                            </p>

                                            {chosen.google && (
                                                <div className="mt-5">
                                                    <GoogleConnectPanel
                                                        connector={chosen}
                                                        waiting={google.waiting}
                                                        error={google.error}
                                                        onFocus={google.focus}
                                                        onStart={() =>
                                                            google.start(
                                                                chosen.key,
                                                                checkedEvents(),
                                                            )
                                                        }
                                                    />
                                                </div>
                                            )}

                                            <fieldset className="mt-5">
                                                <legend className="mb-2 text-sm font-medium">
                                                    {t('What should we send?')}
                                                </legend>
                                                <div className="grid gap-2">
                                                    {events.map((event) => (
                                                        <label
                                                            key={event.key}
                                                            className="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors has-[:checked]:border-foreground has-[:checked]:bg-accent"
                                                        >
                                                            <input
                                                                type="checkbox"
                                                                name="events[]"
                                                                value={
                                                                    event.key
                                                                }
                                                                defaultChecked={(chosen.isConnected
                                                                    ? chosen.events
                                                                    : chosen.suggested
                                                                ).includes(
                                                                    event.key,
                                                                )}
                                                                className="mt-0.5 size-4 accent-[var(--primary)]"
                                                            />
                                                            <span>
                                                                <span className="block text-sm font-medium">
                                                                    {
                                                                        event.label
                                                                    }
                                                                </span>
                                                                <span className="block text-xs text-muted-foreground">
                                                                    {
                                                                        event.description
                                                                    }
                                                                </span>
                                                            </span>
                                                        </label>
                                                    ))}
                                                </div>
                                                <InputError
                                                    message={errors.events}
                                                />
                                            </fieldset>

                                            {chosen.google ? (
                                                <details className="group mt-5 rounded-xl border">
                                                    <summary className="cursor-pointer list-none px-4 py-3 text-sm font-medium [&::-webkit-details-marker]:hidden">
                                                        {t(
                                                            'Prefer not to sign in? Use a script instead',
                                                        )}
                                                        <span className="ms-1 text-muted-foreground group-open:hidden">
                                                            ›
                                                        </span>
                                                    </summary>
                                                    <div className="border-t px-4 pb-4">
                                                        <div className="mt-5">
                                                            <SetupGuide
                                                                connector={
                                                                    chosen
                                                                }
                                                            />
                                                        </div>

                                                        <div className="mt-6 grid gap-2">
                                                            <Label htmlFor="connector-url">
                                                                {chosen.setup ===
                                                                'apps_script'
                                                                    ? t(
                                                                          'Web app URL',
                                                                      )
                                                                    : t(
                                                                          'Webhook address',
                                                                      )}
                                                            </Label>
                                                            <Input
                                                                id="connector-url"
                                                                name="url"
                                                                type="url"
                                                                required={
                                                                    !chosen.google
                                                                }
                                                                placeholder={
                                                                    chosen.placeholder ??
                                                                    'https://'
                                                                }
                                                                className="font-mono text-xs"
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.url
                                                                }
                                                            />
                                                            {chosen.isConnected && (
                                                                <p className="text-xs text-muted-foreground">
                                                                    {t(
                                                                        'Already connected to :account. Saving replaces it.',
                                                                        {
                                                                            account:
                                                                                chosen.accountLabel ??
                                                                                '',
                                                                        },
                                                                    )}
                                                                </p>
                                                            )}
                                                        </div>

                                                        <Button
                                                            type="submit"
                                                            variant="outline"
                                                            className="mt-4"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            {t(
                                                                'Connect with the web app URL',
                                                            )}
                                                        </Button>
                                                    </div>
                                                </details>
                                            ) : (
                                                <>
                                                    <div className="mt-5">
                                                        <SetupGuide
                                                            connector={chosen}
                                                        />
                                                    </div>

                                                    <div className="mt-6 grid gap-2">
                                                        <Label htmlFor="connector-url">
                                                            {chosen.setup ===
                                                            'apps_script'
                                                                ? t(
                                                                      'Web app URL',
                                                                  )
                                                                : t(
                                                                      'Webhook address',
                                                                  )}
                                                        </Label>
                                                        <Input
                                                            id="connector-url"
                                                            name="url"
                                                            type="url"
                                                            required
                                                            placeholder={
                                                                chosen.placeholder ??
                                                                'https://'
                                                            }
                                                            className="font-mono text-xs"
                                                        />
                                                        <InputError
                                                            message={errors.url}
                                                        />
                                                        {chosen.isConnected && (
                                                            <p className="text-xs text-muted-foreground">
                                                                {t(
                                                                    'Already connected to :account. Saving replaces it.',
                                                                    {
                                                                        account:
                                                                            chosen.accountLabel ??
                                                                            '',
                                                                    },
                                                                )}
                                                            </p>
                                                        )}
                                                    </div>
                                                </>
                                            )}
                                        </div>

                                        <footer className="flex items-center justify-between gap-3 border-t px-6 py-4">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                onClick={() =>
                                                    setStep('choose')
                                                }
                                            >
                                                <ArrowLeft className="size-4" />
                                                {t('Back')}
                                            </Button>
                                            {chosen.google ? (
                                                <Button
                                                    type="button"
                                                    disabled={google.waiting}
                                                    onClick={() =>
                                                        google.start(
                                                            chosen.key,
                                                            checkedEvents(),
                                                        )
                                                    }
                                                >
                                                    {google.waiting && (
                                                        <Spinner className="size-4" />
                                                    )}
                                                    {t('Continue with Google')}
                                                </Button>
                                            ) : (
                                                <Button
                                                    type="submit"
                                                    disabled={processing}
                                                >
                                                    {processing && (
                                                        <Spinner className="size-4" />
                                                    )}
                                                    {t('Connect :name', {
                                                        name: chosen.label,
                                                    })}
                                                </Button>
                                            )}
                                        </footer>
                                    </>
                                )}
                            </Form>
                        )}

                        {step === 'done' && chosen && (
                            <div className="flex flex-1 flex-col items-center justify-center px-6 py-10 text-center">
                                <span className="flex size-16 items-center justify-center rounded-full border-2 border-foreground text-foreground">
                                    <CheckCircle2 className="size-8" />
                                </span>
                                <h2 className="mt-5 text-2xl font-semibold tracking-tight">
                                    {t(':name is connected', {
                                        name: chosen.label,
                                    })}
                                </h2>
                                <p className="mt-1 max-w-sm text-sm text-muted-foreground">
                                    {t(
                                        'Send a test message to make sure it arrives where you expect.',
                                    )}
                                </p>
                                {chosen.receives && (
                                    <p className="mt-3 max-w-md rounded-lg border bg-muted/40 px-3 py-2 text-xs text-text-secondary">
                                        {chosen.receives}
                                    </p>
                                )}
                                {chosen.link && (
                                    <a
                                        href={chosen.link}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="mt-3 text-sm font-medium underline underline-offset-4"
                                    >
                                        {t(
                                            'Open the Tawasul activity spreadsheet',
                                        )}
                                    </a>
                                )}
                                <div className="mt-6 flex gap-2">
                                    <Form
                                        {...test.form(chosen.key)}
                                        options={{ preserveScroll: true }}
                                    >
                                        {({ processing }) => (
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                disabled={processing}
                                            >
                                                {processing ? (
                                                    <Spinner className="size-4" />
                                                ) : (
                                                    <Send className="size-4" />
                                                )}
                                                {t('Send a test message')}
                                            </Button>
                                        )}
                                    </Form>
                                    <Button onClick={() => onOpenChange(false)}>
                                        {t('Done')}
                                    </Button>
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
