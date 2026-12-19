import type { LucideIcon } from 'lucide-react';
import {
    AlertTriangle,
    BookOpen,
    CalendarDays,
    Check,
    Contact,
    Copy,
    ExternalLink,
    FileText,
    HardDrive,
    Hash,
    Inbox,
    Info,
    ListChecks,
    Mail,
    MessageCircle,
    MessagesSquare,
    Network,
    Sheet,
    Users,
    Video,
    Webhook,
    Zap,
} from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Each service as an outlined tile with its own icon. The admin is
 * monochrome, so services are told apart by icon and name, not brand
 * colour.
 */
const icons: Record<string, LucideIcon> = {
    google_mail: Mail,
    google_calendar: CalendarDays,
    google_meet: Video,
    google_chat: MessagesSquare,
    google_sheets: Sheet,
    google_docs: FileText,
    google_drive: HardDrive,
    google_contacts: Contact,
    google_tasks: ListChecks,
    slack: Hash,
    discord: MessageCircle,
    microsoft_teams: Users,
    zapier: Zap,
    make: Network,
    webhook: Webhook,
    microsoft_outlook: Mail,
    zoom: Video,
};

export function ConnectorLogo({
    provider,
    className,
}: {
    provider: string;
    className?: string;
}) {
    const Icon = icons[provider] ?? icons.webhook;

    return (
        <span
            className={cn(
                'flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-foreground shadow-xs',
                className,
            )}
            aria-hidden
        >
            <Icon className="size-[18px]" strokeWidth={1.75} />
        </span>
    );
}

/** An on/off switch built on a real checkbox, so keyboards and forms work. */
export function Toggle({
    checked,
    onChange,
    label,
    disabled,
}: {
    checked: boolean;
    onChange: (checked: boolean) => void;
    label: string;
    disabled?: boolean;
}) {
    return (
        <label
            className={cn(
                'relative inline-flex shrink-0 cursor-pointer items-center',
                disabled && 'cursor-not-allowed opacity-50',
            )}
        >
            <input
                type="checkbox"
                role="switch"
                checked={checked}
                disabled={disabled}
                onChange={(event) => onChange(event.target.checked)}
                className="peer sr-only"
                aria-label={label}
            />
            <span className="h-5 w-9 rounded-full bg-muted-foreground/25 transition-colors peer-checked:bg-primary peer-focus-visible:ring-3 peer-focus-visible:ring-ring/40" />
            <span className="absolute start-0.5 size-4 rounded-full bg-primary-foreground shadow-sm transition-transform peer-checked:translate-x-4 rtl:peer-checked:-translate-x-4" />
        </label>
    );
}

/** Source code to paste somewhere else, with a one-click copy. */
export function CodeBlock({
    code,
    filename,
}: {
    code: string;
    filename: string;
}) {
    const [, copy] = useClipboard();
    const [copied, setCopied] = useState(false);
    const [expanded, setExpanded] = useState(false);

    return (
        <div className="max-w-full min-w-0 overflow-hidden rounded-xl border bg-background">
            <div className="flex items-center justify-between gap-2 border-b bg-muted/60 px-3 py-1.5">
                <span className="font-mono text-xs text-muted-foreground">
                    {filename}
                </span>
                <Button
                    type="button"
                    size="xs"
                    variant={copied ? 'secondary' : 'default'}
                    onClick={async () => {
                        if (await copy(code)) {
                            setCopied(true);
                            window.setTimeout(() => setCopied(false), 2000);
                        }
                    }}
                    aria-label={t('Copy :filename', { filename })}
                >
                    {copied ? (
                        <Check className="size-3.5" />
                    ) : (
                        <Copy className="size-3.5" />
                    )}
                    {copied ? t('Copied') : t('Copy script')}
                </Button>
            </div>
            <pre
                className={cn(
                    'overflow-auto p-3 font-mono text-[11px] leading-relaxed text-text-secondary',
                    expanded ? 'max-h-[28rem]' : 'max-h-40',
                )}
            >
                <code>{code}</code>
            </pre>
            <button
                type="button"
                onClick={() => setExpanded((e) => !e)}
                className="w-full border-t py-1.5 text-xs text-muted-foreground transition-colors hover:bg-muted/60 hover:text-foreground"
            >
                {expanded ? t('Show less') : t('Show the whole script')}
            </button>
        </div>
    );
}

/**
 * Everything someone needs to set one tool up: numbered steps, the script
 * to paste when it is a Google Apps Script, a link to start from, what will
 * arrive, and what to check when it does not.
 */
export function SetupGuide({ connector }: { connector: Connector }) {
    const isScript = connector.setup === 'apps_script';

    return (
        <div className="space-y-4">
            {connector.receives && (
                <div className="flex items-start gap-3 rounded-xl border bg-muted p-3 text-sm">
                    <Inbox className="mt-0.5 size-4 shrink-0" />
                    <p>
                        <span className="font-medium text-foreground">
                            {t('What you’ll get:')}{' '}
                        </span>
                        <span className="text-text-secondary">
                            {connector.receives}
                        </span>
                    </p>
                </div>
            )}

            {(connector.open || connector.docs) && (
                <div className="flex flex-wrap gap-2">
                    {connector.open && (
                        <Button variant="outline" size="sm" asChild>
                            <a
                                href={connector.open.url}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <ExternalLink className="size-3.5" />
                                {connector.open.label}
                            </a>
                        </Button>
                    )}
                    {connector.docs && (
                        <Button variant="ghost" size="sm" asChild>
                            <a
                                href={connector.docs}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <BookOpen className="size-3.5" />
                                {isScript
                                    ? t('Google’s guide to web apps')
                                    : t(':name documentation', {
                                          name: connector.label,
                                      })}
                            </a>
                        </Button>
                    )}
                </div>
            )}

            <ol className="space-y-3 rounded-xl border bg-muted/40 p-4">
                {connector.steps.map((text, i) => (
                    <li key={text} className="flex gap-3 text-sm">
                        <span className="flex size-5 shrink-0 items-center justify-center rounded-full bg-primary text-[11px] font-semibold text-primary-foreground">
                            {i + 1}
                        </span>
                        <span className="text-text-secondary">{text}</span>
                    </li>
                ))}
            </ol>

            {connector.script && (
                <CodeBlock
                    code={connector.script}
                    filename={`tawasul-${connector.key.replace('google_', '')}.gs`}
                />
            )}

            {connector.tips.length > 0 && (
                <details className="group rounded-xl border bg-card">
                    <summary className="flex cursor-pointer list-none items-center gap-2 px-4 py-3 text-sm font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                        <AlertTriangle className="size-4" />
                        {t('Troubleshooting')}
                        <span className="ms-auto text-xs text-muted-foreground group-open:hidden">
                            {connector.tips.length === 1
                                ? t(':count tip', { count: 1 })
                                : t(':count tips', {
                                      count: connector.tips.length,
                                  })}
                        </span>
                    </summary>
                    <ul className="space-y-2 border-t px-4 py-3">
                        {connector.tips.map((tip) => (
                            <li
                                key={tip}
                                className="flex gap-2 text-sm text-text-secondary"
                            >
                                <Info className="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                                {tip}
                            </li>
                        ))}
                    </ul>
                </details>
            )}
        </div>
    );
}

export type Connector = {
    key: string;
    label: string;
    description: string;
    category: string;
    kind: 'webhook' | 'oauth';
    setup: 'paste' | 'apps_script' | null;
    available: boolean;
    placeholder: string | null;
    steps: string[];
    script: string | null;
    open: { label: string; url: string } | null;
    docs: string | null;
    tips: string[];
    receives: string | null;
    suggested: string[];
    note: string | null;
    /** Can be connected by signing in with Google on this site. */
    google: boolean;
    /** What the Google permission allows, in words. */
    googleAccess: string | null;
    isConnected: boolean;
    connectedVia: 'google' | 'webhook' | null;
    /** Where the app writes, when there is one place (the spreadsheet). */
    link: string | null;
    accountLabel: string | null;
    events: string[];
    connectedAt: string | null;
    lastDeliveredAt: string | null;
    lastError: string | null;
};

export type ConnectorEvent = {
    key: string;
    label: string;
    description: string;
};
