<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableSortTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->superAdmin()->create(['name' => 'Mona Admin']);
    }

    public function test_users_sort_by_name_both_ways(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Zaid Nour']);
        User::factory()->create(['name' => 'Amal Saleh']);

        $this->actingAs($admin)
            ->get('/admin/users?sort=name&direction=asc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort', 'name')
                ->where('filters.direction', 'asc')
                ->where('users.data.0.name', 'Amal Saleh')
                ->where('users.data.2.name', 'Zaid Nour'));

        $this->actingAs($admin)
            ->get('/admin/users?sort=name&direction=desc')
            ->assertInertia(fn ($page) => $page
                ->where('users.data.0.name', 'Zaid Nour'));
    }

    public function test_an_unknown_sort_falls_back_to_newest_first(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Newest Person']);

        $this->actingAs($admin)
            ->get('/admin/users?sort=password&direction=asc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort', null)
                ->where('filters.direction', 'desc')
                ->where('users.data.0.name', 'Newest Person'));
    }

    public function test_every_admin_list_accepts_its_sort_columns(): void
    {
        $this->actingAs($this->admin());

        foreach ([
            '/admin/cards?sort=serial&direction=asc',
            '/admin/cards?sort=profiles&direction=desc',
            '/admin/companies?sort=members&direction=asc',
            '/admin/companies?sort=name&direction=desc',
            '/admin/profiles?sort=reviews&direction=desc',
            '/admin/profiles?sort=created&direction=asc',
            '/admin/users?sort=cards&direction=desc',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
