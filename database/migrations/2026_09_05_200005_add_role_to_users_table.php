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
        Schema::table('users', function (Blueprint $table) {
            // What someone may do, as opposed to account_type, which is the
            // shape of the card they carry.
            $table->string('role')->default('user')->after('username');

            // Set by a super admin. Distinct from a card being blocked: this
            // shuts the person out entirely, whatever cards they hold.
            $table->timestamp('blocked_at')->nullable()->after('role');

            $table->index('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'blocked_at']);
        });
    }
};
