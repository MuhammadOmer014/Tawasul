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
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_type')->nullable()->after('email_verified_at');
            $table->foreignId('company_id')->nullable()->after('account_type')->constrained()->nullOnDelete();
            $table->foreignId('current_profile_id')->nullable()->after('company_id')->constrained('profiles')->nullOnDelete();
            $table->string('onboarding_step')->default('account_type')->after('current_profile_id');
            $table->timestamp('onboarding_completed_at')->nullable()->after('onboarding_step');
            $table->string('locale', 5)->default('en')->after('onboarding_completed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
            $table->dropConstrainedForeignId('current_profile_id');
            $table->dropColumn([
                'account_type',
                'onboarding_step',
                'onboarding_completed_at',
                'locale',
            ]);
        });
    }
};
