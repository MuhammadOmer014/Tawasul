<?php

namespace App\Console\Commands;

use App\Support\AppointmentReminders;
use Illuminate\Console\Command;

/**
 * Email bookers about confirmed appointments: once the day before and again
 * shortly before it starts. Safe to run as often as you like; each reminder
 * goes out once.
 */
class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:remind';

    protected $description = 'Email bookers a reminder the day before and shortly before each confirmed appointment';

    public function handle(): int
    {
        $sent = AppointmentReminders::sendDue();

        $this->info($sent === 1 ? 'Sent 1 reminder.' : "Sent {$sent} reminders.");

        return self::SUCCESS;
    }
}
