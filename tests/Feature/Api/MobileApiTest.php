<?php

namespace Tests\Feature\Api;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_returns_token_and_creates_profile(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Jo Tester', 'email' => 'jo@example.com',
            'password' => 'Str0ng-Pass!word1', 'title' => 'Dev', 'city' => 'Cairo',
        ])->assertCreated()->assertJsonStructure(['token', 'data' => ['id', 'email']]);

        $user = User::where('email', 'jo@example.com')->firstOrFail();
        $this->assertSame('Cairo', $user->profiles()->first()->location);
    }

    public function test_login_rejects_bad_credentials_with_field_errors(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'nope'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_requests_without_token_are_unauthenticated(): void
    {
        $this->getJson('/api/v1/sync')->assertUnauthorized();
    }

    public function test_sync_and_profile_crud_are_scoped_to_owner(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $id = $this->postJson('/api/v1/profiles', ['name' => 'A', 'title' => 'B', 'city' => 'C'])
            ->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/profiles/$id", ['title' => 'New'])->assertOk()->assertJsonPath('data.title', 'New');
        $this->getJson('/api/v1/sync')->assertOk()->assertJsonStructure(['data' => ['user', 'profiles', 'counts']]);

        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $this->patchJson("/api/v1/profiles/$id", ['title' => 'Hack'])->assertForbidden();
    }

    public function test_logout_revokes_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('t')->plainTextToken;
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_posts_and_contacts_belong_to_the_current_card(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Pat', 'email' => 'pat@example.com', 'password' => 'Str0ng-Pass!word1', 'title' => 'T', 'city' => 'C',
        ]);
        $user = User::where('email', 'pat@example.com')->firstOrFail();
        Sanctum::actingAs($user);

        $post = $this->postJson('/api/v1/posts', ['caption' => 'Hello'])->assertCreated()->json('data.id');
        $this->getJson('/api/v1/posts')->assertOk()->assertJsonCount(1, 'data');
        $contact = $this->postJson('/api/v1/contacts', ['type' => 'phone', 'value' => '+201000000000'])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/contacts', ['type' => 'fax', 'value' => 'x'])->assertStatus(422);

        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson("/api/v1/posts/$post")->assertForbidden();
        $this->deleteJson("/api/v1/contacts/$contact")->assertForbidden();
    }
}
