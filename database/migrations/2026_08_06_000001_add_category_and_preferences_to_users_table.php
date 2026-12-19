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
            // Picked during onboarding, before any profile exists, then copied
            // onto the profile and the company when they are created.
            $table->string('category')->nullable()->after('account_type');
            $table->boolean('notifications_enabled')->default(true)->after('locale');
            $table->boolean('newsletter_enabled')->default(false)->after('notifications_enabled');
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->string('category')->nullable()->after('company_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['category', 'notifications_enabled', 'newsletter_enabled']);
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
