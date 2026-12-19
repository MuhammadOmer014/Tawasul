import { Form, Head, usePage } from '@inertiajs/react';
import { Check, Clock, LogIn, Users } from 'lucide-react';
import { useState } from 'react';
import MediaFrame from '@/components/public/media-frame';
import OwnerCard from '@/components/public/owner-card';
import type { PollOwner } from '@/components/public/owner-card';
import PageHeader from '@/components/public/page-header';
import ProfileNav from '@/components/public/profile-nav';
import PublicShell from '@/components/public/public-shell';
import SignInSheet from '@/components/public/sign-in-sheet';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { profileRoutes } from '@/lib/public-profile-routes';
import { cn } from '@/lib/utils';
import type { SocialProvider, Visitor } from '@/types/public-profile';

type PollOption = {
    id: number;
    label: string;
    votes: number;
    share: number;
};

type Poll = {
    id: number;
    question: string;
    votes: number;
    closing: string;
    isOpen: boolean;
    votedFor: number | null;
    options: PollOption[];
};

type Props = {
    profile: PollOwner;
    poll: Poll;
};

export default function PollPage({ profile, poll }: Props) {
    const [signingIn, setSigningIn] = useState(false);
    const [chosen, setChosen] = useState<number | null>(null);

    const { props } = usePage();
    const visitor = props.visitor as Visitor | null;
    const socialProviders = props.socialProviders as SocialProvider[];
    const flash = props.flash as { status?: string | null };

    const hasVoted = poll.votedFor !== null;
    const canVote = poll.isOpen && visitor !== null && !hasVoted;

    return (
        <>
            <Head title={poll.question} />

            <PublicShell>
                <main className="mx-auto w-full max-w-md px-4 py-5 pb-36">
                    <PageHeader
                        title={t('Poll Details')}
                        back={profileRoutes(profile.key).polls().url}
                    />

                    <h2 className="text-lg font-bold">{poll.question}</h2>

                    <div className="mt-2 flex flex-wrap items-center gap-4 text-sm text-muted-foreground">
                        <span className="flex items-center gap-1.5">
                            <Users className="size-4" aria-hidden />
                            {poll.votes === 1
                                ? t(':count vote', { count: poll.votes })
                                : t(':count votes', { count: poll.votes })}
                        </span>
                        <span className="flex items-center gap-1.5">
                            <Clock className="size-4" aria-hidden />
                            {poll.closing}
                        </span>
                    </div>

                    <Form
                        {...profileRoutes(profile.key).vote(poll.id)}
                        options={{
                            preserveScroll: true,
                            preserveState: true,
                        }}
                        className="mt-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <ul className="space-y-3">
                                    {poll.options.map((option) => {
                                        const isMine =
                                            poll.votedFor === option.id;
                                        const isChosen = chosen === option.id;

                                        return (
                                            <li key={option.id}>
                                                <button
                                                    type="button"
                                                    disabled={!canVote}
                                                    aria-pressed={
                                                        isMine || isChosen
                                                    }
                                                    onClick={() =>
                                                        setChosen(option.id)
                                                    }
                                                    className={cn(
                                                        'relative flex w-full items-center overflow-hidden rounded-lg border text-start transition-colors',
                                                        isMine || isChosen
                                                            ? 'border-foreground'
                                                            : 'border-border',
                                                        canVote &&
                                                            'hover:border-foreground/40',
                                                    )}
                                                >
                                                    {/* The share, drawn behind
                                                        the label rather than as
                                                        a separate track. */}
                                                    <span
                                                        aria-hidden
                                                        className="absolute inset-y-0 start-0 bg-muted"
                                                        style={{
                                                            width: `${option.share}%`,
                                                        }}
                                                    />

                                                    <span className="relative z-10 min-w-0 flex-1 px-4 py-4 text-sm">
                                                        {option.label}
                                                    </span>

                                                    <span className="relative z-10 flex shrink-0 items-center gap-2 px-4 text-sm font-medium">
                                                        {option.share}%
                                                        {isMine && (
                                                            <Check
                                                                className="size-4"
                                                                aria-label={t(
                                                                    'Your vote',
                                                                )}
                                                            />
                                                        )}
                                                    </span>
                                                </button>
                                            </li>
                                        );
                                    })}
                                </ul>

                                {chosen !== null && (
                                    <input
                                        type="hidden"
                                        name="option"
                                        value={chosen}
                                    />
                                )}

                                {errors.option && (
                                    <p className="mt-3 text-center text-sm text-destructive">
                                        {errors.option}
                                    </p>
                                )}

                                {!poll.isOpen && (
                                    <p className="mt-5 text-center text-sm text-muted-foreground">
                                        {t('This poll has closed.')}
                                    </p>
                                )}

                                {poll.isOpen && visitor === null && (
                                    <button
                                        type="button"
                                        onClick={() => setSigningIn(true)}
                                        className="mx-auto mt-5 flex items-center gap-2 rounded-lg bg-primary px-4 py-3 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                                    >
                                        <LogIn className="size-4" aria-hidden />
                                        {t('Log in to vote')}
                                    </button>
                                )}

                                {canVote && (
                                    <button
                                        type="submit"
                                        disabled={chosen === null}
                                        className="mx-auto mt-5 flex items-center gap-2 rounded-lg bg-primary px-6 py-3 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90 disabled:opacity-40"
                                    >
                                        {processing && (
                                            <Spinner className="size-4" />
                                        )}
                                        {t('Vote')}
                                    </button>
                                )}
                            </>
                        )}
                    </Form>

                    {hasVoted && (
                        <>
                            <p className="mt-5 text-center text-sm font-medium text-emerald-600 dark:text-emerald-400">
                                {flash.status ?? t('Thanks for voting!')}
                            </p>

                            {visitor && (
                                <div className="mt-4 flex items-center gap-3 rounded-xl bg-muted/60 p-4">
                                    <span className="size-10 shrink-0 overflow-hidden rounded-full bg-muted">
                                        <MediaFrame
                                            source={visitor.avatarUrl}
                                            alt={visitor.name}
                                            className="size-full"
                                        />
                                    </span>
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">
                                            {visitor.name}
                                        </p>
                                        <p className="truncate text-sm text-muted-foreground">
                                            {t('You voted for this poll')}
                                        </p>
                                    </div>
                                </div>
                            )}
                        </>
                    )}

                    <OwnerCard owner={profile} className="mt-6 border-t pt-6" />
                </main>

                <ProfileNav profileKey={profile.key} />
            </PublicShell>

            {signingIn && (
                <SignInSheet
                    providers={socialProviders}
                    message={t('Please log in to vote on polls')}
                    onClose={() => setSigningIn(false)}
                />
            )}
        </>
    );
}
