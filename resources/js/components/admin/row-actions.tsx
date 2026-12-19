import { Link, router } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { MoreHorizontal } from 'lucide-react';
import { Fragment, useState } from 'react';
import type { MouseEvent, KeyboardEvent } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

type Visit = { url: string; method: string };

type Confirm = {
    title: string;
    description: string;
    /** The button that goes ahead, such as "Block user". */
    action: string;
};

/**
 * One entry in a row's menu. It does exactly one of: open a page (href),
 * leave the app in a new tab (external), copy text, or send a request
 * (visit), optionally asking first. Use `false` to leave an entry out.
 */
export type RowAction = {
    label: string;
    icon: LucideIcon;
    /** Draws a divider above this entry. */
    separated?: boolean;
    /** Irreversible or disruptive: set apart by its own section. */
    destructive?: boolean;
} & (
    | { href: string }
    | { external: string }
    | { copy: string; copied?: string }
    | { visit: Visit; confirm?: Confirm }
);

/** Swallows clicks so the row underneath (which opens on click) stays put. */
const hold = (event: MouseEvent | KeyboardEvent) => event.stopPropagation();

/**
 * The ⋯ menu at the end of a table row. Requests go through Inertia, so the
 * page's flash message arrives as a toast and the list keeps its place.
 */
export function RowActions({
    label,
    actions,
}: {
    /** What the row is, for screen readers: "Actions for Jane Doe". */
    label: string;
    actions: (RowAction | false | null | undefined)[];
}) {
    const items = actions.filter(Boolean) as RowAction[];
    const [pending, setPending] = useState<
        (RowAction & { visit: Visit; confirm?: Confirm }) | null
    >(null);
    const [processing, setProcessing] = useState(false);

    const send = (visit: Visit) =>
        router.visit(visit.url, {
            method: visit.method as 'post',
            preserveScroll: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setPending(null);
            },
        });

    const run = (item: RowAction) => {
        if ('copy' in item) {
            void navigator.clipboard
                .writeText(item.copy)
                .then(() => toast.success(t(item.copied ?? 'Copied')));
        } else if ('visit' in item) {
            if (item.confirm) {
                setPending(item);
            } else {
                send(item.visit);
            }
        }
    };

    return (
        <span className="inline-flex" onClick={hold} onKeyDown={hold}>
            <DropdownMenu modal={false}>
                <DropdownMenuTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label={t('Actions for :name', { name: label })}
                        className="text-muted-foreground data-[state=open]:bg-accent data-[state=open]:text-foreground"
                    >
                        <MoreHorizontal className="size-4" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-52">
                    {items.map((item, i) => (
                        <Fragment key={item.label}>
                            {(item.separated || item.destructive) && i > 0 && (
                                <DropdownMenuSeparator />
                            )}
                            {'href' in item ? (
                                <DropdownMenuItem asChild>
                                    <Link href={item.href} prefetch>
                                        <item.icon />
                                        {t(item.label)}
                                    </Link>
                                </DropdownMenuItem>
                            ) : 'external' in item ? (
                                <DropdownMenuItem asChild>
                                    <a
                                        href={item.external}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <item.icon />
                                        {t(item.label)}
                                    </a>
                                </DropdownMenuItem>
                            ) : (
                                <DropdownMenuItem
                                    onSelect={() => run(item)}
                                    className={
                                        item.destructive
                                            ? 'font-medium'
                                            : undefined
                                    }
                                >
                                    <item.icon />
                                    {t(item.label)}
                                </DropdownMenuItem>
                            )}
                        </Fragment>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>

            <Dialog
                open={pending !== null}
                onOpenChange={(open) =>
                    !open && !processing && setPending(null)
                }
            >
                <DialogContent className="sm:max-w-md">
                    <DialogTitle>
                        {pending?.confirm && t(pending.confirm.title)}
                    </DialogTitle>
                    <DialogDescription>
                        {pending?.confirm && t(pending.confirm.description)}
                    </DialogDescription>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="outline" disabled={processing}>
                                {t('Cancel')}
                            </Button>
                        </DialogClose>
                        <Button
                            variant={
                                pending?.destructive ? 'destructive' : 'default'
                            }
                            disabled={processing}
                            onClick={() => pending && send(pending.visit)}
                        >
                            {processing && <Spinner />}
                            {pending?.confirm && t(pending.confirm.action)}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </span>
    );
}
