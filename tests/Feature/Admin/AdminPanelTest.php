<?php

namespace Tests\Feature\Admin;

use App\Models\Card;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    private function profileFor(User $user, array $attributes = []): Profile
    {
        return $user->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Layla Haddad',
            ...$attributes,
        ]);
    }

    private function company(): Company
    {
        $owner = User::factory()->companyAdmin()->create();

        return Company::create([
            'owner_id' => $owner->id,
            'name' => 'Cedar Hotel',
            'slug' => Str::random(8),
        ]);
    }

    public function test_every_admin_screen_is_closed_to_everyone_but_a_super_admin(): void
    {
        $company = $this->company();
        $profile = $this->profileFor(User::factory()->create());

        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/companies')->assertForbidden();
        $this->get("/admin/companies/{$company->id}")->assertForbidden();
        $this->patch("/admin/companies/{$company->id}", ['name' => 'X'])->assertForbidden();
        $this->get('/admin/profiles')->assertForbidden();
        $this->post("/admin/profiles/{$profile->id}/toggle")->assertForbidden();
    }

    public function test_the_overview_counts_the_platform(): void
    {
        User::factory()->count(3)->create();
        Card::factory()->create();
        Card::factory()->activated()->create();

        $this->actingAs($this->admin())
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/dashboard')
                ->has('signups', 30)
                ->where('stats.cards.total', 2)
                ->where('stats.cards.pending', 1)
                ->has('recentUsers')
                ->has('recentCards', 2));
    }

    public function test_companies_can_be_listed_searched_and_shown(): void
    {
        $company = $this->company();
        $this->company()->update(['name' => 'Olive Grove']);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/admin/companies')
            ->assertInertia(fn ($page) => $page
                ->component('admin/companies/index')
                ->has('companies.data', 2));

        $this->actingAs($admin)
            ->get('/admin/companies?search=Cedar')
            ->assertInertia(fn ($page) => $page->has('companies.data', 1));

        $this->actingAs($admin)
            ->get("/admin/companies/{$company->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/companies/show')
                ->where('company.name', 'Cedar Hotel'));
    }

    public function test_a_company_can_be_corrected(): void
    {
        $company = $this->company();

        $this->actingAs($this->admin())
            ->patch("/admin/companies/{$company->id}", [
                'name' => 'Cedar Hotels Group',
                'industry' => 'Hospitality',
                'website' => 'https://cedar.example',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Cedar Hotels Group', $company->refresh()->name);
        $this->assertSame('Hospitality', $company->industry);
    }

    public function test_company_details_are_validated(): void
    {
        $company = $this->company();

        $this->actingAs($this->admin())
            ->patch("/admin/companies/{$company->id}", ['name' => '', 'website' => 'not a url'])
            ->assertSessionHasErrors(['name', 'website']);
    }

    public function test_profiles_can_be_filtered_and_hidden(): void
    {
        $owner = User::factory()->create(['username' => 'layla']);
        $profile = $this->profileFor($owner);
        $owner->forceFill(['current_profile_id' => $profile->id])->save();
        $this->profileFor(User::factory()->create(), ['is_active' => false]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/admin/profiles?state=hidden')
            ->assertInertia(fn ($page) => $page
                ->component('admin/profiles/index')
                ->has('profiles.data', 1));

        $this->get('/@layla')->assertOk();

        $this->actingAs($admin)
            ->post("/admin/profiles/{$profile->id}/toggle")
            ->assertRedirect();

        $this->assertFalse($profile->refresh()->is_active);
        $this->get('/@layla')->assertNotFound();

        $this->actingAs($admin)->post("/admin/profiles/{$profile->id}/toggle");
        $this->assertTrue($profile->refresh()->is_active);
    }

    public function test_the_owner_dashboard_summarises_their_profiles(): void
    {
        $owner = User::factory()->create();
        $profile = $this->profileFor($owner);
        $owner->forceFill(['current_profile_id' => $profile->id])->save();

        ProfileInquiry::create([
            'profile_id' => $profile->id,
            'name' => 'Rami',
            'email' => 'rami@example.com',
            'message' => 'Hello there',
        ]);

        // Someone else's enquiry must not leak into this dashboard.
        ProfileInquiry::create([
            'profile_id' => $this->profileFor(User::factory()->create())->id,
            'name' => 'Other',
            'email' => 'other@example.com',
            'message' => 'Not yours',
        ]);

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->where('currentProfile.name', 'Layla Haddad')
                ->where('stats.inquiries', 1)
                ->where('stats.unreadInquiries', 1)
                ->has('latestInquiries', 1));
    }
}
