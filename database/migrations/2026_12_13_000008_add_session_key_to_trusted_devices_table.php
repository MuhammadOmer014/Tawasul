<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trusted_devices', function (Blueprint $table) {
            // Which sign-in the browser is using, so signing that one out
            // ends its trust too. A keyed hash, never the session id itself.
            $table->char('session_key', 64)->nullable()->after('token_hash')->index();
        });
    }

    public function down(): void
    {
        Schema::table('trusted_devices', function (Blueprint $table) {
            $table->dropColumn('session_key');
        });
    }
};
