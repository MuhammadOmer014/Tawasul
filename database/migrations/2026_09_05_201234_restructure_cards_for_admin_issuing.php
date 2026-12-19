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
        Schema::table('cards', function (Blueprint $table) {
            // A card is issued to an address before anyone holds an account,
            // so the recipient is recorded on the card itself.
            $table->string('issued_to_name')->nullable()->after('serial');
            $table->string('issued_to_email')->nullable()->after('issued_to_name');

            // What the activation link carries. Kept apart from the printed
            // code so following the link still asks for the code.
            $table->string('activation_token', 64)->nullable()->unique()->after('activation_code');

            $table->foreignId('created_by')->nullable()->after('user_id')
                ->constrained('users')->nullOnDelete();
        });

        // A card holds many profiles, so the link belongs on the profile.
        Schema::table('profiles', function (Blueprint $table) {
            $table->foreignId('card_id')->nullable()->after('user_id')
                ->constrained()->nullOnDelete();
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('profile_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->foreignId('profile_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('card_id');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['issued_to_name', 'issued_to_email', 'activation_token']);
        });
    }
};
