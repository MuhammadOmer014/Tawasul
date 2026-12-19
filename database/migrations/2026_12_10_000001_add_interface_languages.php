<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The language the app speaks: one default for everybody, which each
     * person may override for themselves.
     *
     * Separate from users.locale, which is the language of their card.
     */
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            // Null follows the site default, so changing that reaches everyone
            // who never picked a language of their own.
            $table->string('interface_locale', 5)->nullable()->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('interface_locale');
        });

        Schema::dropIfExists('app_settings');
    }
};
