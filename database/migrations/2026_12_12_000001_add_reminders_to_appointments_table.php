<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When each reminder went out, so the scheduler never sends one twice.
 * Moving an appointment clears both, so the new time is reminded too.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable()->after('locale');
            $table->timestamp('reminded_soon_at')->nullable()->after('reminded_at');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['reminded_at', 'reminded_soon_at']);
        });
    }
};
