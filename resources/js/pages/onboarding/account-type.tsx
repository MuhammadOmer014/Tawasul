import { Form, Head } from '@inertiajs/react';
import { Briefcase, Check, Heart, Star, UserRound } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import StepFooter from '@/components/onboarding/step-footer';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { store } from '@/routes/onboarding/account-type';
import type { AccountTypeOption } from '@/types';

const icons: Record<string, LucideIcon> = {
    'user-round': UserRound,
    briefcase: Briefcase,
    heart: Heart,
    star: Star,
};

type Props = {
    accountTypes: AccountTypeOption[];
    selected: string | null;
};

export default function AccountType({ accountTypes, selected }: Props) {
    const [choice, setChoice] = useState(selected ?? '');

    return (
        <>
            <Head title={t('Choose your account type')} />

            <Form {...store.form()} disableWhileProcessing>
                {({ processing, errors }) => (
                    <>
                        <div
                            role="radiogroup"
                            aria-label={t('Account type')}
                            className="grid min-h-[22rem] content-center gap-4 sm:grid-cols-2 md:gap-6"
                        >
                            {accountTypes.map((option) => {
                                const Icon = icons[option.icon] ?? UserRound;
                                const isChecked = choice === option.value;

                                return (
                                    <label
                                        key={option.value}
                                        className={cn(
                                            'relative cursor-pointer rounded-2xl border-2 p-6 transition-all duration-300 md:p-8',
                                            'has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-select/40',
                                            isChecked
                                                ? 'border-select bg-select-soft/60 shadow-lg shadow-select/10'
                                                : 'hover:border-foreground/25 hover:shadow-md',
                                        )}
                                    >
                                        <input
                                            type="radio"
                                            name="account_type"
                                            value={option.value}
                                            checked={isChecked}
                                            onChange={() =>
                                                setChoice(option.value)
                                            }
                                            className="sr-only"
                                        />

                                        {isChecked && (
                                            <span
                                                aria-hidden
                                                className="absolute end-3.5 top-3.5 flex size-5 items-center justify-center rounded-full bg-select text-select-foreground"
                                            >
                                                <Check className="size-3" />
                                            </span>
                                        )}

                                        <span
                                            className={cn(
                                                'flex size-14 items-center justify-center rounded-xl transition-colors',
                                                isChecked
                                                    ? 'bg-select text-select-foreground'
                                                    : 'bg-muted text-foreground',
                                            )}
                                        >
                                            <Icon
                                                className="size-7"
                                                aria-hidden
                                            />
                                        </span>

                                        <span className="mt-5 block text-xl font-bold tracking-tight sm:text-2xl">
                                            {option.label}
                                        </span>
                                        <span className="mt-2 block text-sm leading-relaxed text-muted-foreground">
                                            {option.description}
                                        </span>
                                    </label>
                                );
                            })}
                        </div>

                        <InputError
                            message={errors.account_type}
                            className="mt-3"
                        />

                        <StepFooter>
                            <Button
                                type="submit"
                                className="rounded-lg px-6"
                                disabled={choice === ''}
                                data-test="account-type-continue"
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

AccountType.layout = {
    title: 'Choose your account type',
    description:
        'Select the kind of account you are creating. This decides which tools you get.',
    width: 'wide',
};
