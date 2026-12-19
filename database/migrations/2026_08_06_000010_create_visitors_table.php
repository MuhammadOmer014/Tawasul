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
        // People who sign in to interact with a public profile. Deliberately
        // separate from users: a visitor owns no card and must never be pulled
        // into the owner onboarding flow.
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32);
            $table->string('provider_id');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('avatar_url')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->unique(['provider', 'provider_id']);
        });

        Schema::table('profile_post_comments', function (Blueprint $table) {
            $table->foreignId('visitor_id')->nullable()->after('profile_post_id')
                ->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profile_post_comments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visitor_id');
        });

        Schema::dropIfExists('visitors');
    }
};
