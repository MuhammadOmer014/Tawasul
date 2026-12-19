import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CircleCheck, CreditCard } from 'lucide-react';
import { AuthShell } from '@/components/auth/auth-shell';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { login } from '@/routes';

export default function CardAlreadyClaimed({
    serial,
    signedIn,
}: {
    serial: string;
    signedIn: boolean;
}) {
    return (
        <>
            <Head title={t('Card already activated')} />

            <AuthShell
                title="This card is already active"
                description={
                    signedIn
                        ? 'It belongs to another account. Sign in as that account to reach it.'
                        : 'Nothing more to do here. Sign in to reach it.'
                }
            >
                <div className="flex items-center gap-3 rounded-xl border bg-muted/50 px-4 py-3">
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-foreground text-background">
                        <CreditCard className="size-[18px]" aria-hidden />
                    </span>
                    <span className="min-w-0 flex-1">
                        <span className="block text-xs text-muted-foreground">
                            {t('Card serial')}
                        </span>
                        <span className="block truncate font-mono text-sm font-medium tracking-wider">
                            {serial}
                        </span>
                    </span>
                    <span className="inline-flex shrink-0 items-center gap-1 rounded-full border bg-background px-2.5 py-1 text-xs font-medium">
                        <CircleCheck className="size-3.5" aria-hidden />
                        {t('Active')}
                    </span>
                </div>

                <Button
                    asChild
                    size="lg"
                    className="group mt-6 h-11 w-full rounded-xl text-[15px]"
                >
                    <Link href={login()}>
                        {t('Sign in')}
                        <ArrowRight
                            className="transition-transform duration-300 group-hover:translate-x-0.5 rtl:group-hover:-translate-x-0.5"
                            aria-hidden
                        />
                    </Link>
                </Button>

                <p className="mt-7 border-t pt-5 text-xs leading-relaxed text-muted-foreground">
                    {t(
                        'If you did not activate this card, contact whoever issued it to you.',
                    )}
                </p>
            </AuthShell>
        </>
    );
}
