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
        Schema::create('profile_polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('question');
            // Null runs forever; a past date leaves the results readable but
            // closes voting.
            $table->dateTime('expires_at')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('profile_poll_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_poll_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('profile_poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profile_poll_option_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visitor_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // One vote each. The database is what enforces it, not a lookup
            // before the insert.
            $table->unique(['profile_poll_id', 'visitor_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_poll_votes');
        Schema::dropIfExists('profile_poll_options');
        Schema::dropIfExists('profile_polls');
    }
};
