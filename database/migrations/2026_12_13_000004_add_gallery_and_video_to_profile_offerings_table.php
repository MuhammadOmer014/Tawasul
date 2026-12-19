<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * More than one picture of a product or service, and a video: uploaded, or a
 * YouTube or Vimeo link. image_path stays the main picture.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_offerings', function (Blueprint $table) {
            $table->json('gallery')->nullable()->after('image_path');
            $table->string('video_path')->nullable()->after('gallery');
            $table->string('video_url', 500)->nullable()->after('video_path');
        });
    }

    public function down(): void
    {
        Schema::table('profile_offerings', function (Blueprint $table) {
            $table->dropColumn(['gallery', 'video_path', 'video_url']);
        });
    }
};
