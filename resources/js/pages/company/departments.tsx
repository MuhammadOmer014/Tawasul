import { Form, Head, router, usePage } from '@inertiajs/react';
import { Clock, Pencil, Plus, Trash2, Users } from 'lucide-react';
import { useState } from 'react';
import CompanyHeader from '@/components/company/company-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { locale, t } from '@/lib/i18n';
import {
    destroy,
    hours as saveHours,
    index,
    store,
    update,
} from '@/routes/company/departments';

type Day = {
    day: number;
    isClosed: boolean;
    opensAt: string | null;
    closesAt: string | null;
};

type Department = {
    id: number;
    name: string;
    members: string[];
    hours: Day[];
    hasSchedule: boolean;
};

type Props = {
    company: { name: string };
    departments: Department[];
    unassigned: number;
};

/** Weekday names, Monday first. 1 January 2024 was a Monday. */
function weekdays(): string[] {
    const format = new Intl.DateTimeFormat(locale(), { weekday: 'long' });

    return Array.from({ length: 7 }, (_, index) =>
        format.format(new Date(2024, 0, 1 + index)),
    );
}

/** A department's week; open days default to 9 to 5 when first ticked. */
function ScheduleForm({ department }: { department: Department }) {
    const names = weekdays();
    const [week, setWeek] = useState<Day[]>(() =>
        department.hasSchedule
            ? department.hours
            : department.hours.map((day) => ({
                  ...day,
                  isClosed: day.day > 4,
                  opensAt: day.day > 4 ? null : '09:00',
                  closesAt: day.day > 4 ? null : '17:00',
              })),
    );

    const change = (index: number, patch: Partial<Day>) =>
        setWeek((days) =>
            days.map((day, at) => (at === index ? { ...day, ...patch } : day)),
        );

    return (
        <Form
            {...saveHours.form(department.id)}
            options={{ preserveScroll: true }}
            disableWhileProcessing
            transform={(data) => ({
                apply: data.apply === '1',
                days: week.map((day) => ({
                    day: day.day,
                    is_closed: day.isClosed,
                    opens_at: day.isClosed ? null : day.opensAt,
                    closes_at: day.isClosed ? null : day.closesAt,
                })),
            })}
            className="grid gap-3"
        >
            {({ processing, errors }) => (
                <>
                    <ul className="grid gap-2">
                        {week.map((day, at) => (
                            <li
                                key={day.day}
                                className="flex flex-wrap items-center gap-3"
                            >
                                <label className="flex w-36 items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={!day.isClosed}
                                        onChange={(event) =>
                                            change(at, {
                                                isClosed: !event.target.checked,
                                                opensAt: day.opensAt ?? '09:00',
                                                closesAt:
                                                    day.closesAt ?? '17:00',
                                            })
                                        }
                                        className="size-4 rounded border-input"
                                    />
                                    {names[day.day]}
                                </label>

                                {day.isClosed ? (
                                    <span className="text-sm text-muted-foreground">
                                        {t('Closed')}
                                    </span>
                                ) : (
                                    <span className="flex items-center gap-2">
                                        <Input
                                            type="time"
                                            aria-label={t(':day opens', {
                                                day: names[day.day],
                                            })}
                                            value={day.opensAt ?? ''}
                                            onChange={(event) =>
                                                change(at, {
                                                    opensAt: event.target.value,
                                                })
                                            }
                                            className="w-32"
                                        />
                                        <span className="text-muted-foreground">
                                            –
                                        </span>
                                        <Input
                                            type="time"
                                            aria-label={t(':day closes', {
                                                day: names[day.day],
                                            })}
                                            value={day.closesAt ?? ''}
                                            onChange={(event) =>
                                                change(at, {
                                                    closesAt:
                                                        event.target.value,
                                                })
                                            }
                                            className="w-32"
                                        />
                                    </span>
                                )}
                                <InputError
                                    message={
                                        (errors as Record<string, string>)[
                                            `days.${at}.closes_at`
                                        ]
                                    }
                                />
                            </li>
                        ))}
                    </ul>

                    <div className="flex flex-wrap items-center justify-between gap-3 border-t pt-3">
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                name="apply"
                                value="1"
                                defaultChecked
                                disabled={department.members.length === 0}
                                className="size-4 rounded border-input"
                            />
                            {department.members.length === 0
                                ? t('Nobody in this department yet')
                                : t(
                                      'Copy to the cards of :count people in it',
                                      { count: department.members.length },
                                  )}
                        </label>
                        <Button type="submit" size="sm">
                            {processing ? (
                                <Spinner className="size-4" />
                            ) : (
                                <Clock className="size-4" />
                            )}
                            {t('Save schedule')}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

function DepartmentCard({ department }: { department: Department }) {
    const [renaming, setRenaming] = useState(false);
    const [scheduling, setScheduling] = useState(false);

    return (
        <section className="rounded-2xl border bg-card p-5 shadow-xs">
            <div className="flex flex-wrap items-start justify-between gap-3">
                {renaming ? (
                    <Form
                        {...update.form(department.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setRenaming(false)}
                        className="flex flex-wrap items-center gap-2"
                    >
                        {({ processing, errors }) => (
                            <>
                                <Input
                                    name="name"
                                    defaultValue={department.name}
                                    required
                                    aria-label={t('Department name')}
                                    className="w-56"
                                    autoFocus
                                />
                                <Button type="submit" size="sm">
                                    {processing && (
                                        <Spinner className="size-4" />
                                    )}
                                    {t('Save')}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => setRenaming(false)}
                                >
                                    {t('Cancel')}
                                </Button>
                                <InputError message={errors.name} />
                            </>
                        )}
                    </Form>
                ) : (
                    <div>
                        <h2 className="font-medium">{department.name}</h2>
                        <p className="mt-0.5 flex items-center gap-1.5 text-sm text-muted-foreground">
                            <Users className="size-4" aria-hidden />
                            {department.members.length === 0
                                ? t('Nobody yet')
                                : department.members.join(', ')}
                        </p>
                    </div>
                )}

                <div className="flex gap-1">
                    <Button
                        size="sm"
                        variant={scheduling ? 'secondary' : 'outline'}
                        onClick={() => setScheduling((open) => !open)}
                    >
                        <Clock className="size-4" />
                        {department.hasSchedule
                            ? t('Schedule')
                            : t('Set schedule')}
                    </Button>
                    <Button
                        size="sm"
                        variant="ghost"
                        aria-label={t('Rename :name', {
                            name: department.name,
                        })}
                        onClick={() => setRenaming(true)}
                    >
                        <Pencil className="size-4" />
                    </Button>
                    <Button
                        size="sm"
                        variant="ghost"
                        aria-label={t('Delete :name', {
                            name: department.name,
                        })}
                        onClick={() => {
                            if (
                                window.confirm(
                                    t(
                                        'Delete the :name department? Its people stay on the team.',
                                        { name: department.name },
                                    ),
                                )
                            ) {
                                router.delete(destroy.url(department.id), {
                                    preserveScroll: true,
                                });
                            }
                        }}
                    >
                        <Trash2 className="size-4" />
                    </Button>
                </div>
            </div>

            {!scheduling && department.hasSchedule && (
                <p className="mt-3 text-sm text-muted-foreground">
                    {weekdays()
                        .map((name, day) => {
                            const hour = department.hours[day];

                            return hour.isClosed
                                ? null
                                : `${name.slice(0, 3)} ${hour.opensAt}–${hour.closesAt}`;
                        })
                        .filter(Boolean)
                        .join(' · ') || t('Closed all week')}
                </p>
            )}

            {scheduling && (
                <div className="mt-4 border-t pt-4">
                    <ScheduleForm department={department} />
                </div>
            )}
        </section>
    );
}

export default function Departments({
    company,
    departments,
    unassigned,
}: Props) {
    const { props } = usePage();
    const flash = props.flash as { status?: string | null };

    return (
        <>
            <Head title={t('Departments')} />

            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <CompanyHeader
                    name={company.name}
                    subtitle={t(
                        'Group your team and set each department’s working hours. The hours show on their cards and decide when they can be booked.',
                    )}
                    active="departments"
                />

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-lg border bg-card p-3 text-sm font-medium shadow-xs"
                    >
                        {flash.status}
                    </div>
                )}

                <Form
                    {...store.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    disableWhileProcessing
                    className="flex flex-wrap items-end gap-3 rounded-2xl border bg-card p-5 shadow-xs"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid min-w-56 flex-1 gap-2">
                                <Label htmlFor="department-name">
                                    {t('New department')}
                                </Label>
                                <Input
                                    id="department-name"
                                    name="name"
                                    required
                                    placeholder={t('e.g. Sales')}
                                />
                                <InputError message={errors.name} />
                            </div>
                            <Button type="submit">
                                {processing ? (
                                    <Spinner className="size-4" />
                                ) : (
                                    <Plus className="size-4" />
                                )}
                                {t('Add department')}
                            </Button>
                        </>
                    )}
                </Form>

                {departments.length === 0 ? (
                    <p className="rounded-xl border p-10 text-center text-sm text-muted-foreground">
                        {t('No departments yet.')}
                    </p>
                ) : (
                    departments.map((department) => (
                        <DepartmentCard
                            key={department.id}
                            department={department}
                        />
                    ))
                )}

                {unassigned > 0 && (
                    <p className="text-sm text-muted-foreground">
                        {unassigned === 1
                            ? t(
                                  '1 person has no department. Set it from the Team tab.',
                              )
                            : t(
                                  ':count people have no department. Set it from the Team tab.',
                                  { count: unassigned },
                              )}
                    </p>
                )}
            </div>
        </>
    );
}

Departments.layout = {
    breadcrumbs: [{ title: 'Departments', href: index() }],
};
