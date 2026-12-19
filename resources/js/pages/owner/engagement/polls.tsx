import { Form, Head, usePage } from '@inertiajs/react';
import { Eye, EyeOff, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { close, destroy, index, store, toggle } from '@/routes/owner/polls';

type OwnerPollOption = { id: number; label: string; votes: number };

type OwnerPoll = {
    id: number;
    question: string;
    votes: number;
    closing: string;
    isOpen: boolean;
    isPublished: boolean;
    options: OwnerPollOption[];
};

export default function Polls({ polls }: { polls: OwnerPoll[] }) {
    // Two is the least that makes a poll a poll; the server agrees.
    const [count, setCount] = useState(2);

    const { props } = usePage();
    const flash = props.flash as { status?: string | null };

    return (
        <>
            <Head title={t('Polls')} />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {t('Polls')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t('Questions you have put to whoever taps your card.')}
                    </p>
                </div>

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-lg border bg-card p-3 text-sm font-medium shadow-xs"
                    >
                        {flash.status}
                    </div>
                )}

                <section className="rounded-2xl border bg-card p-5 shadow-xs">
                    <h2 className="mb-4 font-medium">{t('New poll')}</h2>

                    <Form
                        {...store.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        disableWhileProcessing
                        className="grid gap-3"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="question">
                                        {t('Question')}
                                    </Label>
                                    <Input
                                        id="question"
                                        name="question"
                                        required
                                        placeholder={t(
                                            'Which design tool do you prefer?',
                                        )}
                                    />
                                    <InputError message={errors.question} />
                                </div>

                                <div className="grid gap-2">
                                    <Label>{t('Answers')}</Label>
                                    {Array.from({ length: count }).map(
                                        (_, position) => (
                                            <Input
                                                key={position}
                                                name="options[]"
                                                required
                                                placeholder={t(
                                                    'Answer :number',
                                                    {
                                                        number: position + 1,
                                                    },
                                                )}
                                                aria-label={t(
                                                    'Answer :number',
                                                    {
                                                        number: position + 1,
                                                    },
                                                )}
                                            />
                                        ),
                                    )}
                                    <InputError message={errors.options} />

                                    {count < 6 && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className="justify-self-start"
                                            onClick={() =>
                                                setCount((n) => n + 1)
                                            }
                                        >
                                            <Plus className="size-4" />
                                            {t('Add answer')}
                                        </Button>
                                    )}
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="closes_in_days">
                                        {t('Close after (days)')}
                                    </Label>
                                    <Input
                                        id="closes_in_days"
                                        name="closes_in_days"
                                        type="number"
                                        min={1}
                                        max={365}
                                        placeholder={t(
                                            'Leave blank to run forever',
                                        )}
                                        className="w-56"
                                    />
                                    <InputError
                                        message={errors.closes_in_days}
                                    />
                                </div>

                                <Button
                                    type="submit"
                                    className="justify-self-start"
                                >
                                    {processing && (
                                        <Spinner className="size-4" />
                                    )}
                                    {t('Create poll')}
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                {polls.length === 0 && (
                    <p className="rounded-xl border p-10 text-center text-sm text-muted-foreground">
                        {t('No polls yet.')}
                    </p>
                )}

                {polls.map((poll) => (
                    <section
                        key={poll.id}
                        className="rounded-2xl border bg-card p-5 shadow-xs"
                    >
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div className="flex items-center gap-2">
                                    <h2 className="font-medium">
                                        {poll.question}
                                    </h2>
                                    {!poll.isPublished && (
                                        <Badge variant="secondary">
                                            {t('Hidden')}
                                        </Badge>
                                    )}
                                    {!poll.isOpen && (
                                        <Badge variant="secondary">
                                            {t('Closed')}
                                        </Badge>
                                    )}
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {poll.votes === 1
                                        ? t(':count vote', { count: 1 })
                                        : t(':count votes', {
                                              count: poll.votes,
                                          })}{' '}
                                    · {poll.closing}
                                </p>
                            </div>

                            <div className="flex gap-1">
                                <Form
                                    {...toggle.form(poll.id)}
                                    options={{ preserveScroll: true }}
                                >
                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="ghost"
                                    >
                                        {poll.isPublished ? (
                                            <EyeOff className="size-4" />
                                        ) : (
                                            <Eye className="size-4" />
                                        )}
                                        {poll.isPublished
                                            ? t('Hide')
                                            : t('Show')}
                                    </Button>
                                </Form>

                                {poll.isOpen && (
                                    <Form
                                        {...close.form(poll.id)}
                                        options={{ preserveScroll: true }}
                                    >
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="ghost"
                                        >
                                            {t('Close now')}
                                        </Button>
                                    </Form>
                                )}

                                <Form
                                    {...destroy.form(poll.id)}
                                    options={{ preserveScroll: true }}
                                >
                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="ghost"
                                        aria-label={t('Delete poll')}
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                </Form>
                            </div>
                        </div>

                        <ul className="mt-4 space-y-2">
                            {poll.options.map((option) => {
                                const share =
                                    poll.votes === 0
                                        ? 0
                                        : Math.round(
                                              (option.votes / poll.votes) * 100,
                                          );

                                return (
                                    <li
                                        key={option.id}
                                        className="relative overflow-hidden rounded-lg border"
                                    >
                                        <span
                                            aria-hidden
                                            className="absolute inset-y-0 start-0 bg-muted"
                                            style={{ width: `${share}%` }}
                                        />
                                        <span className="relative flex items-center justify-between px-3 py-2 text-sm">
                                            <span>{option.label}</span>
                                            <span className="font-medium">
                                                {option.votes} · {share}%
                                            </span>
                                        </span>
                                    </li>
                                );
                            })}
                        </ul>
                    </section>
                ))}
            </div>
        </>
    );
}

Polls.layout = {
    breadcrumbs: [{ title: 'Polls', href: index() }],
};
