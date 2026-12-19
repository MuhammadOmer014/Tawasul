import { Head, Link, usePage } from '@inertiajs/react';
import { BarChart3, ChevronRight, Clock, Users } from 'lucide-react';
import { useState } from 'react';
import EmptyNote from '@/components/public/empty-note';
import OwnerCard from '@/components/public/owner-card';
import type { PollOwner } from '@/components/public/owner-card';
import PageHeader from '@/components/public/page-header';
import ProfileNav from '@/components/public/profile-nav';
import PublicShell from '@/components/public/public-shell';
import SignInSheet from '@/components/public/sign-in-sheet';
import VisitorCard from '@/components/public/visitor-card';
import { t } from '@/lib/i18n';
import { profileRoutes } from '@/lib/public-profile-routes';
import type { SocialProvider, Visitor } from '@/types/public-profile';

type PollSummary = {
    id: number;
    question: string;
    votes: number;
    closing: string;
    isOpen: boolean;
};

type Props = {
    profile: PollOwner;
    polls: PollSummary[];
};

export default function PollsPage({ profile, polls }: Props) {
    const [signingIn, setSigningIn] = useState(false);

    const { props } = usePage();
    const visitor = props.visitor as Visitor | null;
    const socialProviders = props.socialProviders as SocialProvider[];

    return (
        <>
            <Head title={t('Polls · :name', { name: profile.name })} />

            <PublicShell>
                <main className="mx-auto w-full max-w-md px-4 py-5 pb-36">
                    <PageHeader
                        title={t('Polls')}
                        back={profileRoutes(profile.key).show().url}
                        ringed
                    />

                    <VisitorCard
                        visitor={visitor}
                        onSignIn={() => setSigningIn(true)}
                        className="mb-6 border-b pb-6"
                    />

                    <h2 className="mb-3 flex items-center gap-2 font-medium">
                        <span
                            aria-hidden
                            className="size-2 rounded-full bg-muted-foreground/40"
                        />
                        {t(':name’s polls', {
                            name: profile.name.split(' ')[0],
                        })}
                    </h2>

                    {polls.length === 0 ? (
                        <div className="rounded-xl bg-card p-6 shadow-sm">
                            <EmptyNote>
                                {t('No polls are running yet.')}
                            </EmptyNote>
                        </div>
                    ) : (
                        <ul className="space-y-4">
                            {polls.map((poll) => (
                                <li key={poll.id}>
                                    <Link
                                        href={profileRoutes(profile.key).poll(
                                            poll.id,
                                        )}
                                        className="block rounded-xl border bg-card p-4 shadow-sm transition-colors hover:bg-accent/40"
                                    >
                                        <div className="flex items-start gap-3">
                                            <h3 className="min-w-0 flex-1 font-medium">
                                                {poll.question}
                                            </h3>
                                            <BarChart3
                                                className="size-4 shrink-0 text-muted-foreground"
                                                aria-hidden
                                            />
                                        </div>

                                        <div className="mt-2 flex flex-wrap items-center gap-4 text-sm text-muted-foreground">
                                            <span className="flex items-center gap-1.5">
                                                <Users
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                {poll.votes === 1
                                                    ? t(':count vote', {
                                                          count: poll.votes,
                                                      })
                                                    : t(':count votes', {
                                                          count: poll.votes,
                                                      })}
                                            </span>
                                            <span className="flex items-center gap-1.5">
                                                <Clock
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                {poll.closing}
                                            </span>
                                        </div>

                                        <div className="mt-3 flex items-center gap-2 border-t pt-3">
                                            <OwnerCard
                                                owner={profile}
                                                className="pointer-events-none min-w-0 flex-1"
                                            />
                                            <ChevronRight
                                                className="size-5 shrink-0 text-muted-foreground"
                                                aria-hidden
                                            />
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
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
