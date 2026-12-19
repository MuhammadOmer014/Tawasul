import { Eye, UserRound } from 'lucide-react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type StoryViewer = {
    id: number;
    /** Null for a guest who was not signed in. */
    name: string | null;
    avatarUrl: string | null;
    views: number;
    lastViewed: string;
};

const times = (n: number) =>
    n === 1
        ? t('once')
        : n === 2
          ? t('twice')
          : t(':count times', { count: n });

const viewCount = (n: number) =>
    n === 1 ? t(':count view', { count: n }) : t(':count views', { count: n });

const personCount = (n: number) =>
    n === 1
        ? t(':count person', { count: n })
        : t(':count people', { count: n });

/**
 * "12 views · 5 people" under a story, opening the list of who watched it
 * and how often. Guests who were not signed in show as "Guest".
 *
 * Restyle the line with className (the story player shows it in white), and
 * follow the list opening with onOpenChange.
 */
export function StoryViewers({
    views,
    viewers,
    list,
    className,
    onOpenChange,
}: {
    views: number;
    viewers: number;
    list: StoryViewer[];
    className?: string;
    onOpenChange?: (open: boolean) => void;
}) {
    const summary = (
        <>
            <Eye className="size-3.5 shrink-0" aria-hidden />
            <span className="tabular-nums">{viewCount(views)}</span>
            <span aria-hidden>·</span>
            <span className="tabular-nums">{personCount(viewers)}</span>
        </>
    );

    if (viewers === 0) {
        return (
            <p
                className={cn(
                    'mt-1.5 flex items-center gap-1.5 text-xs text-muted-foreground',
                    className,
                )}
            >
                <Eye className="size-3.5 shrink-0" aria-hidden />
                {t('No views yet')}
            </p>
        );
    }

    const guests = list.filter((viewer) => viewer.name === null).length;

    return (
        <Dialog onOpenChange={onOpenChange}>
            <DialogTrigger
                className={cn(
                    'mt-1.5 flex items-center gap-1.5 rounded-md text-xs font-medium underline-offset-4 hover:underline',
                    className,
                )}
            >
                {summary}
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{t('Who viewed this story')}</DialogTitle>
                    <DialogDescription>
                        {guests > 0
                            ? t(
                                  ':views from :people, :guests of them not signed in (shown as Guest).',
                                  {
                                      views: viewCount(views),
                                      people: personCount(viewers),
                                      guests,
                                  },
                              )
                            : t(':views from :people.', {
                                  views: viewCount(views),
                                  people: personCount(viewers),
                              })}
                    </DialogDescription>
                </DialogHeader>

                <ul className="-mx-2 max-h-[60vh] divide-y overflow-y-auto">
                    {list.map((viewer) => (
                        <li
                            key={viewer.id}
                            className="flex items-center gap-3 px-2 py-2.5"
                        >
                            <span className="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full border bg-muted">
                                {viewer.avatarUrl ? (
                                    <img
                                        src={viewer.avatarUrl}
                                        alt=""
                                        className="size-full object-cover"
                                    />
                                ) : (
                                    <UserRound
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                )}
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block truncate text-sm font-medium">
                                    {viewer.name ?? t('Guest')}
                                </span>
                                <span className="block text-xs text-muted-foreground">
                                    {t('Last viewed :time', {
                                        time: viewer.lastViewed,
                                    })}
                                </span>
                            </span>
                            <span className="shrink-0 rounded-full border px-2 py-0.5 text-xs font-medium tabular-nums">
                                {times(viewer.views)}
                            </span>
                        </li>
                    ))}
                </ul>
            </DialogContent>
        </Dialog>
    );
}
