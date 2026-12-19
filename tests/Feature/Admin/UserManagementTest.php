<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    public function test_the_register_is_closed_to_everyone_but_a_super_admin(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/users')
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/users/index'));
    }

    public function test_the_register_can_be_filtered_and_searched(): void
    {
        $this->admin();
        User::factory()->companyAdmin()->create(['name' => 'Omar Aziz']);
        User::factory()->blocked()->create(['name' => 'Layla Haddad']);

        $this->actingAs($this->admin())
            ->get('/admin/users?role=company_admin')
            ->assertInertia(fn ($page) => $page->has('users.data', 1));

        $this->actingAs($this->admin())
            ->get('/admin/users?state=blocked')
            ->assertInertia(fn ($page) => $page->has('users.data', 1));

        $this->actingAs($this->admin())
            ->get('/admin/users?search=Omar')
            ->assertInertia(fn ($page) => $page->has('users.data', 1));
    }

    public function test_a_role_can_be_changed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin())
            ->patch("/admin/users/{$user->id}/role", ['role' => 'company_admin'])
            ->assertRedirect();

        $this->assertSame(UserRole::CompanyAdmin, $user->refresh()->role);
    }

    public function test_super_admin_cannot_be_handed_out(): void
    {
        // It is absent from the assignable list, so the rule refuses it.
        $user = User::factory()->create();

        $this->actingAs($this->admin())
            ->patch("/admin/users/{$user->id}/role", ['role' => 'super_admin'])
            ->assertSessionHasErrors('role');

        $this->assertSame(UserRole::User, $user->refresh()->role);
    }

    public function test_a_super_admin_cannot_be_demoted_or_blocked(): void
    {
        $other = User::factory()->superAdmin()->create();

        $this->actingAs($this->admin())
            ->patch("/admin/users/{$other->id}/role", ['role' => 'user'])
            ->assertSessionHas('error');

        $this->actingAs($this->admin())
            ->post("/admin/users/{$other->id}/block")
            ->assertSessionHas('error');

        $this->assertSame(UserRole::SuperAdmin, $other->refresh()->role);
        $this->assertFalse($other->isBlocked());
    }

    public function test_an_admin_cannot_block_themselves(): void
    {
        // Otherwise the last admin could lock everyone out of the platform.
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post("/admin/users/{$admin->id}/block")
            ->assertSessionHas('error');

        $this->assertFalse($admin->refresh()->isBlocked());
    }

    public function test_someone_can_be_blocked_and_reactivated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin())
            ->post("/admin/users/{$user->id}/block")
            ->assertRedirect();

        $this->assertTrue($user->refresh()->isBlocked());

        $this->actingAs($this->admin())
            ->post("/admin/users/{$user->id}/unblock")
            ->assertRedirect();

        $this->assertFalse($user->refresh()->isBlocked());
    }

    public function test_the_detail_page_lists_what_the_person_holds(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin())
            ->get("/admin/users/{$user->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/users/show')
                ->where('user.id', $user->id)
                ->has('user.cards')
                ->has('user.profiles')
            );
    }
}
