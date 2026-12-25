<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SocialLoginVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'ViralStories_android_d24d914ee0526a1114a533ab1bbaa156';

    private const KID = 'test-key-1';

    /** @var resource|\OpenSSLAsymmetricKey */
    private $privateKey;

    private array $jwks = [];

    protected function setUp(): void
    {
        parent::setUp();
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->privateKey = $key;
        $details = openssl_pkey_get_details($key);
        $this->jwks = ['keys' => [[
            'kty' => 'RSA',
            'alg' => 'RS256',
            'use' => 'sig',
            'kid' => self::KID,
            'n' => $this->base64url($details['rsa']['n']),
            'e' => $this->base64url($details['rsa']['e']),
        ]]];
    }

    private function base64url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function jwt(array $claims, ?\OpenSSLAsymmetricKey $key = null, string $kid = self::KID): string
    {
        $header = $this->base64url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $kid]));
        $payload = $this->base64url((string) json_encode($claims));
        openssl_sign($header.'.'.$payload, $signature, $key ?? $this->privateKey, OPENSSL_ALGO_SHA256);

        return $header.'.'.$payload.'.'.$this->base64url($signature);
    }

    private function headers(): array
    {
        return [
            'X-App-Key' => self::KEY,
            'X-App-Platform' => 'android',
            'Accept' => 'application/json',
        ];
    }

    private function googleClaims(array $overrides = []): array
    {
        return array_merge([
            'iss' => 'https://accounts.google.com',
            'aud' => 'test-google-client-id',
            'sub' => 'google-user-123',
            'email' => 'google.user@example.com',
            'email_verified' => true,
            'name' => 'Google User',
            'iat' => time(),
            'exp' => time() + 3600,
        ], $overrides);
    }

    public function test_a_forged_google_token_cannot_log_in(): void
    {
        setting_put('google_client_id', 'test-google-client-id');
        Http::fake(['www.googleapis.com/oauth2/v3/certs' => Http::response($this->jwks, 200)]);

        $forged = $this->base64url('{"alg":"RS256","typ":"JWT","kid":"'.self::KID.'"}').'.'
            .$this->base64url(json_encode($this->googleClaims())).'.'.$this->base64url('not-a-real-signature');

        $this->postJson('/api/v1/auth/google', ['id_token' => $forged], $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        $this->assertSame(0, User::where('email', 'google.user@example.com')->count());
    }

    public function test_a_valid_signed_google_token_logs_the_user_in(): void
    {
        setting_put('google_client_id', 'test-google-client-id');
        Http::fake(['www.googleapis.com/oauth2/v3/certs' => Http::response($this->jwks, 200)]);

        $this->postJson('/api/v1/auth/google', ['id_token' => $this->jwt($this->googleClaims())], $this->headers())
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseHas('users', ['email' => 'google.user@example.com']);
    }

    public function test_google_tokens_signed_by_another_key_are_rejected(): void
    {
        setting_put('google_client_id', 'test-google-client-id');
        Http::fake(['www.googleapis.com/oauth2/v3/certs' => Http::response($this->jwks, 200)]);

        $otherKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $token = $this->jwt($this->googleClaims(), $otherKey);

        $this->postJson('/api/v1/auth/google', ['id_token' => $token], $this->headers())->assertStatus(422);
    }

    public function test_expired_and_wrong_audience_google_tokens_are_rejected(): void
    {
        setting_put('google_client_id', 'test-google-client-id');
        Http::fake(['www.googleapis.com/oauth2/v3/certs' => Http::response($this->jwks, 200)]);

        $this->postJson('/api/v1/auth/google', ['id_token' => $this->jwt($this->googleClaims(['exp' => time() - 600]))], $this->headers())
            ->assertStatus(422);

        $this->postJson('/api/v1/auth/google', ['id_token' => $this->jwt($this->googleClaims(['aud' => 'someone-elses-app']))], $this->headers())
            ->assertStatus(422);

        $this->postJson('/api/v1/auth/google', ['id_token' => $this->jwt($this->googleClaims(['iss' => 'https://evil.example']))], $this->headers())
            ->assertStatus(422);

        $this->postJson('/api/v1/auth/google', ['id_token' => $this->jwt($this->googleClaims(['email_verified' => false]))], $this->headers())
            ->assertStatus(422);
    }

    public function test_firebase_phone_tokens_are_verified(): void
    {
        setting_put('firebase_project_id', 'demo-project');
        Http::fake([
            'www.googleapis.com/service_accounts/v1/jwk/securetoken@system.gserviceaccount.com' => Http::response($this->jwks, 200),
        ]);

        $claims = [
            'iss' => 'https://securetoken.google.com/demo-project',
            'aud' => 'demo-project',
            'sub' => 'firebase-uid-1',
            'phone_number' => '+2348012345678',
            'iat' => time(),
            'exp' => time() + 3600,
        ];

        $this->postJson('/api/v1/auth/phone', ['firebase_id_token' => $this->jwt($claims)], $this->headers())
            ->assertOk()
            ->assertJsonPath('status', true);
        $this->assertDatabaseHas('users', ['phone' => '+2348012345678']);

        // A token minted for another Firebase project must not be accepted.
        $this->postJson('/api/v1/auth/phone', ['firebase_id_token' => $this->jwt(array_merge($claims, ['aud' => 'other-project']))], $this->headers())
            ->assertStatus(422);

        // A forged token (unsigned payload) must not be accepted.
        $forged = $this->base64url('{"alg":"RS256","kid":"'.self::KID.'"}').'.'.$this->base64url(json_encode($claims)).'.'.$this->base64url('nope');
        $this->postJson('/api/v1/auth/phone', ['firebase_id_token' => $forged], $this->headers())->assertStatus(422);
    }
}
