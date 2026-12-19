<?php

namespace Tests\Feature\Company;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\CompanyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A company admin with a company behind them.
     *
     * @return array{0: User, 1: Company}
     */
    private function admin(): array
    {
        $user = User::factory()->companyAdmin()->create();
        $user->completeOnboarding();

        $company = Company::create([
            'owner_id' => $user->id,
            'name' => 'Cedar Hotel',
            'slug' => Str::random(8),
        ]);

        $user->forceFill(['company_id' => $company->id])->save();

        return [$user, $company];
    }

    public function test_the_team_is_closed_to_ordinary_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/company/team')
            ->assertForbidden();
    }

    public function test_a_company_admin_sees_their_team(): void
    {
        [$user] = $this->admin();

        $this->actingAs($user)
            ->get('/company/team')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('company/team/index')
                ->where('company.name', 'Cedar Hotel')
            );
    }

    public function test_a_company_admin_without_a_company_is_turned_away(): void
    {
        $user = User::factory()->companyAdmin()->create();
        $user->completeOnboarding();

        $this->actingAs($user)->get('/company/team')->assertForbidden();
    }

    public function test_someone_is_added_by_email_and_becomes_a_member(): void
    {
        [$admin, $company] = $this->admin();

        $recruit = User::factory()->create(['email' => 'recruit@example.com']);

        $this->actingAs($admin)
            ->post('/company/team', [
                'email' => 'recruit@example.com',
                'role' => 'member',
                'job_title' => 'Front desk',
            ])
            ->assertRedirect();

        $this->assertSame(1, CompanyMember::where('company_id', $company->id)->count());

        // Joining a team raises a plain user to member, and no further.
        $this->assertSame(UserRole::Member, $recruit->refresh()->role);
        $this->assertSame($company->id, $recruit->company_id);
    }

    public function test_joining_a_team_never_lowers_an_existing_role(): void
    {
        [$admin] = $this->admin();

        $other = User::factory()->companyAdmin()->create(['email' => 'other@example.com']);

        $this->actingAs($admin)->post('/company/team', [
            'email' => 'other@example.com',
            'role' => 'manager',
        ]);

        $this->assertSame(UserRole::CompanyAdmin, $other->refresh()->role);
    }

    public function test_the_same_person_cannot_be_added_twice(): void
    {
        [$admin] = $this->admin();

        User::factory()->create(['email' => 'recruit@example.com']);

        foreach ([1, 2] as $attempt) {
            $response = $this->actingAs($admin)->post('/company/team', [
                'email' => 'recruit@example.com',
                'role' => 'member',
            ]);

            if ($attempt === 2) {
                $response->assertSessionHas('error');
            }
        }

        $this->assertSame(1, CompanyMember::count());
    }

    public function test_an_unknown_address_is_invited(): void
    {
        Notification::fake();
        [$admin] = $this->admin();

        $this->actingAs($admin)
            ->post('/company/team', [
                'email' => 'nobody@example.com',
                'role' => 'member',
            ])
            ->assertSessionHas('inviteLink');

        $this->assertSame('invited', CompanyMember::sole()->status());
    }

    public function test_a_members_role_and_department_can_be_changed(): void
    {
        [$admin, $company] = $this->admin();

        $recruit = User::factory()->create();
        $member = $company->members()->create([
            'user_id' => $recruit->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);

        $department = $company->departments()->create(['name' => 'Front of house']);

        $this->actingAs($admin)
            ->patch("/company/team/{$member->id}", [
                'role' => 'manager',
                'department_id' => $department->id,
                'job_title' => 'Duty manager',
            ])
            ->assertRedirect();

        $member->refresh();

        $this->assertSame('manager', $member->role);
        $this->assertSame($department->id, $member->department_id);
    }

    public function test_a_department_from_another_company_is_refused(): void
    {
        [$admin, $company] = $this->admin();
        [, $otherCompany] = $this->admin();

        $recruit = User::factory()->create();
        $member = $company->members()->create([
            'user_id' => $recruit->id,
            'role' => 'member',
        ]);

        $foreign = $otherCompany->departments()->create(['name' => 'Elsewhere']);

        $this->actingAs($admin)
            ->patch("/company/team/{$member->id}", [
                'role' => 'member',
                'department_id' => $foreign->id,
            ])
            ->assertSessionHasErrors('department_id');
    }

    public function test_a_member_of_another_company_cannot_be_touched(): void
    {
        [$admin] = $this->admin();
        [, $otherCompany] = $this->admin();

        $member = $otherCompany->members()->create([
            'user_id' => User::factory()->create()->id,
            'role' => 'member',
        ]);

        $this->actingAs($admin)
            ->patch("/company/team/{$member->id}", ['role' => 'admin'])
            ->assertForbidden();
    }

    public function test_the_owner_cannot_be_removed_from_their_own_company(): void
    {
        [$admin, $company] = $this->admin();

        $membership = $company->members()->create([
            'user_id' => $admin->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete("/company/team/{$membership->id}")
            ->assertSessionHas('error');

        $this->assertSame(1, CompanyMember::count());
    }

    public function test_departments_can_be_added_and_removed(): void
    {
        [$admin, $company] = $this->admin();

        $this->actingAs($admin)
            ->post('/company/departments', ['name' => 'Housekeeping'])
            ->assertRedirect();

        $department = $company->departments()->firstOrFail();

        $this->actingAs($admin)
            ->delete("/company/departments/{$department->id}")
            ->assertRedirect();

        $this->assertSame(0, $company->departments()->count());
    }
}
