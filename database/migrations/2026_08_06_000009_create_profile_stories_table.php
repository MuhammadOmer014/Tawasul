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
        Schema::create('profile_stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('author_name');
            $table->string('path')->nullable();
            $table->string('caption')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('profile_post_comments', function (Blueprint $table) {
            // Comments arrive from anyone who taps the card, so like reviews
            // they wait for the owner before appearing.
            $table->boolean('is_published')->default(false)->after('body');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profile_post_comments', function (Blueprint $table) {
            $table->dropColumn('is_published');
        });

        Schema::dropIfExists('profile_stories');
    }
};
