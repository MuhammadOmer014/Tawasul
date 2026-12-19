import { Form, Link } from '@inertiajs/react';
import { CalendarDays, LogIn, LogOut } from 'lucide-react';
import MediaFrame from '@/components/public/media-frame';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { bookings, logout } from '@/routes/visitor';
import type { Visitor } from '@/types/public-profile';

type Props = {
    visitor: Visitor | null;
    onSignIn: () => void;
    className?: string;
};

/**
 * Who the visitor is, with the way in or out.
 *
 * Shown at the head of the More tab and of the polls list, so a visitor can
 * see whether their vote or comment will be attributed before they act.
 */
export default function VisitorCard({ visitor, onSignIn, className }: Props) {
    return (
        <div className={cn('flex items-center gap-4', className)}>
            <span className="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted">
                {visitor ? (
                    <MediaFrame
                        source={visitor.avatarUrl}
                        alt={visitor.name}
                        className="size-full"
                    />
                ) : (
                    <LogIn
                        className="size-7 text-muted-foreground"
                        aria-hidden
                    />
                )}
            </span>

            <div className="min-w-0">
                <h2 className="truncate text-xl font-bold">
                    {visitor ? visitor.name : t('Guest User')}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {visitor ? t('Signed in') : t('Not logged in')}
                </p>

                {visitor ? (
                    <div className="mt-2 flex flex-wrap gap-2">
                        <Link
                            href={bookings()}
                            className="inline-flex items-center gap-1.5 rounded-full bg-primary px-3 py-1 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                        >
                            <CalendarDays className="size-3.5" aria-hidden />
                            {t('My bookings')}
                        </Link>
                        <Form
                            {...logout.form()}
                            options={{
                                preserveScroll: true,
                                preserveState: true,
                            }}
                        >
                            <button
                                type="submit"
                                className="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-sm font-medium transition-colors hover:bg-accent"
                            >
                                <LogOut className="size-3.5" aria-hidden />
                                {t('Sign out')}
                            </button>
                        </Form>
                    </div>
                ) : (
                    <button
                        type="button"
                        onClick={onSignIn}
                        className="mt-2 inline-flex items-center gap-1.5 rounded-full bg-primary px-3 py-1 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                    >
                        <LogIn className="size-3.5" aria-hidden />
                        {t('Sign in')}
                    </button>
                )}
            </div>
        </div>
    );
}
