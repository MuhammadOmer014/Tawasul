<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An order request for a product. The item's name and price are
        // copied in, so the order still reads correctly after the owner edits
        // or deletes the product.
        Schema::create('profile_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profile_offering_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('visitor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name', 120);
            $table->decimal('unit_price', 10, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->unsignedSmallInteger('quantity');
            $table->string('name', 120);
            $table->string('email');
            $table->string('phone_country', 4)->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 16)->default('new');
            $table->string('locale', 8)->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'status']);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('profile_offering_id')->nullable()->after('profile_id')
                ->constrained()->nullOnDelete();
            $table->string('service_name', 120)->nullable()->after('profile_offering_id');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('profile_offering_id');
            $table->dropColumn('service_name');
        });

        Schema::dropIfExists('profile_orders');
    }
};
