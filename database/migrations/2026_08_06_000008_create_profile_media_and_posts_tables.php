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
        Schema::create('profile_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16); // image | video | file
            $table->string('title');
            // Either an upload on the public disk or an external address.
            $table->string('path')->nullable();
            $table->string('url')->nullable();
            $table->string('duration', 16)->nullable();
            $table->string('file_size', 16)->nullable();
            $table->string('extension', 8)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('profile_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->text('caption');
            $table->string('path')->nullable();
            $table->unsignedInteger('likes_count')->default(0);
            $table->timestamps();
        });

        Schema::create('profile_post_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_post_id')->constrained()->cascadeOnDelete();
            $table->string('author_name');
            $table->text('body');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_post_comments');
        Schema::dropIfExists('profile_posts');
        Schema::dropIfExists('profile_media');
    }
};
