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
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('phone_country', 8)->nullable()->after('about');
            $table->string('phone_number', 32)->nullable()->after('phone_country');

            // A profile picture is either an upload (avatar_path) or a
            // generated avatar identified by its style and seed.
            $table->string('avatar_style', 32)->nullable()->after('avatar_path');
            $table->string('avatar_seed', 64)->nullable()->after('avatar_style');
            $table->string('avatar_background', 32)->nullable()->after('avatar_seed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn([
                'phone_country',
                'phone_number',
                'avatar_style',
                'avatar_seed',
                'avatar_background',
            ]);
        });
    }
};
