<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Before owners could confirm bookings, every booking was stored as
 * "confirmed" the moment it was made. Upcoming ones go back to pending, so
 * the owner confirms them (and the booker is emailed) like any new booking.
 * Past bookings are history and stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('appointments')
            ->where('status', 'confirmed')
            ->where('scheduled_at', '>', now())
            ->update(['status' => 'pending']);
    }

    public function down(): void
    {
        // Which bookings were auto-confirmed is not recorded, so there is
        // nothing safe to put back.
    }
};
