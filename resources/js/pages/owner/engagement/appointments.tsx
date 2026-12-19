import { Form, Head, router, usePage } from '@inertiajs/react';
import {
    BellRing,
    CalendarClock,
    CalendarPlus,
    Check,
    CheckCheck,
    MoreHorizontal,
    X,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index, remind, update } from '@/routes/owner/appointments';

type OwnerAppointment = {
    id: number;
    date: string;
    time: string;
    isPast: boolean;
    status: string;
    name: string | null;
    email: string | null;
    phone: string | null;
    bookedWithAccount: boolean;
    service: string | null;
    scheduledDate: string;
    scheduledTime: string;
    googleCalendarUrl: string;
};

const tone: Record<string, string> = {
    pending: 'bg-warning-soft text-warning',
    confirmed: 'bg-success-soft text-success',
    cancelled: 'bg-danger-soft text-danger',
    completed: 'bg-muted text-muted-foreground',
};

/** Status values from the server, in words. */
const STATUS_LABELS: Record<string, string> = {
    pending: 'Awaiting confirmation',
    confirmed: 'Confirmed',
    cancelled: 'Cancelled',
    completed: 'Completed',
};

/**
 * Set an appointment's status from a menu, where a form cannot live.
 */
function setStatus(id: number, status: string): void {
    router.patch(update.url(id), { status }, { preserveScroll: true });
}

/**
 * A one-button form that sets the appointment's status.
 */
function StatusButton({
    id,
    status,
    label,
    variant = 'ghost',
}: {
    id: number;
    status: string;
    label: string;
    variant?: 'ghost' | 'default';
}) {
    return (
        <Form {...update.form(id)} options={{ preserveScroll: true }}>
            {({ processing }) => (
                <>
                    <input type="hidden" name="status" value={status} />
                    <Button
                        type="submit"
                        size="sm"
                        variant={variant}
                        disabled={processing}
                    >
                        {processing ? (
                            <Spinner className="size-4" />
                        ) : (
                            status === 'confirmed' && (
                                <Check className="size-4" />
                            )
                        )}
                        {label}
                    </Button>
                </>
            )}
        </Form>
    );
}

export default function Appointments({
    appointments,
}: {
    appointments: OwnerAppointment[];
}) {
    const { props } = usePage();
    const flash = props.flash as { status?: string | null };
    const [moving, setMoving] = useState<OwnerAppointment | null>(null);

    // Today in the owner's browser, the earliest day a booking can move to.
    const today = new Date().toLocaleDateString('en-CA');

    return (
        <>
            <Head title={t('Appointments')} />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {t('Appointments')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'Slots people have taken in your calendar. Confirm a booking, or move it to another time: the booker is told by email either way.',
                        )}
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

                <div className="overflow-hidden rounded-2xl border bg-card shadow-xs">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{t('When')}</TableHead>
                                <TableHead>{t('Who')}</TableHead>
                                <TableHead>{t('Contact')}</TableHead>
                                <TableHead>{t('Status')}</TableHead>
                                <TableHead />
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {appointments.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={5}
                                        className="py-10 text-center text-muted-foreground"
                                    >
                                        {t('Nobody has booked yet.')}
                                    </TableCell>
                                </TableRow>
                            )}

                            {appointments.map((appointment) => {
                                const open =
                                    appointment.status === 'pending' ||
                                    appointment.status === 'confirmed';

                                return (
                                    <TableRow
                                        key={appointment.id}
                                        className={cn(
                                            appointment.isPast && 'opacity-60',
                                        )}
                                    >
                                        <TableCell>
                                            <span className="block font-medium">
                                                {appointment.date}
                                            </span>
                                            <span className="block text-xs text-muted-foreground">
                                                {appointment.time}
                                            </span>
                                            {appointment.service && (
                                                <span className="mt-1 inline-block rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary">
                                                    {appointment.service}
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {appointment.name ?? '—'}
                                            {!appointment.bookedWithAccount && (
                                                <span className="block text-xs text-muted-foreground">
                                                    {t('Booked as a guest')}
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            <span className="block text-sm">
                                                {appointment.email ?? '—'}
                                            </span>
                                            <span className="block text-xs text-muted-foreground">
                                                {appointment.phone ?? '—'}
                                            </span>
                                        </TableCell>
                                        <TableCell>
                                            <Badge
                                                variant="secondary"
                                                className={
                                                    tone[appointment.status]
                                                }
                                            >
                                                {t(
                                                    STATUS_LABELS[
                                                        appointment.status
                                                    ] ?? appointment.status,
                                                )}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex items-center justify-end gap-2">
                                                {appointment.status ===
                                                'pending' ? (
                                                    <StatusButton
                                                        id={appointment.id}
                                                        status="confirmed"
                                                        label={t('Confirm')}
                                                        variant="default"
                                                    />
                                                ) : (
                                                    appointment.status ===
                                                        'confirmed' && (
                                                        <Button
                                                            asChild
                                                            size="sm"
                                                            variant="outline"
                                                        >
                                                            <a
                                                                href={
                                                                    appointment.googleCalendarUrl
                                                                }
                                                                target="_blank"
                                                                rel="noreferrer"
                                                            >
                                                                <CalendarPlus className="size-4" />
                                                                {t(
                                                                    'Google Calendar',
                                                                )}
                                                            </a>
                                                        </Button>
                                                    )
                                                )}

                                                {appointment.status !==
                                                    'cancelled' && (
                                                    <DropdownMenu>
                                                        <DropdownMenuTrigger
                                                            asChild
                                                        >
                                                            <Button
                                                                size="icon"
                                                                variant="ghost"
                                                                className="size-8"
                                                                aria-label={t(
                                                                    'More actions',
                                                                )}
                                                            >
                                                                <MoreHorizontal className="size-4" />
                                                            </Button>
                                                        </DropdownMenuTrigger>
                                                        <DropdownMenuContent align="end">
                                                            {open &&
                                                                !appointment.isPast && (
                                                                    <DropdownMenuItem
                                                                        onSelect={() =>
                                                                            setMoving(
                                                                                appointment,
                                                                            )
                                                                        }
                                                                    >
                                                                        <CalendarClock />
                                                                        {t(
                                                                            'Reschedule',
                                                                        )}
                                                                    </DropdownMenuItem>
                                                                )}
                                                            {appointment.status !==
                                                                'confirmed' && (
                                                                <DropdownMenuItem
                                                                    asChild
                                                                >
                                                                    <a
                                                                        href={
                                                                            appointment.googleCalendarUrl
                                                                        }
                                                                        target="_blank"
                                                                        rel="noreferrer"
                                                                    >
                                                                        <CalendarPlus />
                                                                        {t(
                                                                            'Add to Google Calendar',
                                                                        )}
                                                                    </a>
                                                                </DropdownMenuItem>
                                                            )}
                                                            {appointment.status ===
                                                                'confirmed' &&
                                                                !appointment.isPast &&
                                                                appointment.email && (
                                                                    <DropdownMenuItem
                                                                        onSelect={() =>
                                                                            router.post(
                                                                                remind.url(
                                                                                    appointment.id,
                                                                                ),
                                                                                {},
                                                                                {
                                                                                    preserveScroll: true,
                                                                                },
                                                                            )
                                                                        }
                                                                    >
                                                                        <BellRing />
                                                                        {t(
                                                                            'Send reminder',
                                                                        )}
                                                                    </DropdownMenuItem>
                                                                )}
                                                            {appointment.status ===
                                                                'confirmed' && (
                                                                <DropdownMenuItem
                                                                    onSelect={() =>
                                                                        setStatus(
                                                                            appointment.id,
                                                                            'completed',
                                                                        )
                                                                    }
                                                                >
                                                                    <CheckCheck />
                                                                    {t(
                                                                        'Mark as completed',
                                                                    )}
                                                                </DropdownMenuItem>
                                                            )}
                                                            <DropdownMenuSeparator />
                                                            <DropdownMenuItem
                                                                variant="destructive"
                                                                onSelect={() =>
                                                                    setStatus(
                                                                        appointment.id,
                                                                        'cancelled',
                                                                    )
                                                                }
                                                            >
                                                                <X />
                                                                {t(
                                                                    'Cancel booking',
                                                                )}
                                                            </DropdownMenuItem>
                                                        </DropdownMenuContent>
                                                    </DropdownMenu>
                                                )}
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                        </TableBody>
                    </Table>
                </div>
            </div>

            <Dialog
                open={moving !== null}
                onOpenChange={(isOpen) => !isOpen && setMoving(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('Move appointment')}</DialogTitle>
                        <DialogDescription>
                            {moving &&
                                t(
                                    'Pick a new time for :name. They will get an email with the new time, and the booking counts as confirmed.',
                                    { name: moving.name ?? t('the booker') },
                                )}
                        </DialogDescription>
                    </DialogHeader>

                    {moving && (
                        <Form
                            {...update.form(moving.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setMoving(null)}
                            className="grid gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="move-date">
                                                {t('Date')}
                                            </Label>
                                            <Input
                                                id="move-date"
                                                type="date"
                                                name="date"
                                                min={today}
                                                defaultValue={
                                                    moving.scheduledDate
                                                }
                                                required
                                            />
                                            <InputError message={errors.date} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="move-time">
                                                {t('Time')}
                                            </Label>
                                            <Input
                                                id="move-time"
                                                type="time"
                                                name="time"
                                                step={300}
                                                defaultValue={
                                                    moving.scheduledTime
                                                }
                                                required
                                            />
                                            <InputError message={errors.time} />
                                        </div>
                                    </div>

                                    <DialogFooter>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setMoving(null)}
                                        >
                                            {t('Cancel')}
                                        </Button>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing && (
                                                <Spinner className="size-4" />
                                            )}
                                            {t('Save and email booker')}
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

Appointments.layout = {
    breadcrumbs: [{ title: 'Appointments', href: index() }],
};
