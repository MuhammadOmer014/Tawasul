import { Form, Head } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useState } from 'react';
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
    selected: string | null;
};

export default function Category({ question, categories, selected }: Props) {
    const [choice, setChoice] = useState(selected ?? '');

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

                            <div
                                role="radiogroup"
                                aria-label={question}
                                className="mt-10 flex flex-wrap justify-center gap-2.5 sm:gap-3"
                            >
                                {categories.map((category) => {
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
                                                name="category"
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
                            </div>

                            {choice !== '' && (
                                <p className="mt-6 text-center text-xs text-muted-foreground sm:text-sm">
                                    {t('Selected: :choice', {
                                        choice: (
                                            <span className="font-semibold text-foreground">
                                                {choice}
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
