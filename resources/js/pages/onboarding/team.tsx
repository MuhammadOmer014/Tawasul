import { Form, Head } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import StepFooter from '@/components/onboarding/step-footer';
import StepSection from '@/components/onboarding/step-section';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { skip, store } from '@/routes/onboarding/team';

type Props = {
    companyName: string | null;
    departments: string[];
    suggestions: string[];
};

type Errors = Record<string, string | undefined>;

/**
 * Pull the first error belonging to a repeatable field such as `invites.2`.
 */
function rowError(errors: Errors, field: string): string | undefined {
    return Object.entries(errors).find(([key]) => key.startsWith(field))?.[1];
}

export default function TeamSetup({
    companyName,
    departments,
    suggestions,
}: Props) {
    const [departmentRows, setDepartmentRows] = useState<string[]>(
        departments.length > 0 ? departments : [''],
    );
    const [inviteRows, setInviteRows] = useState<string[]>(['']);

    const addRow = (rows: string[]) => [...rows, ''];

    const setRow = (
        setter: React.Dispatch<React.SetStateAction<string[]>>,
        index: number,
        value: string,
    ) => {
        setter((rows) => rows.map((row, i) => (i === index ? value : row)));
    };

    const removeRow = (
        setter: React.Dispatch<React.SetStateAction<string[]>>,
        index: number,
    ) => {
        setter((rows) => {
            const next = rows.filter((_, i) => i !== index);

            return next.length > 0 ? next : [''];
        });
    };

    const addSuggestion = (name: string) => {
        setDepartmentRows((rows) => {
            if (
                rows.some(
                    (row) => row.trim().toLowerCase() === name.toLowerCase(),
                )
            ) {
                return rows;
            }

            return [...rows.filter((row) => row.trim() !== ''), name];
        });
    };

    const unusedSuggestions = suggestions.filter(
        (suggestion) =>
            !departmentRows.some(
                (row) => row.trim().toLowerCase() === suggestion.toLowerCase(),
            ),
    );

    return (
        <>
            <Head title={t('Set up your team')} />

            <Form {...store.form()} disableWhileProcessing>
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-4">
                            <StepSection title="Departments">
                                <p className="-mt-2 mb-4 text-xs text-muted-foreground">
                                    {companyName
                                        ? t(
                                              "Visitors browse your team by department on :company's profile.",
                                              { company: companyName },
                                          )
                                        : t(
                                              'Visitors browse your team by department on your company profile.',
                                          )}
                                </p>

                                <div className="grid gap-2">
                                    {departmentRows.map((row, index) => (
                                        <div
                                            key={index}
                                            className="flex items-center gap-1.5"
                                        >
                                            <Label
                                                htmlFor={`department-${index}`}
                                                className="sr-only"
                                            >
                                                {t('Department :number', {
                                                    number: index + 1,
                                                })}
                                            </Label>
                                            <Input
                                                id={`department-${index}`}
                                                name={`departments[${index}]`}
                                                value={row}
                                                onChange={(event) =>
                                                    setRow(
                                                        setDepartmentRows,
                                                        index,
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder={t('Sales')}
                                            />
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="shrink-0 text-muted-foreground"
                                                onClick={() =>
                                                    removeRow(
                                                        setDepartmentRows,
                                                        index,
                                                    )
                                                }
                                                aria-label={t(
                                                    'Remove department :number',
                                                    {
                                                        number: index + 1,
                                                    },
                                                )}
                                            >
                                                <X className="size-4" />
                                            </Button>
                                        </div>
                                    ))}
                                    <InputError
                                        message={rowError(
                                            errors,
                                            'departments',
                                        )}
                                    />
                                </div>

                                <div className="mt-3 flex flex-wrap items-center gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setDepartmentRows(addRow)
                                        }
                                    >
                                        <Plus className="size-4" />
                                        {t('Add department')}
                                    </Button>

                                    {unusedSuggestions.map((suggestion) => (
                                        <button
                                            key={suggestion}
                                            type="button"
                                            onClick={() =>
                                                addSuggestion(suggestion)
                                            }
                                            className="rounded-full border border-dashed px-2.5 py-1 text-xs text-muted-foreground transition-colors hover:border-solid hover:bg-accent hover:text-foreground"
                                        >
                                            + {suggestion}
                                        </button>
                                    ))}
                                </div>
                            </StepSection>

                            <StepSection title="Invite teammates">
                                <p className="-mt-2 mb-4 text-xs text-muted-foreground">
                                    {t(
                                        'Each person gets an email to set their password and claim their own card.',
                                    )}
                                </p>

                                <div className="grid gap-2">
                                    {inviteRows.map((row, index) => (
                                        <div
                                            key={index}
                                            className="flex items-center gap-1.5"
                                        >
                                            <Label
                                                htmlFor={`invite-${index}`}
                                                className="sr-only"
                                            >
                                                {t('Teammate email :number', {
                                                    number: index + 1,
                                                })}
                                            </Label>
                                            <Input
                                                id={`invite-${index}`}
                                                name={`invites[${index}]`}
                                                type="email"
                                                value={row}
                                                onChange={(event) =>
                                                    setRow(
                                                        setInviteRows,
                                                        index,
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="teammate@example.com"
                                            />
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="shrink-0 text-muted-foreground"
                                                onClick={() =>
                                                    removeRow(
                                                        setInviteRows,
                                                        index,
                                                    )
                                                }
                                                aria-label={t(
                                                    'Remove teammate :number',
                                                    {
                                                        number: index + 1,
                                                    },
                                                )}
                                            >
                                                <X className="size-4" />
                                            </Button>
                                        </div>
                                    ))}
                                    <InputError
                                        message={rowError(errors, 'invites')}
                                    />
                                </div>

                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="mt-3"
                                    onClick={() => setInviteRows(addRow)}
                                >
                                    <Plus className="size-4" />
                                    {t('Add teammate')}
                                </Button>
                            </StepSection>
                        </div>

                        <StepFooter>
                            <Button
                                type="submit"
                                className="rounded-lg px-6"
                                data-test="team-continue"
                            >
                                {processing && <Spinner />}
                                {t('Continue')}
                            </Button>
                        </StepFooter>
                    </>
                )}
            </Form>

            <Form {...skip.form()} className="mt-5">
                <button
                    type="submit"
                    className="mx-auto block rounded-md px-2 py-1 text-center text-xs text-muted-foreground underline-offset-4 transition-colors hover:text-foreground hover:underline focus-visible:ring-3 focus-visible:ring-ring/40 focus-visible:outline-none"
                >
                    {t('Set this up later')}
                </button>
            </Form>
        </>
    );
}

TeamSetup.layout = {
    title: 'Add your departments and team',
    description:
        'Both are optional. You can add them from the dashboard whenever you are ready.',
};
