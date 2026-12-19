import { Form, Head } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import StepFooter from '@/components/onboarding/step-footer';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { available, store } from '@/routes/onboarding/username';

type Props = {
    username: string | null;
    /** The static "tawasul.test/@" shown ahead of the field. */
    prefix: string;
};

type Availability =
    | { state: 'idle' }
    | { state: 'checking' }
    | { state: 'available' }
    | { state: 'unavailable'; reason: string };

const FORMAT = /^[a-zA-Z0-9_]{3,30}$/;

const messages: Record<string, string> = {
    format: 'Use 3–30 letters, numbers or underscores.',
    reserved: 'That username is reserved.',
    taken: 'That username is already taken.',
};

type RemoteAnswer = {
    /** The handle this answer was for, so a stale reply is never shown. */
    handle: string;
    available: boolean;
    reason: string | null;
};

export default function Username({ username, prefix }: Props) {
    const [value, setValue] = useState(username ?? '');
    const [answer, setAnswer] = useState<RemoteAnswer | null>(null);

    const handle = value.trim().toLowerCase();
    const wellFormed = FORMAT.test(handle);

    // Debounce the lookup so a fast typist triggers one request, not ten.
    // Nothing is set synchronously here: the empty and malformed cases are
    // derived below rather than stored.
    useEffect(() => {
        if (!wellFormed) {
            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(() => {
            fetch(available({ query: { username: handle } }).url, {
                signal: controller.signal,
                headers: { Accept: 'application/json' },
            })
                .then((response) => response.json())
                .then((result: { available: boolean; reason: string | null }) =>
                    setAnswer({ handle, ...result }),
                )
                .catch(() => {
                    // Network hiccup: stay quiet and let submit validate.
                });
        }, 500);

        return () => {
            controller.abort();
            clearTimeout(timer);
        };
    }, [handle, wellFormed]);

    const availability: Availability =
        handle === ''
            ? { state: 'idle' }
            : !wellFormed
              ? { state: 'unavailable', reason: 'format' }
              : answer?.handle !== handle
                ? { state: 'checking' }
                : answer.available
                  ? { state: 'available' }
                  : {
                        state: 'unavailable',
                        reason: answer.reason ?? 'taken',
                    };

    return (
        <>
            <Head title={t('Create your username')} />

            <Form {...store.form()} disableWhileProcessing>
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="username">{t('Username')}</Label>

                            <div className="flex overflow-hidden rounded-lg border border-input shadow-xs transition-colors focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50">
                                <span className="flex shrink-0 items-center border-e border-input bg-muted px-3 text-sm font-medium text-muted-foreground">
                                    {prefix}
                                </span>

                                <input
                                    id="username"
                                    name="username"
                                    value={value}
                                    onChange={(event) =>
                                        setValue(event.target.value)
                                    }
                                    autoFocus
                                    autoComplete="off"
                                    autoCapitalize="none"
                                    spellCheck={false}
                                    placeholder="alexander"
                                    className="min-w-0 flex-1 bg-transparent px-3 py-2.5 text-base outline-none placeholder:text-muted-foreground md:text-sm"
                                />

                                {value.trim() !== '' && (
                                    <span className="flex shrink-0 items-center pe-3">
                                        {availability.state === 'checking' && (
                                            <Spinner className="size-4 text-muted-foreground" />
                                        )}
                                        {availability.state === 'available' && (
                                            <span className="flex size-6 items-center justify-center rounded-full bg-emerald-500 text-white">
                                                <Check className="size-4" />
                                            </span>
                                        )}
                                        {availability.state ===
                                            'unavailable' && (
                                            <span className="flex size-6 items-center justify-center rounded-full bg-destructive text-white">
                                                <X className="size-4" />
                                            </span>
                                        )}
                                    </span>
                                )}
                            </div>

                            <div className="min-h-5 text-sm">
                                {errors.username ? (
                                    <InputError message={errors.username} />
                                ) : availability.state === 'available' ? (
                                    <p className="flex items-center gap-1.5 font-medium text-emerald-600 dark:text-emerald-400">
                                        <Check className="size-4" aria-hidden />
                                        {t('That username is available')}
                                    </p>
                                ) : availability.state === 'unavailable' ? (
                                    <p className="flex items-center gap-1.5 font-medium text-destructive">
                                        <X className="size-4" aria-hidden />
                                        {t(
                                            messages[availability.reason] ??
                                                messages.taken,
                                        )}
                                    </p>
                                ) : null}
                            </div>
                        </div>

                        <StepFooter>
                            <Button
                                type="submit"
                                className="rounded-lg px-6"
                                disabled={availability.state !== 'available'}
                                data-test="username-continue"
                            >
                                {processing && <Spinner />}
                                {t('Continue')}
                            </Button>
                        </StepFooter>
                    </>
                )}
            </Form>
        </>
    );
}

Username.layout = {
    title: 'Create your username',
    description:
        'Embark on your creator journey by crafting a unique username that sets you apart from the crowd.',
};
