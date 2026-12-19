<?php

namespace Tests\Feature\Company;

use App\Enums\AccountType;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\CompanyMember;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\TeamInvitation;
use App\Onboarding\CreateProfileFromDraft;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('public');

        // A business signs up the way onboarding does it.
        $this->owner = User::factory()->create([
            'account_type' => AccountType::Company,
            'username' => 'cedar',
        ]);
        (new CreateProfileFromDraft)($this->owner, ['name' => 'Cedar Owner', 'company_name' => 'Cedar Hotel']);
        $this->owner->completeOnboarding();

        $this->company = $this->owner->ownedCompanies()->sole();
    }

    /**
     * A teammate who has finished setting up, with a company card.
     */
    private function teammate(string $email = 'rami@example.com', array $place = []): CompanyMember
    {
        $user = User::factory()->create([
            'email' => $email,
            'account_type' => AccountType::Employee,
            'company_id' => $this->company->id,
            'username' => strtok($email, '@'),
        ]);
        $user->completeOnboarding();

        $member = $this->company->members()->create([
            'user_id' => $user->id,
            'role' => 'member',
            'joined_at' => now(),
            ...$place,
        ]);

        $profile = Profile::create([
            'user_id' => $user->id,
            'company_id' => $this->company->id,
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Rami Nassar',
            'company_name' => 'Cedar Hotel',
        ]);
        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $member;
    }

    public function test_creating_a_business_makes_its_owner_the_team_admin(): void
    {
        $this->assertSame(UserRole::CompanyAdmin, $this->owner->refresh()->role);

        $membership = CompanyMember::where('user_id', $this->owner->id)->sole();
        $this->assertSame('admin', $membership->role);
        $this->assertSame('active', $membership->status());

        $this->actingAs($this->owner)->get('/company/team')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('managedCompany.name', 'Cedar Hotel')
                ->where('members.0.isOwner', true)
                // Their company card is listed with them.
                ->has('members.0.profiles', 1));
    }

    public function test_a_new_teammate_gets_a_setup_link_that_works_once(): void
    {
        $this->actingAs($this->owner)->post('/company/team', [
            'name' => 'Lina Haddad',
            'email' => 'Lina@Example.com',
            'role' => 'member',
            'job_title' => 'Front desk',
        ])->assertSessionHas('inviteLink');

        $user = User::where('email', 'lina@example.com')->sole();
        $this->assertSame(AccountType::Employee, $user->account_type);
        $this->assertSame('Lina Haddad', $user->name);

        $url = null;
        Notification::assertSentTo($user, TeamInvitation::class, function (TeamInvitation $mail) use (&$url): bool {
            $url = $mail->url;

            return $mail->company->is($this->company);
        });

        auth('web')->logout();

        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('auth/team-invite')
            ->where('invite.company', 'Cedar Hotel')
            ->where('invite.jobTitle', 'Front desk'));

        $this->post($url, [
            'name' => 'Lina Haddad',
            'password' => 'a-Strong-pass-123',
            'password_confirmation' => 'a-Strong-pass-123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertSame('active', CompanyMember::where('user_id', $user->id)->sole()->status());
        $this->assertNotNull($user->refresh()->email_verified_at);

        // Used up.
        auth('web')->logout();
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('invite', null));
    }

    public function test_sending_the_link_again_retires_the_old_one(): void
    {
        $this->actingAs($this->owner)->post('/company/team', ['email' => 'lina@example.com', 'role' => 'member']);
        $member = CompanyMember::whereHas('user', fn ($q) => $q->where('email', 'lina@example.com'))->sole();

        $this->actingAs($this->owner)->post("/company/team/{$member->id}/invite")->assertSessionHas('inviteLink');

        $urls = [];
        Notification::assertSentTo($member->user, TeamInvitation::class, function (TeamInvitation $mail) use (&$urls): bool {
            $urls[] = $mail->url;

            return true;
        });

        $this->assertCount(2, $urls);
        $this->get($urls[0])->assertInertia(fn (Assert $page) => $page->where('invite', null));
        $this->get($urls[1])->assertInertia(fn (Assert $page) => $page->where('invite.email', 'lina@example.com'));
    }

    public function test_an_expired_link_is_refused(): void
    {
        $member = $this->teammate();
        $member->forceFill(['joined_at' => null])->save();
        $token = $member->issueInvite();
        $member->forceFill(['invite_expires_at' => now()->subMinute()])->save();

        $this->post("/join/{$token}", [
            'name' => 'Rami', 'password' => 'a-Strong-pass-123', 'password_confirmation' => 'a-Strong-pass-123',
        ])->assertNotFound();
    }

    public function test_blocking_takes_the_card_offline_and_shuts_the_account_out(): void
    {
        $member = $this->teammate();

        $this->get('/@rami')->assertOk();

        $this->actingAs($this->owner)->post("/company/team/{$member->id}/block")->assertSessionHas('status');

        auth('web')->logout();
        $this->get('/@rami')->assertNotFound();

        $this->actingAs($member->user)->get('/dashboard')->assertRedirect('/login');

        $this->actingAs($this->owner)->post("/company/team/{$member->id}/unblock");
        auth('web')->logout();
        $this->get('/@rami')->assertOk();
    }

    public function test_the_owner_cannot_be_blocked_or_removed(): void
    {
        $owner = CompanyMember::where('user_id', $this->owner->id)->sole();

        $this->actingAs($this->owner)->post("/company/team/{$owner->id}/block")->assertSessionHas('error');
        $this->actingAs($this->owner)->delete("/company/team/{$owner->id}")->assertSessionHas('error');

        $this->assertNull($owner->refresh()->blocked_at);
    }

    public function test_removing_a_teammate_takes_the_company_card_offline(): void
    {
        $member = $this->teammate();
        $profile = $member->user->currentProfile()->sole();

        $this->actingAs($this->owner)->delete("/company/team/{$member->id}");

        $profile->refresh();
        $this->assertFalse($profile->is_active);
        $this->assertNull($profile->company_id);
        $this->assertModelMissing($member);
    }

    public function test_someone_with_their_own_account_keeps_it_when_removed(): void
    {
        $existing = User::factory()->create(['email' => 'own@example.com']);
        $profile = $existing->profiles()->create(['code' => Profile::generateCode(), 'type' => 'personal', 'name' => 'Own']);
        $existing->forceFill(['current_profile_id' => $profile->id])->save();

        $this->actingAs($this->owner)->post('/company/team', ['email' => 'own@example.com', 'role' => 'member']);

        // Their card now carries the company.
        $this->assertSame('Cedar Hotel', $profile->refresh()->company_name);

        $member = CompanyMember::where('user_id', $existing->id)->sole();
        $this->actingAs($this->owner)->delete("/company/team/{$member->id}");

        $profile->refresh();
        $this->assertTrue($profile->is_active);
        $this->assertNull($profile->company_name);
    }

    public function test_the_admin_edits_a_teammates_card_and_department(): void
    {
        $sales = $this->company->departments()->create(['name' => 'Sales', 'position' => 1]);
        $member = $this->teammate();
        $profile = $member->user->currentProfile()->sole();

        $this->actingAs($this->owner)->patch("/company/team/{$member->id}", [
            'role' => 'manager', 'job_title' => 'Head of sales', 'department_id' => $sales->id,
        ]);
        $this->assertSame($sales->id, $profile->refresh()->department_id);

        $this->actingAs($this->owner)->patch("/company/cards/{$profile->id}", [
            'name' => 'Rami N.', 'title' => 'Head of sales', 'email' => 'rami@cedar.test',
            'phone_country' => 'AE', 'phone_number' => '50 123 4567',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Head of sales', $profile->refresh()->title);

        $this->actingAs($this->owner)->post("/company/cards/{$profile->id}/toggle");
        $this->assertFalse($profile->refresh()->is_active);
    }

    public function test_a_card_outside_the_company_cannot_be_touched(): void
    {
        $stranger = User::factory()->create();
        $profile = $stranger->profiles()->create(['code' => Profile::generateCode(), 'type' => 'personal', 'name' => 'Stranger']);

        $this->actingAs($this->owner)->post("/company/cards/{$profile->id}/toggle")->assertForbidden();
        $this->actingAs($this->owner)->patch("/company/cards/{$profile->id}", ['name' => 'Hijacked'])->assertForbidden();
    }

    public function test_team_admins_manage_the_team_but_managers_do_not(): void
    {
        $admin = $this->teammate('admin@example.com', ['role' => 'admin']);
        $manager = $this->teammate('manager@example.com', ['role' => 'manager']);

        $this->actingAs($admin->user)->get('/company/team')->assertOk();
        $this->actingAs($manager->user)->get('/company/team')->assertForbidden();
    }

    public function test_a_department_schedule_is_copied_onto_its_peoples_cards(): void
    {
        $sales = $this->company->departments()->create(['name' => 'Sales', 'position' => 1]);
        $member = $this->teammate(place: ['department_id' => $sales->id]);
        $profile = $member->user->currentProfile()->sole();

        $days = collect(range(0, 6))->map(fn (int $day): array => [
            'day' => $day,
            'is_closed' => $day > 4,
            'opens_at' => $day > 4 ? null : '08:00',
            'closes_at' => $day > 4 ? null : '16:00',
        ])->all();

        $this->actingAs($this->owner)
            ->put("/company/departments/{$sales->id}/hours", ['days' => $days, 'apply' => true])
            ->assertSessionHas('status');

        $this->assertSame(7, $sales->hours()->count());
        $monday = $profile->hours()->where('day', 0)->sole();
        $this->assertSame('08:00:00', $monday->opens_at);
        $this->assertTrue($profile->hours()->where('day', 6)->sole()->is_closed);
    }

    public function test_renaming_the_company_and_its_logo_reach_every_card(): void
    {
        $this->teammate();

        $this->actingAs($this->owner)->patch('/company/settings', ['name' => 'Cedar Hotels Group'])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post('/company/settings/logo', ['logo' => UploadedFile::fake()->image('logo.png')]);

        auth('web')->logout();

        $this->get('/@rami')->assertInertia(fn (Assert $page) => $page
            ->where('profile.companyName', 'Cedar Hotels Group')
            ->where('profile.companyLogoUrl', fn ($url) => $url !== null));
    }

    public function test_several_people_are_invited_at_once(): void
    {
        $this->teammate('rami@example.com');
        $existing = User::factory()->create(['email' => 'nadia@example.com']);

        $this->actingAs($this->owner)->post('/company/team/bulk', [
            'entries' => "Lina Haddad, lina@example.com\nomar@example.com\nNadia <NADIA@example.com>\nrami@example.com\nnot an address\nlina@example.com",
            'role' => 'member',
        ])->assertRedirect()
            ->assertSessionHas('bulkInvite', fn (array $result): bool => count($result['links']) === 2
                && count($result['skipped']) === 2);

        $lina = User::where('email', 'lina@example.com')->sole();
        $this->assertSame('Lina Haddad', $lina->name);
        $this->assertSame(AccountType::Employee, $lina->account_type);
        $this->assertSame('invited', CompanyMember::where('user_id', $lina->id)->sole()->status());
        $this->assertTrue(User::where('email', 'omar@example.com')->exists());

        // Someone who already has an account joins straight away.
        $this->assertSame('active', CompanyMember::where('user_id', $existing->id)->sole()->status());

        Notification::assertSentTo($lina, TeamInvitation::class);
        $this->assertSame(5, $this->company->members()->count());
    }

    public function test_a_bulk_invite_has_a_limit(): void
    {
        $entries = collect(range(1, 51))->map(fn (int $i): string => "person{$i}@example.com")->implode("\n");

        $this->actingAs($this->owner)->post('/company/team/bulk', [
            'entries' => $entries,
            'role' => 'member',
        ])->assertSessionHasErrors('entries');

        $this->assertSame(1, $this->company->members()->count());
    }

    public function test_the_admin_sees_and_answers_bookings_across_the_team(): void
    {
        $profile = $this->teammate()->profiles()->sole();

        $outsider = Profile::create([
            'user_id' => User::factory()->create()->id,
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Someone Else',
        ]);

        $booking = Appointment::create([
            'profile_id' => $profile->id,
            'guest_name' => 'Guest One',
            'guest_email' => 'guest@example.com',
            'scheduled_at' => now()->addDay()->setTime(10, 0),
            'status' => 'pending',
        ]);
        $foreign = Appointment::create([
            'profile_id' => $outsider->id,
            'guest_name' => 'Not Ours',
            'scheduled_at' => now()->addDay()->setTime(11, 0),
            'status' => 'pending',
        ]);

        $this->actingAs($this->owner)->get('/company/bookings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('company/bookings')
                ->has('appointments', 1)
                ->where('appointments.0.member.name', 'Rami Nassar')
                ->where('stats.pending', 1));

        $this->actingAs($this->owner)->get('/company/bookings?view=past')
            ->assertInertia(fn (Assert $page) => $page->has('appointments', 0));

        $this->actingAs($this->owner)->patch("/company/bookings/{$booking->id}", ['status' => 'confirmed'])
            ->assertRedirect();
        $this->assertSame('confirmed', $booking->refresh()->status);

        $this->actingAs($this->owner)->patch("/company/bookings/{$foreign->id}", ['status' => 'cancelled'])
            ->assertForbidden();
        $this->assertSame('pending', $foreign->refresh()->status);
    }

    public function test_only_team_admins_see_team_bookings(): void
    {
        $member = $this->teammate();

        $this->actingAs($member->user)->get('/company/bookings')->assertForbidden();
    }
}
