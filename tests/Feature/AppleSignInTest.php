<?php

namespace Tests\Feature;

use App\Support\SocialProviders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Ecdsa\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Tests\TestCase;

class AppleSignInTest extends TestCase
{
    use RefreshDatabase;

    private string $keyPath;

    private string $publicKey;

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $this->assertNotFalse($key);

        openssl_pkey_export($key, $pem);
        $this->publicKey = openssl_pkey_get_details($key)['key'];

        $this->keyPath = tempnam(sys_get_temp_dir(), 'apple').'.p8';
        file_put_contents($this->keyPath, $pem);
    }

    protected function tearDown(): void
    {
        @unlink($this->keyPath);

        parent::tearDown();
    }

    /**
     * @param  array<string, string|null>  $overrides
     */
    private function configureApple(array $overrides = []): void
    {
        config()->set('services.apple', array_merge([
            'client_id' => 'com.example.web',
            'client_secret' => null,
            'team_id' => 'TEAM123456',
            'key_id' => 'KEY1234567',
            'private_key' => $this->keyPath,
            'redirect' => '/visitor/auth/apple/callback',
        ], $overrides));
    }

    public function test_apple_is_ready_with_a_key_and_no_hand_made_secret(): void
    {
        $this->configureApple();

        $this->assertTrue(SocialProviders::isConfigured('apple'));
    }

    public function test_apple_is_not_ready_while_any_part_of_the_key_is_missing(): void
    {
        foreach (['team_id', 'key_id', 'private_key', 'client_id'] as $missing) {
            $this->configureApple([$missing => null]);

            $this->assertFalse(SocialProviders::isConfigured('apple'), "Ready without {$missing}");
        }

        // A path to a file that is not there is no key at all.
        $this->configureApple(['private_key' => $this->keyPath.'.gone']);
        $this->assertFalse(SocialProviders::isConfigured('apple'));
    }

    public function test_an_empty_env_line_does_not_count_as_a_secret(): void
    {
        config()->set('services.google', ['client_id' => 'id', 'client_secret' => '']);

        $this->assertFalse(SocialProviders::isConfigured('google'));
    }

    public function test_the_client_secret_is_signed_fresh_from_the_key(): void
    {
        $this->configureApple();

        $provider = Socialite::driver('apple');
        $secret = (fn () => $this->getClientSecret())->call($provider);

        $this->assertIsString($secret);

        $jwt = Configuration::forAsymmetricSigner(
            new Sha256,
            InMemory::plainText(file_get_contents($this->keyPath)),
            InMemory::plainText($this->publicKey),
        );

        $token = $jwt->parser()->parse($secret);
        $this->assertInstanceOf(UnencryptedToken::class, $token);

        // Signed with this key, and saying who it is for the way Apple asks.
        $this->assertTrue($jwt->validator()->validate($token, new SignedWith($jwt->signer(), $jwt->verificationKey())));
        $this->assertSame('KEY1234567', $token->headers()->get('kid'));
        $this->assertSame('TEAM123456', $token->claims()->get('iss'));
        $this->assertSame('com.example.web', $token->claims()->get('sub'));
        $this->assertSame(['https://appleid.apple.com'], $token->claims()->get('aud'));
        $this->assertTrue($token->claims()->get('exp') > now()->toImmutable());
        $this->assertTrue($token->claims()->get('exp') <= now()->addHour()->toImmutable());
    }

    public function test_apples_posted_answer_is_passed_on_to_the_callback(): void
    {
        foreach (['/auth/apple/callback', '/visitor/auth/apple/callback'] as $path) {
            // No CSRF token: Apple's form cannot have one.
            $this->post($path, ['code' => 'abc', 'state' => 'xyz', 'user' => '{"name":{"firstName":"Lena"}}', 'id_token' => 'ignored'])
                ->assertStatus(303)
                ->assertRedirect(url($path).'?'.http_build_query([
                    'code' => 'abc',
                    'state' => 'xyz',
                    'user' => '{"name":{"firstName":"Lena"}}',
                ]));
        }
    }

    public function test_only_apple_answers_with_a_post(): void
    {
        $this->post('/auth/google/callback', ['code' => 'abc'])->assertNotFound();
        $this->post('/visitor/auth/facebook/callback', ['code' => 'abc'])->assertNotFound();
    }
}
