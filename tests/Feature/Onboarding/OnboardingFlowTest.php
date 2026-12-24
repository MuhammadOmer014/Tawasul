<?php

namespace Tests\Feature\Onboarding;

use App\Enums\AccountType;
use App\Enums\OnboardingStep;
use App\Models\Card;
use App\Models\Company;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Contracts\Factory;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OnboardingFlowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Walk a guest through every step up to, but not including, the one named.
     */
    private function walkTo(OnboardingStep $stop, string $accountType = 'solo'): void
    {
        $answers = [
            OnboardingStep::AccountType->value => [
                'onboarding.account-type.store', ['account_type' => $accountType],
            ],
            OnboardingStep::Category->value => [
                'onboarding.category.store',
                ['category' => $accountType === 'company' ? 'Hospitality & Tourism' : 'Photographer'],
            ],
            OnboardingStep::Username->value => [
                'onboarding.username.store', ['username' => 'layla'],
            ],
            OnboardingStep::ProfileSetup->value => [
                'onboarding.profile.store',
                [
                    'name' => 'Layla Haddad',
                    'email' => 'hello@cedarhotel.com',
                    'company_name' => 'Cedar Hotel',
                    'phone_country' => 'AE',
                    'phone_number' => '50 123 4567',
                    'locale' => 'en',
                ],
            ],
            OnboardingStep::ProfileImage->value => [
                'onboarding.profile-image.store',
                ['avatar_style' => 'personas', 'avatar_seed' => 'Layla'],
            ],
            OnboardingStep::Preview->value => ['onboarding.preview.store', []],
            OnboardingStep::Account->value => [
                'onboarding.account.store',
                [
                    'password' => 'Str0ng-Passw0rd!',
                    'password_confirmation' => 'Str0ng-Passw0rd!',
                    'terms' => '1',
                ],
            ],
        ];

        foreach (OnboardingStep::sequenceFor(AccountType::from($accountType)) as $step) {
            if ($step === $stop || ! isset($answers[$step->value])) {
                return;
            }

            [$route, $payload] = $answers[$step->value];

            $this->post(route($route), $payload)->assertSessionHasNoErrors();
        }
    }

    // Guests

    public function test_the_wizard_opens_at_the_account_type_step_for_a_guest(): void
    {
        $this->get(route('onboarding.account-type'))->assertOk();
    }

    public function test_a_guest_cannot_jump_to_a_step_they_have_not_unlocked(): void
    {
        $this->get(route('onboarding.profile'))
            ->assertRedirect(route('onboarding.account-type'));
    }

    public function test_a_guest_is_sent_to_login_rather_than_ahead_of_the_account_step(): void
    {
        // The guard runs before `auth`, so an unfinished guest goes back to
        // their own step instead of being asked to sign in.
        $this->get(route('onboarding.preferences'))
            ->assertRedirect(route('onboarding.account-type'));
    }

    public function test_choosing_an_account_type_moves_a_guest_to_the_category_step(): void
    {
        $this->post(route('onboarding.account-type.store'), ['account_type' => 'company'])
            ->assertRedirect(route('onboarding.category'));

        $this->assertSame(0, User::count());
        $this->get(route('onboarding.category'))->assertOk();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unselectableAccountTypes(): array
    {
        return [
            'employee' => ['employee'],
            'souvenir' => ['souvenir'],
            'google review' => ['google_review'],
        ];
    }

    #[DataProvider('unselectableAccountTypes')]
    public function test_only_solo_and_business_can_be_self_selected(string $accountType): void
    {
        $this->post(route('onboarding.account-type.store'), ['account_type' => $accountType])
            ->assertSessionHasErrors('account_type');
    }

    // Category

    public function test_an_individual_picks_a_profession(): void
    {
        $this->walkTo(OnboardingStep::Category);

        $this->post(route('onboarding.category.store'), ['category' => 'Photographer'])
            ->assertRedirect(route('onboarding.username'));
    }

    public function test_a_profession_not_on_the_list_can_be_typed(): void
    {
        $this->walkTo(OnboardingStep::Category);

        $this->post(route('onboarding.category.store'), ['category' => '  Drone   pilot '])
            ->assertRedirect(route('onboarding.username'));

        $this->get(route('onboarding.category'))
            ->assertInertia(fn ($page) => $page->where('selected', 'Drone pilot'));
    }

    public function test_a_category_has_to_be_given_and_kept_short(): void
    {
        $this->walkTo(OnboardingStep::Category);

        $this->post(route('onboarding.category.store'), ['category' => '   '])
            ->assertSessionHasErrors('category');

        $this->post(route('onboarding.category.store'), ['category' => str_repeat('a', 61)])
            ->assertSessionHasErrors('category');
    }

    public function test_the_picker_offers_the_longer_list_of_professions(): void
    {
        $this->walkTo(OnboardingStep::Category);

        $this->get(route('onboarding.category'))
            ->assertInertia(fn ($page) => $page
                ->where('categories.0', 'Freelance Writer')
                ->where('categories', fn ($list) => count($list) > 60 && collect($list)->contains('Doctor'))
                ->where('shownFirst', 20)
                ->where('isCompany', false)
            );
    }

    // Username

    public function test_a_username_is_claimed_and_lower_cased(): void
    {
        $this->walkTo(OnboardingStep::Username);

        $this->post(route('onboarding.username.store'), ['username' => 'Alexander_99'])
            ->assertRedirect(route('onboarding.profile'));

        $this->assertSame('alexander_99', session('onboarding.draft.username'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedUsernames(): array
    {
        return [
            'too short' => ['ab'],
            'has a space' => ['alex ander'],
            'has punctuation' => ['alex.ander'],
            'reserved' => ['settings'],
        ];
    }

    #[DataProvider('rejectedUsernames')]
    public function test_invalid_usernames_are_rejected(string $username): void
    {
        $this->walkTo(OnboardingStep::Username);

        $this->post(route('onboarding.username.store'), ['username' => $username])
            ->assertSessionHasErrors('username');
    }

    public function test_a_username_someone_else_holds_is_rejected(): void
    {
        User::factory()->create(['username' => 'alexander']);

        $this->walkTo(OnboardingStep::Username);

        $this->post(route('onboarding.username.store'), ['username' => 'alexander'])
            ->assertSessionHasErrors('username');
    }

    public function test_the_availability_check_answers_a_guest(): void
    {
        $this->walkTo(OnboardingStep::Username);

        $this->getJson(route('onboarding.username.available', ['username' => 'alexander']))
            ->assertOk()
            ->assertJson(['available' => true]);

        $this->getJson(route('onboarding.username.available', ['username' => 'admin']))
            ->assertJson(['available' => false, 'reason' => 'reserved']);
    }

    // Profile

    public function test_profile_answers_are_held_until_the_account_exists(): void
    {
        $this->walkTo(OnboardingStep::ProfileSetup);

        $this->post(route('onboarding.profile.store'), [
            'name' => 'Layla Haddad',
            'email' => 'layla@cedarhotel.com',
            'phone_country' => 'AE',
            'phone_number' => '50 123 4567',
            'locale' => 'en',
        ])->assertRedirect(route('onboarding.profile-image'));

        $this->assertSame(0, Profile::count());
        $this->assertSame('Layla Haddad', session('onboarding.draft.name'));
        $this->assertSame('layla@cedarhotel.com', session('onboarding.draft.email'));
        $this->assertSame('50 123 4567', session('onboarding.draft.phone_number'));
    }

    public function test_the_profile_email_is_the_sign_in_address(): void
    {
        $this->walkTo(OnboardingStep::Account);

        $this->get(route('onboarding.account'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('onboarding/account')
                ->where('email', 'hello@cedarhotel.com')
            );
    }

    public function test_an_email_someone_else_holds_is_rejected_on_the_profile_step(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->walkTo(OnboardingStep::ProfileSetup);

        $this->post(route('onboarding.profile.store'), [
            'name' => 'Layla Haddad',
            'email' => 'taken@example.com',
            'locale' => 'en',
        ])->assertSessionHasErrors('email');
    }

    public function test_a_profile_requires_an_email(): void
    {
        $this->walkTo(OnboardingStep::ProfileSetup);

        $this->post(route('onboarding.profile.store'), [
            'name' => 'Layla Haddad',
            'locale' => 'en',
        ])->assertSessionHasErrors('email');
    }

    public function test_an_individual_is_not_asked_for_a_company_name(): void
    {
        $this->walkTo(OnboardingStep::ProfileSetup);

        // A solo account has no company, so the field is neither shown nor
        // required.
        $this->post(route('onboarding.profile.store'), [
            'name' => 'Layla Haddad',
            'email' => 'layla@example.com',
            'locale' => 'en',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('onboarding.profile-image'));
    }

    public function test_an_unknown_dialling_country_is_rejected(): void
    {
        $this->walkTo(OnboardingStep::ProfileSetup);

        $this->post(route('onboarding.profile.store'), [
            'name' => 'Layla Haddad',
            'phone_country' => 'ZZ',
            'locale' => 'en',
        ])->assertSessionHasErrors('phone_country');
    }

    public function test_a_company_profile_requires_a_company_name(): void
    {
        $this->walkTo(OnboardingStep::ProfileSetup, 'company');

        $this->post(route('onboarding.profile.store'), [
            'name' => 'Cedar Hotel',
            'locale' => 'en',
        ])->assertSessionHasErrors('company_name');
    }

    // Profile image

    public function test_a_gallery_avatar_is_recorded(): void
    {
        $this->walkTo(OnboardingStep::ProfileImage);

        $this->post(route('onboarding.profile-image.store'), [
            'avatar_style' => 'bottts',
            'avatar_seed' => 'Rami',
            'avatar_background' => '#dcfce7',
        ])->assertRedirect(route('onboarding.preview'));

        $this->assertSame('bottts', session('onboarding.draft.avatar_style'));
        $this->assertSame('Rami', session('onboarding.draft.avatar_seed'));
        $this->assertSame('#dcfce7', session('onboarding.draft.avatar_background'));
    }

    public function test_an_uploaded_photo_is_kept_for_the_account_step(): void
    {
        Storage::fake('public');

        $this->walkTo(OnboardingStep::ProfileImage);

        $this->post(route('onboarding.profile-image.store'), [
            'avatar' => UploadedFile::fake()->image('me.jpg'),
        ]);

        $path = session('onboarding.draft.avatar_path');

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_uploading_a_photo_clears_a_previously_chosen_avatar(): void
    {
        Storage::fake('public');

        $this->walkTo(OnboardingStep::ProfileImage);

        $this->post(route('onboarding.profile-image.store'), [
            'avatar_style' => 'bottts',
            'avatar_seed' => 'Rami',
        ]);

        // Going back and uploading instead replaces the choice rather than
        // leaving both set.
        $this->post(route('onboarding.profile-image.store'), [
            'avatar' => UploadedFile::fake()->image('me.jpg'),
        ]);

        $this->assertNull(session('onboarding.draft.avatar_style'));
        $this->assertNotNull(session('onboarding.draft.avatar_path'));
    }

    public function test_an_avatar_outside_the_catalogue_is_rejected(): void
    {
        $this->walkTo(OnboardingStep::ProfileImage);

        $this->post(route('onboarding.profile-image.store'), [
            'avatar_style' => 'evil-style',
            'avatar_seed' => 'Rami',
        ])->assertSessionHasErrors('avatar_style');
    }

    public function test_the_image_step_can_be_left_untouched(): void
    {
        $this->walkTo(OnboardingStep::ProfileImage);

        $this->post(route('onboarding.profile-image.store'))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('onboarding.preview'));
    }

    // Preview

    public function test_the_preview_shows_the_draft_a_visitor_would_see(): void
    {
        $this->walkTo(OnboardingStep::Preview);

        $this->get(route('onboarding.preview'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('onboarding/preview')
                ->where('profile.name', 'Layla Haddad')
                ->where('profile.username', 'layla')
                ->where('profile.url', url('/@layla'))
            );
    }

    // Account creation

    public function test_the_account_step_creates_the_user_and_profile_and_signs_them_in(): void
    {
        $this->walkTo(OnboardingStep::Account);

        $this->post(route('onboarding.account.store'), [
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'terms' => '1',
        ])->assertRedirect(route('onboarding.preferences'));

        $this->assertAuthenticated();

        // Name and email come from the profile step, not this one.
        $user = User::firstWhere('email', 'hello@cedarhotel.com');

        $this->assertNotNull($user);
        $this->assertSame('Layla Haddad', $user->name);
        $this->assertSame('layla', $user->username);
        $this->assertSame(AccountType::Solo, $user->account_type);
        $this->assertSame('Photographer', $user->category);
        $this->assertSame(OnboardingStep::Preferences, $user->onboarding_step);

        $profile = $user->currentProfile;

        $this->assertNotNull($profile);
        $this->assertSame('Layla Haddad', $profile->name);
        $this->assertSame('Photographer', $profile->category);
        $this->assertSame('hello@cedarhotel.com', $profile->email);
        $this->assertSame('AE', $profile->phone_country);
        $this->assertSame('50 123 4567', $profile->phone_number);

        // The draft has been turned into records, so it is cleared.
        $this->assertNull(session('onboarding.draft'));
    }

    public function test_a_business_account_creates_its_company_and_goes_to_the_team_step(): void
    {
        $this->walkTo(OnboardingStep::Account, 'company');

        $this->post(route('onboarding.account.store'), [
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'terms' => '1',
        ])->assertRedirect(route('onboarding.team'));

        $user = User::firstWhere('email', 'hello@cedarhotel.com');
        $company = Company::firstWhere('owner_id', $user->id);

        $this->assertNotNull($company);
        $this->assertSame('Cedar Hotel', $company->name);
        $this->assertSame('Hospitality & Tourism', $company->industry);
        $this->assertSame($company->id, $user->company_id);
    }

    public function test_the_account_step_requires_the_terms_to_be_accepted(): void
    {
        $this->walkTo(OnboardingStep::Account);

        $this->post(route('onboarding.account.store'), [
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
        ])->assertSessionHasErrors('terms');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_an_email_claimed_mid_flow_sends_the_guest_back(): void
    {
        $this->walkTo(OnboardingStep::Account);

        // Someone else registers the address while this guest was still
        // filling the wizard in.
        User::factory()->create(['email' => 'hello@cedarhotel.com']);

        $this->post(route('onboarding.account.store'), [
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'terms' => '1',
        ])
            ->assertRedirect(route('onboarding.profile'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    // Team, business accounts only

    public function test_team_setup_stores_departments_and_invites_employees(): void
    {
        Notification::fake();

        $this->walkTo(OnboardingStep::CompanySetup, 'company');

        $this->post(route('onboarding.team.store'), [
            'departments' => ['Sales', '', 'Support'],
            'invites' => ['rami@example.com', ''],
        ])->assertRedirect(route('onboarding.preferences'));

        $company = Company::firstWhere('name', 'Cedar Hotel');

        $this->assertSame(['Sales', 'Support'], $company->departments()->orderBy('position')->pluck('name')->all());

        $employee = User::firstWhere('email', 'rami@example.com');

        $this->assertNotNull($employee);
        $this->assertSame(AccountType::Employee, $employee->account_type);
        $this->assertSame($company->id, $employee->company_id);
        $this->assertSame(OnboardingStep::Category, $employee->onboarding_step);
    }

    public function test_individual_accounts_never_see_the_team_step(): void
    {
        $user = User::factory()
            ->onboarding(OnboardingStep::Preferences, AccountType::Solo)
            ->create();

        $this->actingAs($user)
            ->get(route('onboarding.team'))
            ->assertRedirect(route('onboarding.preferences'));
    }

    // Preferences and finish

    public function test_preferences_are_stored_and_lead_to_the_summary(): void
    {
        $user = User::factory()
            ->onboarding(OnboardingStep::Preferences, AccountType::Solo)
            ->create();

        $this->actingAs($user)
            ->post(route('onboarding.preferences.store'), ['newsletter' => '1'])
            ->assertRedirect(route('onboarding.complete'));

        $user->refresh();

        // An unchecked switch is simply absent from the payload.
        $this->assertFalse($user->notifications_enabled);
        $this->assertTrue($user->newsletter_enabled);
    }

    public function test_finishing_onboarding_unlocks_the_dashboard(): void
    {
        $user = User::factory()
            ->onboarding(OnboardingStep::Completed, AccountType::Solo)
            ->create();

        $this->actingAs($user)
            ->post(route('onboarding.complete.store'))
            ->assertRedirect(route('dashboard'));

        $this->assertTrue($user->refresh()->hasCompletedOnboarding());

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_users_who_have_not_onboarded_are_pushed_out_of_the_dashboard(): void
    {
        $user = User::factory()
            ->onboarding(OnboardingStep::Preferences, AccountType::Solo)
            ->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('onboarding.preferences'));
    }

    public function test_onboarded_users_are_sent_back_to_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('onboarding.account-type'))
            ->assertRedirect(route('dashboard'));
    }

    // Employees invited by a company are already signed in

    public function test_an_invited_employee_skips_the_account_step(): void
    {
        $this->assertNotContains(
            OnboardingStep::Account,
            OnboardingStep::sequenceFor(AccountType::Employee),
        );
    }

    public function test_an_account_that_already_exists_is_sent_past_the_account_step(): void
    {
        $user = User::factory()
            ->onboarding(OnboardingStep::Account, AccountType::Solo)
            ->create();

        $this->actingAs($user)
            ->get(route('onboarding.account'))
            ->assertRedirect(route('onboarding.preferences'));
    }

    public function test_an_invited_employee_gets_their_profile_straight_away(): void
    {
        $user = User::factory()
            ->onboarding(OnboardingStep::ProfileSetup, AccountType::Employee)
            ->create();

        // The field is prefilled with their own address, which the unique rule
        // ignores for the signed-in user.
        $this->actingAs($user)
            ->post(route('onboarding.profile.store'), [
                'name' => 'Rami Nassar',
                'email' => $user->email,
                'locale' => 'en',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('onboarding.profile-image'));

        $this->assertNotNull($user->refresh()->currentProfile);
    }

    public function test_an_employee_keeps_one_profile_across_the_image_step(): void
    {
        $user = User::factory()
            ->onboarding(OnboardingStep::ProfileSetup, AccountType::Employee)
            ->create();

        $this->actingAs($user)->post(route('onboarding.profile.store'), [
            'name' => 'Rami Nassar',
            'email' => $user->email,
            'locale' => 'en',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->post(route('onboarding.profile-image.store'), [
            'avatar_style' => 'bottts',
            'avatar_seed' => 'Rami',
        ]);

        // The second step syncs the same profile rather than making another.
        $this->assertSame(1, Profile::where('user_id', $user->id)->count());
        $this->assertSame('bottts', $user->refresh()->currentProfile->avatar_style);
    }

    // Finishing with a provider instead of a password

    /**
     * @param  array<string, mixed>  $raw
     */
    private function pretendGoogleReturns(?string $email = 'layla@gmail.com', array $raw = ['email_verified' => true]): void
    {
        config()->set('services.google', ['client_id' => 'id', 'client_secret' => 'secret']);

        $account = (new SocialiteUser)->setRaw($raw)->map([
            'id' => 'g-1', 'name' => 'L. H.', 'email' => $email, 'avatar' => null,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($account);
        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('driver')->with('google')->andReturn($provider);
        $this->app->instance(Factory::class, $factory);
    }

    public function test_finishing_with_google_keeps_every_answer(): void
    {
        $this->walkTo(OnboardingStep::Account);
        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback')->assertRedirect(route('onboarding.preferences'));

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('layla', $user->username);
        $this->assertSame('Layla Haddad', $user->name);
        $this->assertSame('layla@gmail.com', $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(AccountType::Solo, $user->account_type);
        // The card keeps the address meant for customers.
        $this->assertSame('hello@cedarhotel.com', $user->currentProfile->email);
        $this->assertNull(session('onboarding.draft'));
        $this->get(route('onboarding.preferences'))->assertOk();
    }

    public function test_a_business_finishing_with_google_gets_its_company(): void
    {
        $this->walkTo(OnboardingStep::Account, 'company');
        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback')->assertRedirect(route('onboarding.team'));

        $this->assertSame('Cedar Hotel', User::sole()->ownedCompanies()->sole()->name);
    }

    public function test_signing_up_with_google_part_way_carries_on_from_there(): void
    {
        $this->walkTo(OnboardingStep::ProfileSetup);
        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback')->assertRedirect(route('onboarding.profile'));

        $this->assertSame('layla', User::sole()->username);
        $this->get(route('onboarding.profile'))->assertOk();
    }

    public function test_an_abandoned_google_account_picks_up_the_answers(): void
    {
        $user = User::factory()->create([
            'email' => 'layla@gmail.com', 'username' => null, 'account_type' => null,
            'onboarding_step' => OnboardingStep::AccountType, 'onboarding_completed_at' => null,
        ]);
        $this->walkTo(OnboardingStep::Account);
        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback')->assertRedirect(route('onboarding.preferences'));

        $this->assertSame('layla', $user->refresh()->username);
        $this->assertNotNull($user->current_profile_id);
    }

    public function test_google_signs_in_a_finished_account_without_changing_it(): void
    {
        $user = User::factory()->create([
            'email' => 'layla@gmail.com', 'username' => 'original',
            'onboarding_step' => OnboardingStep::Completed, 'onboarding_completed_at' => now(),
        ]);
        $this->walkTo(OnboardingStep::Account);
        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback')
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertSame('original', $user->refresh()->username);
    }

    public function test_an_unproven_address_in_use_returns_to_the_account_step(): void
    {
        User::factory()->create(['email' => 'layla@gmail.com']);
        $this->walkTo(OnboardingStep::Account);
        $this->pretendGoogleReturns(raw: []);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('onboarding.account'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_finishing_with_google_links_the_card_being_activated(): void
    {
        $card = Card::factory()->create(['user_id' => null, 'activated_at' => null]);
        $this->walkTo(OnboardingStep::Account);
        $this->withSession(['activation.card' => $card->id]);
        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback');

        $user = User::sole();
        $this->assertSame($user->id, $card->refresh()->user_id);
        $this->assertSame($card->id, $user->currentProfile->card_id);
    }

    public function test_a_handle_claimed_mid_flow_is_asked_for_again(): void
    {
        $this->walkTo(OnboardingStep::Account);
        User::factory()->create(['username' => 'layla']);
        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback')
            ->assertRedirect(route('onboarding.username'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_the_sign_in_address_can_differ_from_the_one_on_the_card(): void
    {
        $this->walkTo(OnboardingStep::Account);

        $this->post(route('onboarding.account.store'), [
            'email' => 'private@example.com',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'terms' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('private@example.com', User::sole()->email);
        $this->assertSame('hello@cedarhotel.com', User::sole()->currentProfile->email);
    }
}
