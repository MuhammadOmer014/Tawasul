<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            // Booking no longer needs an account: someone can leave their
            // details instead, so the visitor is now optional.
            $table->foreignId('visitor_id')->nullable()->change();

            // Kept on the appointment even when a visitor signed in, so the
            // owner's list reads the same whichever way it was booked.
            $table->string('guest_name')->nullable()->after('visitor_id');
            $table->string('guest_email')->nullable()->after('guest_name');
            $table->string('guest_phone_country')->nullable()->after('guest_email');
            $table->string('guest_phone')->nullable()->after('guest_phone_country');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn([
                'guest_name', 'guest_email', 'guest_phone_country', 'guest_phone',
            ]);
        });
    }
};
