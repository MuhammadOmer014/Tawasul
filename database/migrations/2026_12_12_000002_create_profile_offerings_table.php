<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a profile sells or offers. Products are ordered, services are
        // booked into the owner's calendar; they share one table because the
        // listing, pricing and editing are the same.
        Schema::create('profile_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['profile_id', 'type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_offerings');
    }
};
