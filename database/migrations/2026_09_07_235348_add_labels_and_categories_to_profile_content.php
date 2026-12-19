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
        Schema::table('profile_links', function (Blueprint $table) {
            if (! Schema::hasColumn('profile_links', 'label')) {
                // A custom link has no platform to take its name from, so it
                // carries its own.
                $table->string('label')->nullable()->after('platform');
            }

            // The foreign key on profile_id leans on the composite unique for
            // its index, so it needs one of its own before that can go.
            $table->index('profile_id', 'profile_links_profile_id_index');
        });

        Schema::table('profile_links', function (Blueprint $table) {
            // One row per platform was too strict: someone may keep two shops,
            // two channels, or several plain links that all sit under
            // "custom". Order is what the page reads, not uniqueness.
            $table->dropUnique('profile_links_profile_id_platform_unique');
        });

        Schema::table('profile_media', function (Blueprint $table) {
            if (! Schema::hasColumn('profile_media', 'category')) {
                // Groups a gallery or a downloads list into sections. Free
                // text rather than a lookup table: the sections belong to the
                // owner, and a fixed list would be wrong for most of them.
                $table->string('category')->nullable()->after('title');
                $table->index(['profile_id', 'category']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profile_media', function (Blueprint $table) {
            $table->dropIndex(['profile_id', 'category']);
            $table->dropColumn('category');
        });

        Schema::table('profile_links', function (Blueprint $table) {
            $table->unique(['profile_id', 'platform']);
        });

        Schema::table('profile_links', function (Blueprint $table) {
            $table->dropIndex('profile_links_profile_id_index');
            $table->dropColumn('label');
        });
    }
};
