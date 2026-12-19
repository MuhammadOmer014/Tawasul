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
            $table->boolean('is_available')->default(false)->after('is_active');
            $table->string('location')->nullable()->after('phone_number');
        });

        Schema::create('profile_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 32);
            $table->string('url');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['profile_id', 'platform']);
        });

        Schema::create('profile_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            // 0 = Monday through 6 = Sunday, matching how the week reads.
            $table->unsignedTinyInteger('day');
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->unique(['profile_id', 'day']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_hours');
        Schema::dropIfExists('profile_links');

        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['is_available', 'location']);
        });
    }
};
