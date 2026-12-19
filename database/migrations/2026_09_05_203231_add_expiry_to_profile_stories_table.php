<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_stories', function (Blueprint $table) {
            // A story is over a day after it was posted. Stored rather than
            // computed so an owner could later be given a longer window.
            $table->timestamp('expires_at')->nullable()->after('position');
            $table->index('expires_at');
        });

        // Anything already seeded predates the column, so give it a full day
        // from now rather than leaving it live forever.
        DB::table('profile_stories')->whereNull('expires_at')->update([
            'expires_at' => now()->addDay(),
        ]);
    }

    public function down(): void
    {
        Schema::table('profile_stories', function (Blueprint $table) {
            $table->dropIndex(['expires_at']);
            $table->dropColumn('expires_at');
        });
    }
};
