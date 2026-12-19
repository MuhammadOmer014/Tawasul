<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_members', function (Blueprint $table) {
            // Blocked inside the company: their company cards go offline and,
            // for accounts the company made, they can no longer sign in.
            $table->timestamp('blocked_at')->nullable()->after('joined_at');
            // The setup link: stored hashed, like a password reset token.
            $table->string('invite_token', 64)->nullable()->unique()->after('blocked_at');
            $table->timestamp('invite_expires_at')->nullable()->after('invite_token');
        });

        // A department's working week, copied onto its people's cards.
        Schema::create('department_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day');
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->unique(['department_id', 'day']);
        });

        $now = now();

        // Business owners were never made admins of their own company, so
        // the team screen was out of their reach.
        foreach (DB::table('companies')->get(['id', 'owner_id']) as $company) {
            DB::table('users')->where('id', $company->owner_id)
                ->whereIn('role', ['user', 'member'])
                ->update(['role' => 'company_admin', 'company_id' => $company->id]);

            DB::table('company_members')->updateOrInsert(
                ['company_id' => $company->id, 'user_id' => $company->owner_id],
                ['role' => 'admin', 'joined_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            );
        }

        // Teammates invited during onboarding got an account but no place on
        // the team.
        $orphans = DB::table('users')
            ->whereNotNull('company_id')
            ->whereNotExists(fn ($query) => $query->from('company_members')
                ->whereColumn('company_members.user_id', 'users.id')
                ->whereColumn('company_members.company_id', 'users.company_id'))
            ->get(['id', 'company_id', 'created_at', 'onboarding_completed_at']);

        foreach ($orphans as $user) {
            DB::table('company_members')->insert([
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'role' => 'member',
                'invited_at' => $user->created_at,
                'joined_at' => $user->onboarding_completed_at,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('department_hours');

        Schema::table('company_members', function (Blueprint $table) {
            $table->dropUnique(['invite_token']);
            $table->dropColumn(['blocked_at', 'invite_token', 'invite_expires_at']);
        });
    }
};
