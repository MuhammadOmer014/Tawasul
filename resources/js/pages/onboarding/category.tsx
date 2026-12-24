import { Form, Head } from '@inertiajs/react';
import { Check, Plus, Search, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import InputError from '@/components/input-error';
import StepFooter from '@/components/onboarding/step-footer';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { store } from '@/routes/onboarding/category';

type Props = {
    question: string;
    categories: string[];
    /** How many to show before "Show all". */
    shownFirst: number;
    /** Industries for a business, rather than professions. */
    isCompany: boolean;
    selected: string | null;
};

/** Lower case without accents, so "cafe" finds "Café". */
function fold(text: string): string {
    return text.normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase();
}

export default function Category({
    question,
    categories,
    shownFirst,
    isCompany,
    selected,
}: Props) {
    const [choice, setChoice] = useState(selected ?? '');
    const [search, setSearch] = useState('');
    const [showAll, setShowAll] = useState(false);

    const query = fold(search.trim());

    const matches = useMemo(
        () =>
            query === ''
                ? categories
                : categories.filter(
                      (category) =>
                          fold(t(category)).includes(query) ||
                          fold(category).includes(query),
                  ),
        [categories, query],
    );

    const folded = query === '' && !showAll && categories.length > shownFirst;
    let shown = folded ? categories.slice(0, shownFirst) : matches;

    const typed = search.trim().replace(/\s+/g, ' ');

    // What was picked stays in view when it is folded away, and a typed
    // choice shows as picked while its words are still in the search.
    if (
        choice !== '' &&
        !shown.includes(choice) &&
        (query === '' || choice === typed)
    ) {
        shown = [...shown, choice];
    }

    // Only when the list has nothing for it, so a search that finds
    // something is not answered with an offer to use the search itself.
    const offerTyped =
        typed !== '' &&
        matches.length === 0 &&
        !categories.some(
            (category) =>
                fold(category) === fold(typed) ||
                fold(t(category)) === fold(typed),
        );

    return (
        <>
            <Head title={t('Select your category')} />

            <Form {...store.form()} disableWhileProcessing>
                {({ processing, errors }) => (
                    <>
                        <div className="flex min-h-[26rem] flex-col justify-center">
                            <div className="text-center">
                                <h2 className="text-2xl font-bold tracking-tight text-balance sm:text-3xl md:text-4xl">
                                    {question}
                                </h2>
                                <p className="mt-3 text-sm text-muted-foreground sm:text-base">
                                    {t(
                                        'This helps us personalise your experience',
                                    )}
                                </p>
                            </div>

                            <div className="relative mx-auto mt-8 w-full max-w-md">
                                <Search
                                    className="pointer-events-none absolute start-4 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                                    aria-hidden
                                />
                                <input
                                    type="search"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    onKeyDown={(event) => {
                                        // Enter picks the only match, or what
                                        // was typed, instead of sending the form.
                                        if (event.key !== 'Enter') {
                                            return;
                                        }

                                        event.preventDefault();

                                        if (matches.length === 1) {
                                            setChoice(matches[0]);
                                        } else if (
                                            matches.length === 0 &&
                                            offerTyped
                                        ) {
                                            setChoice(typed);
                                        }
                                    }}
                                    placeholder={
                                        isCompany
                                            ? t('Search categories')
                                            : t('Search professions')
                                    }
                                    aria-label={
                                        isCompany
                                            ? t('Search categories')
                                            : t('Search professions')
                                    }
                                    maxLength={60}
                                    autoComplete="off"
                                    className="h-12 w-full rounded-full border border-input bg-background ps-11 pe-11 text-base shadow-xs transition-colors outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/20 sm:text-sm [&::-webkit-search-cancel-button]:hidden"
                                />
                                {search !== '' && (
                                    <button
                                        type="button"
                                        onClick={() => setSearch('')}
                                        aria-label={t('Clear search')}
                                        className="absolute end-2 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
                                    >
                                        <X className="size-4" />
                                    </button>
                                )}
                            </div>

                            <input
                                type="hidden"
                                name="category"
                                value={choice}
                            />

                            <div
                                role="radiogroup"
                                aria-label={question}
                                className="mt-6 flex flex-wrap justify-center gap-2.5 sm:gap-3"
                            >
                                {shown.map((category) => {
                                    const isChecked = choice === category;

                                    return (
                                        <label
                                            key={category}
                                            className={cn(
                                                'inline-flex cursor-pointer items-center gap-2 rounded-full px-5 py-3 text-sm font-medium transition-all duration-200',
                                                'has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-select/40',
                                                isChecked
                                                    ? 'bg-select text-select-foreground shadow-lg shadow-select/20'
                                                    : 'bg-muted text-foreground hover:bg-accent hover:shadow-md',
                                            )}
                                        >
                                            <input
                                                type="radio"
                                                // The choice is sent by the
                                                // field below, which stays
                                                // even when a search hides it.
                                                name="category-option"
                                                value={category}
                                                checked={isChecked}
                                                onChange={() =>
                                                    setChoice(category)
                                                }
                                                className="sr-only"
                                            />
                                            {t(category)}
                                            {isChecked && (
                                                <Check
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                            )}
                                        </label>
                                    );
                                })}

                                {/* Nothing fits: their own words will do. */}
                                {offerTyped && choice !== typed && (
                                    <button
                                        type="button"
                                        onClick={() => setChoice(typed)}
                                        className="inline-flex items-center gap-2 rounded-full border border-dashed border-strong px-5 py-3 text-sm font-medium transition-colors hover:bg-muted focus-visible:ring-3 focus-visible:ring-ring/30 focus-visible:outline-none"
                                    >
                                        <Plus className="size-4" aria-hidden />
                                        {t('Use “:search”', { search: typed })}
                                    </button>
                                )}
                            </div>

                            {query !== '' && matches.length === 0 && (
                                <p className="mt-4 text-center text-sm text-muted-foreground">
                                    {t('Nothing matches “:search”.', {
                                        search: typed,
                                    })}
                                </p>
                            )}

                            {query === '' && categories.length > shownFirst && (
                                <div className="mt-5 text-center">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => setShowAll(!showAll)}
                                    >
                                        {showAll
                                            ? t('Show fewer')
                                            : t('Show all :count', {
                                                  count: categories.length,
                                              })}
                                    </Button>
                                </div>
                            )}

                            {choice !== '' && (
                                <p className="mt-6 text-center text-xs text-muted-foreground sm:text-sm">
                                    {t('Selected: :choice', {
                                        choice: (
                                            <span className="font-semibold text-foreground">
                                                {t(choice)}
                                            </span>
                                        ),
                                    })}
                                </p>
                            )}

                            <InputError
                                message={errors.category}
                                className="mt-4 text-center"
                            />
                        </div>

                        <StepFooter>
                            <Button
                                type="submit"
                                className="rounded-lg px-6"
                                disabled={choice === ''}
                                data-test="category-continue"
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

Category.layout = {
    title: 'Select your category',
    description:
        'Help us understand your area of focus to personalise your experience.',
    width: 'wide',
};
