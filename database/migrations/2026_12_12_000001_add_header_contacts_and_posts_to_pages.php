<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The header (a logo over the existing cover) and the buttons a
        // visitor taps to reach whoever runs the page.
        Schema::table('pages', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('cover_path');
            $table->string('phone', 40)->nullable()->after('logo_path');
            $table->string('whatsapp', 40)->nullable()->after('phone');
            $table->string('email')->nullable()->after('whatsapp');
            $table->string('website')->nullable()->after('email');
            $table->string('address')->nullable()->after('website');
        });

        Schema::create('page_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->string('image_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_posts');

        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['logo_path', 'phone', 'whatsapp', 'email', 'website', 'address']);
        });
    }
};
