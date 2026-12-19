<?php

namespace Tests\Feature\Access;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'role:super_admin'])
            ->get('test-admin-only', fn (): string => 'ok');

        Route::middleware(['web', 'auth', 'role:super_admin,company_admin'])
            ->get('test-managers-only', fn (): string => 'ok');
    }

    public function test_a_new_account_is_an_ordinary_user(): void
    {
        $user = User::factory()->create();

        $this->assertSame(UserRole::User, $user->role);
        $this->assertFalse($user->isSuperAdmin());
        $this->assertFalse($user->isBlocked());
    }

    public function test_a_super_admin_reaches_an_admin_route(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('test-admin-only')
            ->assertOk();
    }

    public function test_an_ordinary_user_is_turned_away_from_an_admin_route(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('test-admin-only')
            ->assertForbidden();
    }

    public function test_a_company_admin_is_turned_away_from_a_super_admin_route(): void
    {
        $this->actingAs(User::factory()->companyAdmin()->create())
            ->get('test-admin-only')
            ->assertForbidden();
    }

    public function test_a_route_can_admit_more_than_one_role(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('test-managers-only')
            ->assertOk();

        $this->actingAs(User::factory()->companyAdmin()->create())
            ->get('test-managers-only')
            ->assertOk();

        $this->actingAs(User::factory()->create())
            ->get('test-managers-only')
            ->assertForbidden();
    }

    public function test_a_guest_is_sent_to_login_rather_than_forbidden(): void
    {
        $this->get('test-admin-only')->assertRedirect(route('login'));
    }

    public function test_a_blocked_account_is_signed_out_on_its_next_request(): void
    {
        // Checked on every request, so blocking takes effect on the next click
        // rather than whenever the session happens to expire.
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)->get('test-admin-only')->assertOk();

        $user->forceFill(['blocked_at' => now()])->save();

        $this->actingAs($user)
            ->get('test-admin-only')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_super_admin_is_not_a_role_the_application_can_grant(): void
    {
        $this->assertSame(
            ['company_admin', 'member', 'user'],
            array_column(UserRole::assignable(), 'value'),
        );
    }
}
