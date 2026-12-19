import { Form, router } from '@inertiajs/react';
import {
    AlertTriangle,
    BookOpen,
    CheckCircle2,
    ClipboardPaste,
    Clock,
    Code2,
    HelpCircle,
    MoreVertical,
    MousePointerClick,
    Pencil,
    Plug,
    Plus,
    Search,
    Send,
    ShieldCheck,
    ToggleRight,
    Unplug,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import {
    AdminPage,
    EmptyState,
    PageHeader,
    StatusBadge,
} from '@/components/admin/admin-ui';
import { ConnectWizard } from '@/components/connectors/connect-wizard';
import type {
    Connector,
    ConnectorEvent,
} from '@/components/connectors/connector-ui';
import {
    ConnectorLogo,
    SetupGuide,
    Toggle,
} from '@/components/connectors/connector-ui';
import { GoogleMark } from '@/components/connectors/google-connect';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { destroy, index, test, update } from '@/routes/owner/connectors';

type Props = {
    connectors: Connector[];
    events: ConnectorEvent[];
};

const howItWorks: { icon: LucideIcon; title: string; text: string }[] = [
    {
        icon: MousePointerClick,
        title: 'Pick a tool',
        text: 'Gmail, Calendar, Sheets, Slack, Zapier… Open its guide to see exactly what it will do.',
    },
    {
        icon: ClipboardPaste,
        title: 'Paste one address',
        text: 'The tool gives you a private link, or for Google apps you publish our ready-made script. Paste the link here.',
    },
    {
        icon: ToggleRight,
        title: 'Choose events and test',
        text: 'Switch enquiries, bookings and reviews on or off, then send a test to see it arrive.',
    },
];

const faqs: { q: string; a: string }[] = [
    {
        q: 'Why do Google apps use a script instead of “Sign in with Google”?',
        a: 'The script runs inside your own Google account, as you. It can reach Gmail, Calendar, Sheets and the rest without you handing us your Google login, and without waiting for Google to review an app. You can read every line before you paste it.',
    },
    {
        q: 'Is it safe to set “Who has access” to Anyone?',
        a: '“Anyone” only means the web app URL can be called without signing in, which is how we deliver to it. The URL is long and random; we store it encrypted and only ever show its last few characters. Treat it like a password: if it leaks, disconnect and deploy a new one.',
    },
    {
        q: 'The test says Google did not run the script. What now?',
        a: 'Almost always one of three things: the address ends in /dev instead of /exec, access is not set to Anyone, or the script was edited without deploying a new version. Open the Troubleshooting list in that tool’s guide.',
    },
    {
        q: 'Can I connect more than one tool?',
        a: 'Yes, as many as you like. Each one has its own switches, so Slack can hear about everything while Calendar only gets bookings.',
    },
    {
        q: 'What exactly is sent?',
        a: 'Only what the visitor submitted: their name, email, phone, message or review, and the booking time, plus your profile’s name and link. Nothing else from your account is shared.',
    },
    {
        q: 'Do I lose anything if a tool is down?',
        a: 'No. Everything is still saved in your inbox here. The card shows “Needs attention” with the error, and Retry sends a fresh test once it is fixed.',
    },
];

const categoryBlurb: Record<string, string> = {
    'Google Workspace':
        'Runs from a small script in your own Google account. Copy, deploy, paste the link.',
    Messaging: 'A message in your team’s channel for every event.',
    Automation: 'Feed your card’s activity into any workflow.',
};

export default function Connectors({ connectors, events }: Props) {
    const [wizard, setWizard] = useState<{
        open: boolean;
        initial: string | null;
        key: number;
    }>({ open: false, initial: null, key: 0 });
    const [guide, setGuide] = useState<Connector | null>(null);
    const [query, setQuery] = useState('');

    const openWizard = (initial: string | null = null) => {
        setGuide(null);
        setWizard((w) => ({ open: true, initial, key: w.key + 1 }));
    };

    const q = query.trim().toLowerCase();
    const connected = connectors.filter((c) => c.isConnected);
    const comingSoon = connectors.filter((c) => !c.available);
    const available = connectors.filter(
        (c) =>
            c.available &&
            !c.isConnected &&
            (q === '' ||
                `${c.label} ${c.description} ${c.category}`
                    .toLowerCase()
                    .includes(q)),
    );
    const groups = [...new Set(available.map((c) => c.category))].map(
        (category) => ({
            category,
            items: available.filter((c) => c.category === category),
        }),
    );

    return (
        <AdminPage title={t('Connectors')}>
            <PageHeader
                icon={Plug}
                title={t('Connect your tools')}
                description={t(
                    'Send new enquiries, bookings and reviews to Google Workspace, chat apps and automations, the moment they happen.',
                )}
                actions={
                    <Button onClick={() => openWizard()}>
                        <Plus className="size-4" />
                        {t('Connect new tool')}
                    </Button>
                }
            />

            <section aria-labelledby="how-it-works">
                <h2 id="how-it-works" className="sr-only">
                    {t('How connectors work')}
                </h2>
                <ol className="grid gap-3 md:grid-cols-3">
                    {howItWorks.map((item, i) => (
                        <li
                            key={item.title}
                            className="flex gap-3 rounded-xl border bg-card p-4 shadow-xs"
                        >
                            <span className="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-card text-foreground">
                                <item.icon className="size-4.5" />
                            </span>
                            <div>
                                <p className="text-sm font-semibold">
                                    <span className="me-1.5 text-muted-foreground tabular-nums">
                                        {i + 1}.
                                    </span>
                                    {t(item.title)}
                                </p>
                                <p className="mt-0.5 text-xs leading-relaxed text-muted-foreground">
                                    {t(item.text)}
                                </p>
                            </div>
                        </li>
                    ))}
                </ol>
            </section>

            <div className="flex items-start gap-3 rounded-xl border bg-muted px-4 py-3 text-sm">
                <ShieldCheck className="mt-0.5 size-4 shrink-0 text-foreground" />
                <p>
                    <span className="font-semibold">
                        {t('You stay in control.')}
                    </span>{' '}
                    <span className="text-text-secondary">
                        {t(
                            'Choose exactly which events each tool receives, switch any of them off without disconnecting, and see when each one last delivered.',
                        )}
                    </span>
                </p>
            </div>

            {connected.length > 0 && (
                <Section
                    title={t('Connected')}
                    description={
                        connected.length === 1
                            ? t(':count tool receiving your card’s activity', {
                                  count: 1,
                              })
                            : t(':count tools receiving your card’s activity', {
                                  count: connected.length,
                              })
                    }
                >
                    {connected.map((connector) => (
                        <ConnectedCard
                            key={connector.key}
                            connector={connector}
                            events={events}
                            onEdit={() => openWizard(connector.key)}
                            onGuide={() => setGuide(connector)}
                        />
                    ))}
                </Section>
            )}

            <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 className="text-base font-semibold">
                        {connected.length > 0
                            ? t('Add more tools')
                            : t('Choose a tool')}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'Every tool below works today. Open its guide for step-by-step setup.',
                        )}
                    </p>
                </div>
                <div className="relative w-full sm:w-72">
                    <Search className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        type="search"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder={t('Search tools')}
                        aria-label={t('Search tools')}
                        className="bg-card ps-9"
                    />
                </div>
            </div>

            {groups.length === 0 ? (
                <div className="rounded-xl border bg-card">
                    <EmptyState
                        icon={Search}
                        title={
                            q
                                ? t('No tool matches “:query”', { query })
                                : t('Everything is connected')
                        }
                        description={
                            q
                                ? t(
                                      'Try another name, or use a plain Webhook, Zapier or Make to reach thousands of other apps.',
                                  )
                                : t(
                                      'Every available tool is already connected.',
                                  )
                        }
                    />
                </div>
            ) : (
                groups.map((group) => (
                    <Section
                        key={group.category}
                        title={t(group.category)}
                        description={
                            categoryBlurb[group.category]
                                ? t(categoryBlurb[group.category])
                                : undefined
                        }
                    >
                        {group.items.map((connector) => (
                            <AvailableCard
                                key={connector.key}
                                connector={connector}
                                onConnect={() => openWizard(connector.key)}
                                onGuide={() => setGuide(connector)}
                            />
                        ))}
                    </Section>
                ))
            )}

            {comingSoon.length > 0 && (
                <Section
                    title={t('Coming soon')}
                    description={t(
                        'These need a sign-in with the provider, which is still being built.',
                    )}
                >
                    {comingSoon.map((connector) => (
                        <article
                            key={connector.key}
                            className="flex flex-col rounded-xl border border-dashed bg-muted/30 p-5"
                        >
                            <CardHead connector={connector} muted>
                                <StatusBadge tone="neutral">
                                    {t('Coming soon')}
                                </StatusBadge>
                            </CardHead>
                            <p className="mt-3 text-sm text-muted-foreground">
                                {connector.description}
                            </p>
                        </article>
                    ))}
                </Section>
            )}

            <section
                aria-labelledby="connector-faq"
                className="rounded-xl border bg-card shadow-xs"
            >
                <header className="flex items-center gap-2 border-b px-5 py-4">
                    <HelpCircle className="size-4 text-foreground" />
                    <h2 id="connector-faq" className="text-sm font-semibold">
                        {t('Questions')}
                    </h2>
                </header>
                <div className="divide-y">
                    {faqs.map((faq) => (
                        <details key={faq.q} className="group px-5 py-3.5">
                            <summary className="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                                {t(faq.q)}
                                <Plus className="size-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-45" />
                            </summary>
                            <p className="mt-2 max-w-3xl text-sm leading-relaxed text-muted-foreground">
                                {t(faq.a)}
                            </p>
                        </details>
                    ))}
                </div>
            </section>

            <GuideDialog
                connector={guide}
                onClose={() => setGuide(null)}
                onConnect={(key) => openWizard(key)}
            />

            <ConnectWizard
                key={wizard.key}
                open={wizard.open}
                onOpenChange={(open) => setWizard((w) => ({ ...w, open }))}
                connectors={connectors}
                events={events}
                initial={wizard.initial}
            />
        </AdminPage>
    );
}

function SetupChip({ connector }: { connector: Connector }) {
    const script = connector.setup === 'apps_script';

    if (connector.google) {
        return (
            <span className="inline-flex items-center gap-1.5 rounded-md border bg-muted/50 px-2 py-0.5 text-[11px] whitespace-nowrap text-muted-foreground">
                <GoogleMark className="size-3" />
                {t('Sign in · ~30 sec')}
            </span>
        );
    }

    return (
        <span className="inline-flex items-center gap-1.5 rounded-md border bg-muted/50 px-2 py-0.5 text-[11px] whitespace-nowrap text-muted-foreground">
            {script ? (
                <Code2 className="size-3" />
            ) : (
                <ClipboardPaste className="size-3" />
            )}
            {script ? t('Apps Script · ~3 min') : t('Paste a link · ~1 min')}
        </span>
    );
}

function AvailableCard({
    connector,
    onConnect,
    onGuide,
}: {
    connector: Connector;
    onConnect: () => void;
    onGuide: () => void;
}) {
    return (
        <article className="flex flex-col rounded-xl border bg-card p-5 shadow-xs transition-[border-color,box-shadow,transform] duration-200 hover:-translate-y-px hover:border-primary/40 hover:shadow-md">
            <CardHead connector={connector}>
                <SetupChip connector={connector} />
            </CardHead>
            <p className="mt-3 flex-1 text-sm text-muted-foreground">
                {connector.description}
            </p>
            <div className="mt-4 flex gap-2">
                <Button variant="outline" className="flex-1" onClick={onGuide}>
                    <BookOpen className="size-4" />
                    {t('Guide')}
                </Button>
                <Button className="flex-1" onClick={onConnect}>
                    <Plug className="size-4" />
                    {t('Connect')}
                </Button>
            </div>
        </article>
    );
}

function GuideDialog({
    connector,
    onClose,
    onConnect,
}: {
    connector: Connector | null;
    onClose: () => void;
    onConnect: (key: string) => void;
}) {
    return (
        <Dialog
            open={connector !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="max-h-[88vh] gap-0 overflow-hidden p-0 sm:max-w-2xl [&>*]:min-w-0">
                {connector && (
                    <div className="flex max-h-[88vh] min-w-0 flex-col">
                        <div className="flex items-center gap-3 border-b px-6 py-5 pe-12">
                            <ConnectorLogo provider={connector.key} />
                            <div className="min-w-0">
                                <DialogTitle className="text-lg">
                                    {t('Set up :name', {
                                        name: connector.label,
                                    })}
                                </DialogTitle>
                                <DialogDescription>
                                    {connector.description}
                                </DialogDescription>
                            </div>
                        </div>
                        <div className="min-w-0 flex-1 overflow-y-auto px-6 py-5">
                            <SetupGuide connector={connector} />
                        </div>
                        <footer className="flex items-center justify-between gap-3 border-t px-6 py-4">
                            <SetupChip connector={connector} />
                            <Button onClick={() => onConnect(connector.key)}>
                                <Plug className="size-4" />
                                {connector.isConnected
                                    ? connector.connectedVia === 'google'
                                        ? t('Reconnect')
                                        : t('Change address')
                                    : t('Connect :name', {
                                          name: connector.label,
                                      })}
                            </Button>
                        </footer>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}

function ConnectedCard({
    connector,
    events,
    onEdit,
    onGuide,
}: {
    connector: Connector;
    events: ConnectorEvent[];
    onEdit: () => void;
    onGuide: () => void;
}) {
    const setEvent = (event: string, on: boolean) =>
        router.patch(
            update.url(connector.key),
            {
                events: on
                    ? [...connector.events, event]
                    : connector.events.filter((e) => e !== event),
            },
            { preserveScroll: true },
        );

    return (
        <article className="flex flex-col rounded-xl border bg-card p-5 shadow-xs">
            <CardHead connector={connector}>
                <StatusBadge tone={connector.lastError ? 'warning' : 'success'}>
                    {connector.lastError
                        ? t('Needs attention')
                        : t('Connected')}
                </StatusBadge>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            aria-label={t(':name options', {
                                name: connector.label,
                            })}
                        >
                            <MoreVertical className="size-4" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-52">
                        <DropdownMenuItem
                            onSelect={() =>
                                router.post(
                                    test.url(connector.key),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <Send className="size-4" />
                            {t('Send test message')}
                        </DropdownMenuItem>
                        <DropdownMenuItem onSelect={onGuide}>
                            <BookOpen className="size-4" />
                            {t('Setup guide')}
                        </DropdownMenuItem>
                        <DropdownMenuItem onSelect={onEdit}>
                            <Pencil className="size-4" />
                            {connector.connectedVia === 'google'
                                ? t('Reconnect')
                                : t('Change address')}
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            variant="destructive"
                            onSelect={() => {
                                if (
                                    confirm(
                                        t(
                                            'Disconnect :name? Nothing more will be sent to it.',
                                            { name: connector.label },
                                        ),
                                    )
                                ) {
                                    router.delete(destroy.url(connector.key), {
                                        preserveScroll: true,
                                    });
                                }
                            }}
                        >
                            <Unplug className="size-4" />
                            {t('Disconnect')}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </CardHead>

            <p className="mt-3 text-sm text-muted-foreground">
                {connector.description}
            </p>
            {connector.accountLabel && (
                <p className="mt-1 font-mono text-[11px] text-muted-foreground">
                    {connector.accountLabel}
                </p>
            )}
            {connector.link && (
                <a
                    href={connector.link}
                    target="_blank"
                    rel="noreferrer"
                    className="mt-1 inline-block text-xs font-medium underline underline-offset-4"
                >
                    {t('Open spreadsheet')}
                </a>
            )}

            <div className="mt-4 rounded-xl border bg-muted/40 p-3">
                <p className="mb-2 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                    {t('Send to :name', { name: connector.label })}
                </p>
                <ul className="space-y-2.5">
                    {events.map((event) => (
                        <li
                            key={event.key}
                            className="flex items-center justify-between gap-3"
                        >
                            <div className="min-w-0">
                                <p className="text-sm font-medium">
                                    {event.label}
                                </p>
                                <p className="truncate text-xs text-muted-foreground">
                                    {event.description}
                                </p>
                            </div>
                            <Toggle
                                checked={connector.events.includes(event.key)}
                                onChange={(on) => setEvent(event.key, on)}
                                label={t(':event to :name', {
                                    event: event.label,
                                    name: connector.label,
                                })}
                            />
                        </li>
                    ))}
                </ul>
            </div>

            {connector.lastError ? (
                <div className="mt-4 flex items-center gap-3 rounded-xl border border-danger/30 bg-danger-soft p-3 text-sm text-foreground">
                    <AlertTriangle className="size-4 shrink-0 text-danger" />
                    <span className="min-w-0 flex-1">
                        <span className="block font-medium">
                            {t('Last delivery failed')}
                        </span>
                        <span className="block text-xs text-text-secondary">
                            {connector.lastError}
                        </span>
                    </span>
                    <Form
                        {...test.form(connector.key)}
                        options={{ preserveScroll: true }}
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                size="sm"
                                variant="outline"
                                disabled={processing}
                            >
                                {t('Retry')}
                            </Button>
                        )}
                    </Form>
                </div>
            ) : (
                <p className="mt-4 flex items-center gap-1.5 text-xs text-muted-foreground">
                    {connector.lastDeliveredAt ? (
                        <>
                            <CheckCircle2 className="size-3.5 text-foreground" />
                            {t('Last delivered :time', {
                                time: connector.lastDeliveredAt,
                            })}
                        </>
                    ) : (
                        <>
                            <Clock className="size-3.5" />
                            {t('Connected :time · nothing sent yet', {
                                time: connector.connectedAt ?? '',
                            })}
                        </>
                    )}
                </p>
            )}
        </article>
    );
}

function CardHead({
    connector,
    muted = false,
    children,
}: {
    connector: Connector;
    muted?: boolean;
    children: React.ReactNode;
}) {
    return (
        <div className="flex items-start gap-3">
            <ConnectorLogo
                provider={connector.key}
                className={muted ? 'opacity-60 grayscale' : undefined}
            />
            <div className="min-w-0 flex-1">
                <h3 className="truncate font-semibold">{connector.label}</h3>
                <p className="text-xs text-muted-foreground">
                    {t(connector.category)}
                </p>
            </div>
            <div className="flex items-center gap-1">{children}</div>
        </div>
    );
}

function Section({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: React.ReactNode;
}) {
    return (
        <section>
            <div className="mb-3">
                <h2 className="text-sm font-semibold">{title}</h2>
                {description && (
                    <p className="text-xs text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                {children}
            </div>
        </section>
    );
}

Connectors.layout = {
    breadcrumbs: [{ title: 'Connectors', href: index() }],
};
