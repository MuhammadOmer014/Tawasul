<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Profile;
use App\Models\User;
use App\Support\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CardLanguageTest extends TestCase
{
    use RefreshDatabase;

    private function card(?string $locale): Profile
    {
        $user = User::factory()->create(['username' => 'layla']);

        $profile = Profile::create([
            'user_id' => $user->id,
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Layla Haddad',
            'locale' => $locale,
        ]);

        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $profile;
    }

    private function assertLocale(string $expected, string $path): void
    {
        $this->get($path)->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->where('i18n.locale', $expected),
        );
    }

    public function test_a_card_opens_in_its_own_language_behind_either_door(): void
    {
        $profile = $this->card('de');

        $this->assertLocale('de', '/@layla');
        $this->assertLocale('de', '/P/'.$profile->code);
    }

    public function test_a_card_without_a_language_follows_the_site_default(): void
    {
        AppSetting::put(Locales::SETTING, 'de');
        $this->card(null);

        $this->assertLocale('de', '/@layla');
    }

    public function test_the_visitors_own_choice_beats_the_card(): void
    {
        $this->card('de');

        $this->withUnencryptedCookie(Locales::COOKIE, 'en');
        $this->assertLocale('en', '/@layla');
    }

    public function test_a_signed_in_preference_beats_the_card(): void
    {
        $this->card('de');

        $this->actingAs(User::factory()->create(['interface_locale' => 'en']));
        $this->assertLocale('en', '/@layla');
    }

    public function test_an_arabic_card_opens_right_to_left(): void
    {
        AppSetting::put(Locales::SETTING, 'de');
        $this->card('ar');

        $this->get('/@layla')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertInertia(fn (AssertableInertia $page) => $page->where('i18n.locale', 'ar'));
    }

    public function test_other_languages_stay_left_to_right(): void
    {
        $this->card('de');

        $this->get('/@layla')->assertSee('<html lang="de" dir="ltr"', false);
    }

    public function test_the_cards_forms_answer_in_its_language(): void
    {
        $this->card('de');

        $this->from('/@layla')
            ->post('/@layla/inquiry', [])
            ->assertSessionHasErrors();

        $messages = collect(session('errors')->all());

        $this->assertNotEmpty($messages);
        $this->assertTrue(
            $messages->every(fn (string $message): bool => str_contains($message, 'erforderlich')),
            'Expected German messages, got: '.$messages->implode(' | '),
        );
    }

    public function test_the_owner_can_set_and_clear_the_card_language(): void
    {
        $profile = $this->card(null);
        $this->actingAs($profile->user);

        $this->patch("/my/profiles/{$profile->id}", ['name' => 'Layla Haddad', 'locale' => 'de'])
            ->assertSessionHasNoErrors();
        $this->assertSame('de', $profile->fresh()->locale);

        $this->patch("/my/profiles/{$profile->id}", ['name' => 'Layla Haddad', 'locale' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($profile->fresh()->locale);

        $this->patch("/my/profiles/{$profile->id}", ['name' => 'Layla Haddad', 'locale' => 'xx'])
            ->assertSessionHasErrors('locale');
    }

    public function test_an_unknown_card_is_still_a_plain_404(): void
    {
        $this->get('/@nobody')->assertNotFound();
    }
}
