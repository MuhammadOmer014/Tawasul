<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who watched a story, and how many times.
 *
 * One row per viewer per story. A signed-in visitor is known by name; anyone
 * else is a guest, told apart by a random id kept in a cookie. Rows go with
 * the story.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_story_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_story_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visitor_id')->nullable()->constrained()->nullOnDelete();
            // "visitor:12" or "guest:<uuid>": one viewer, however they came.
            $table->string('viewer_key', 64);
            $table->unsignedInteger('views')->default(1);
            $table->timestamp('first_viewed_at');
            $table->timestamp('last_viewed_at');

            $table->unique(['profile_story_id', 'viewer_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_story_views');
    }
};
