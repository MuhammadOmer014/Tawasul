<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Likes and saves were kept on the device, so they vanished on another
        // browser and could not be counted. Both now belong to a visitor.
        Schema::create('profile_post_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visitor_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['profile_post_id', 'visitor_id']);
        });

        Schema::create('profile_post_saves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visitor_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['profile_post_id', 'visitor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_post_saves');
        Schema::dropIfExists('profile_post_likes');
    }
};
