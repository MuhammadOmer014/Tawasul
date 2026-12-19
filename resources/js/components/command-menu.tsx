import { router, usePage } from '@inertiajs/react';
import { CornerDownLeft, Search } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { navGroupsFor } from '@/components/app-sidebar';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { t } from '@/lib/i18n';
import { cn, toUrl } from '@/lib/utils';

/**
 * Jump to any screen by typing its name. Opens with Ctrl/⌘ + K.
 *
 * Offers exactly what the sidebar offers, so it never shows a page the
 * signed-in person may not open.
 */
export function CommandMenu() {
    const { auth, navCounts, managedCompany } = usePage().props;
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [active, setActive] = useState(0);
    const listRef = useRef<HTMLUListElement>(null);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (
                (event.metaKey || event.ctrlKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                setOpen((value) => !value);
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const items = useMemo(() => {
        const all = navGroupsFor(auth.user, navCounts, managedCompany).flatMap(
            (group) =>
                group.items.map((item) => ({
                    ...item,
                    title: t(item.title),
                    group: t(group.label),
                })),
        );
        const needle = query.trim().toLowerCase();

        return needle === ''
            ? all
            : all.filter(
                  (item) =>
                      item.title.toLowerCase().includes(needle) ||
                      item.group.toLowerCase().includes(needle),
              );
    }, [auth.user, navCounts, managedCompany, query]);

    const go = (index: number) => {
        const item = items[index];

        if (!item) {
            return;
        }

        setOpen(false);
        const url = toUrl(item.href);

        // The public card is outside the app, so it is a full page load.
        if (url.startsWith('/@')) {
            window.location.href = url;
        } else {
            router.visit(url);
        }
    };

    const onKeyDown = (event: React.KeyboardEvent) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActive((i) => Math.min(i + 1, items.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive((i) => Math.max(i - 1, 0));
        } else if (event.key === 'Enter') {
            event.preventDefault();
            go(active);
        }
    };

    useEffect(() => {
        listRef.current
            ?.querySelector(`[data-index="${active}"]`)
            ?.scrollIntoView({ block: 'nearest' });
    }, [active]);

    return (
        <>
            <button
                type="button"
                onClick={() => setOpen(true)}
                aria-label={t('Search pages (Ctrl K)')}
                className="flex h-9 items-center gap-2 rounded-lg border bg-card px-2.5 text-sm text-muted-foreground shadow-xs transition-colors hover:border-strong hover:text-foreground sm:w-64 sm:px-3 lg:w-72"
            >
                <Search className="size-4" />
                <span className="hidden flex-1 text-start sm:inline">
                    {t('Search pages…')}
                </span>
                <kbd className="hidden rounded border bg-muted px-1.5 font-mono text-[10px] sm:inline">
                    {t('Ctrl K')}
                </kbd>
            </button>

            <Dialog
                open={open}
                onOpenChange={(value) => {
                    setOpen(value);
                    setQuery('');
                    setActive(0);
                }}
            >
                <DialogContent className="gap-0 overflow-hidden p-0 sm:max-w-lg [&>button]:hidden">
                    <DialogTitle className="sr-only">
                        {t('Search pages')}
                    </DialogTitle>
                    <div className="flex items-center gap-2 border-b px-4">
                        <Search className="size-4 text-muted-foreground" />
                        <input
                            autoFocus
                            value={query}
                            onChange={(event) => {
                                setQuery(event.target.value);
                                setActive(0);
                            }}
                            onKeyDown={onKeyDown}
                            placeholder={t('Where do you want to go?')}
                            className="h-12 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                            aria-label={t('Search pages')}
                        />
                    </div>

                    <ul
                        ref={listRef}
                        className="max-h-80 overflow-y-auto p-2"
                        role="listbox"
                    >
                        {items.length === 0 && (
                            <li className="px-3 py-8 text-center text-sm text-muted-foreground">
                                {t('Nothing matches “:query”.', { query })}
                            </li>
                        )}
                        {items.map((item, index) => (
                            <li
                                key={`${item.group}-${item.title}`}
                                data-index={index}
                                role="option"
                                aria-selected={index === active}
                                onMouseEnter={() => setActive(index)}
                                onClick={() => go(index)}
                                className={cn(
                                    'flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-sm',
                                    index === active && 'bg-muted',
                                )}
                            >
                                {item.icon && (
                                    <span className="flex size-8 items-center justify-center rounded-md border bg-background">
                                        <item.icon className="size-4 text-muted-foreground" />
                                    </span>
                                )}
                                <span className="flex-1 font-medium">
                                    {item.title}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {item.group}
                                </span>
                                {index === active && (
                                    <CornerDownLeft className="size-3.5 text-muted-foreground" />
                                )}
                            </li>
                        ))}
                    </ul>
                </DialogContent>
            </Dialog>
        </>
    );
}
