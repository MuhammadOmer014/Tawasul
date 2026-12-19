<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AppSetting;
use App\Models\User;
use App\Support\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    private function localeOf(TestResponse $response): string
    {
        $locale = null;

        $response->assertInertia(function (AssertableInertia $page) use (&$locale): void {
            $locale = $page->toArray()['props']['i18n']['locale'];
        });

        return (string) $locale;
    }

    public function test_everyone_gets_the_site_default_until_they_choose(): void
    {
        $this->assertSame('en', $this->localeOf($this->get('/login')));

        AppSetting::put(Locales::SETTING, 'de');

        $this->assertSame('de', $this->localeOf($this->get('/login')));
        $this->assertSame('de', $this->localeOf($this->actingAs(User::factory()->create())->get('/settings/language')));
    }

    public function test_a_guest_choice_is_kept_in_the_browser(): void
    {
        AppSetting::put(Locales::SETTING, 'de');

        $this->put('/locale', ['locale' => 'en'])->assertCookie(Locales::COOKIE, 'en', encrypted: false);

        $this->assertSame('en', $this->withUnencryptedCookie(Locales::COOKIE, 'en')->localeOf($this->get('/login')));
    }

    public function test_a_signed_in_choice_is_kept_on_the_account_and_beats_the_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/locale', ['locale' => 'de'])->assertRedirect();

        $this->assertSame('de', $user->fresh()->interface_locale);

        // Even from another browser, and whatever the default becomes.
        AppSetting::put(Locales::SETTING, 'en');
        $this->assertSame('de', $this->localeOf($this->actingAs($user->fresh())->get('/settings/language')));
        $this->assertSame('de', $user->fresh()->preferredLocale());
    }

    public function test_choosing_nothing_goes_back_to_the_default(): void
    {
        $user = User::factory()->create(['interface_locale' => 'en']);
        AppSetting::put(Locales::SETTING, 'de');

        $this->actingAs($user)->put('/locale', ['locale' => null])->assertRedirect();

        $this->assertNull($user->fresh()->interface_locale);
        $this->assertSame('de', $user->fresh()->preferredLocale());
    }

    public function test_the_default_is_not_taken_from_the_last_request(): void
    {
        // A request in German must not make German everyone's default.
        $this->withUnencryptedCookie(Locales::COOKIE, 'de')->get('/login');

        $this->assertSame('en', Locales::siteDefault());

        $user = User::factory()->create();

        $this->actingAs($user)
            ->withUnencryptedCookie(Locales::COOKIE, 'de')
            ->get('/settings/language')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('i18n.siteDefault', 'en'));
    }

    public function test_a_missing_page_speaks_the_default_language(): void
    {
        AppSetting::put(Locales::SETTING, 'de');

        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('<html lang="de" dir="ltr">', false)
            ->assertSee('Nicht gefunden')
            ->assertSee('Zur Startseite');
    }

    public function test_a_missing_page_follows_the_browsers_choice(): void
    {
        AppSetting::put(Locales::SETTING, 'de');

        $this->withUnencryptedCookie(Locales::COOKIE, 'en')
            ->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('Not Found')
            ->assertSee('Back to home');
    }

    public function test_only_offered_languages_can_be_chosen(): void
    {
        $this->put('/locale', ['locale' => 'xx'])->assertSessionHasErrors('locale');

        // Nor does a hand-made cookie get one in.
        $this->assertSame('en', $this->withUnencryptedCookie(Locales::COOKIE, 'xx')->localeOf($this->get('/login')));
    }

    public function test_only_the_super_admin_sets_the_default(): void
    {
        $this->actingAs(User::factory()->create())
            ->put('/admin/settings', ['default_locale' => 'de'])
            ->assertForbidden();

        $this->assertSame('en', Locales::siteDefault());

        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->put('/admin/settings', ['default_locale' => 'de'])->assertRedirect();

        $this->assertSame('de', Locales::siteDefault());
    }

    public function test_server_messages_follow_the_language(): void
    {
        file_exists(lang_path('de.json')) || $this->markTestSkipped('No German translations yet.');

        $this->withUnencryptedCookie(Locales::COOKIE, 'de')
            ->from('/login')
            ->post('/login', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email' => __('validation.required', ['attribute' => __('validation.attributes.email', [], 'de')], 'de')]);
    }
}
