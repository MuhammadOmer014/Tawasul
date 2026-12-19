<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bookings now wait for the owner to confirm them, and remember the language
 * they were made in so the emails about them arrive in it too.
 *
 * Existing bookings keep the status they have.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('status')->default('pending')->change();
            $table->string('locale', 8)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('status')->default('confirmed')->change();
            $table->dropColumn('locale');
        });
    }
};
