<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebGoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT_ID = 'web-client-123.apps.googleusercontent.com';

    private function configureGoogle(): void
    {
        setting_put('google_oauth_enabled', '1');
        setting_put('google_client_id', self::CLIENT_ID);
        setting_put('google_client_secret', 'web-client-secret');
    }

    private function base64url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /**
     * Builds a signed Google id_token and the matching JWKS document.
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function signedGoogleToken(array $claims): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $details = openssl_pkey_get_details($key);
        $kid = 'test-kid';
        $jwks = ['keys' => [[
            'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => $kid,
            'n' => $this->base64url($details['rsa']['n']),
            'e' => $this->base64url($details['rsa']['e']),
        ]]];
        $header = $this->base64url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $kid]));
        $payload = $this->base64url((string) json_encode(array_merge([
            'iss' => 'https://accounts.google.com',
            'aud' => self::CLIENT_ID,
            'sub' => 'google-sub-1',
            'email' => 'google.web@example.com',
            'email_verified' => true,
            'name' => 'Google Web User',
            'iat' => time(),
            'exp' => time() + 3600,
        ], $claims)));
        openssl_sign($header.'.'.$payload, $signature, $key, OPENSSL_ALGO_SHA256);

        return [$header.'.'.$payload.'.'.$this->base64url($signature), $jwks];
    }

    public function test_google_login_reports_when_it_is_not_configured(): void
    {
        setting_put('google_oauth_enabled', '1');
        setting_put('google_client_id', '');
        setting_put('google_client_secret', '');

        $this->get('/auth/google')->assertRedirect('/login')->assertSessionHas('error');
    }

    public function test_google_login_redirects_to_the_consent_screen(): void
    {
        $this->configureGoogle();

        $response = $this->get('/auth/google?redirect=/wallet');
        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $this->assertStringContainsString('client_id='.urlencode(self::CLIENT_ID), $location);
        $this->assertStringContainsString('redirect_uri='.urlencode(route('social.google.callback')), $location);
        $this->assertStringContainsString('response_type=code', $location);
        $this->assertStringContainsString('scope=openid', $location);
        $this->assertNotEmpty(session('oauth.google.state'));
        $this->assertSame('/wallet', session('oauth.google.redirect'));
    }

    public function test_callback_rejects_a_mismatched_state(): void
    {
        $this->configureGoogle();

        $this->withSession(['oauth.google.state' => 'expected-state'])
            ->get('/auth/google/callback?code=abc&state=wrong-state')
            ->assertRedirect('/login')
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_callback_creates_and_logs_in_a_new_google_user(): void
    {
        $this->configureGoogle();
        [$idToken, $jwks] = $this->signedGoogleToken([]);
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'at', 'id_token' => $idToken], 200),
            'www.googleapis.com/oauth2/v3/certs' => Http::response($jwks, 200),
        ]);

        $this->withSession(['oauth.google.state' => 'good-state', 'oauth.google.redirect' => '/wallet'])
            ->get('/auth/google/callback?code=abc&state=good-state')
            ->assertRedirect('/wallet');

        $user = User::where('email', 'google.web@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google', $user->provider);
        $this->assertSame('google-sub-1', $user->provider_id);
        $this->assertNotNull($user->email_verified_at);

        Http::assertSent(fn ($request) => str_ends_with($request->url(), 'oauth2.googleapis.com/token')
            && $request['code'] === 'abc'
            && $request['client_id'] === self::CLIENT_ID
            && $request['client_secret'] === 'web-client-secret'
            && $request['redirect_uri'] === route('social.google.callback'));
    }

    public function test_callback_logs_in_an_existing_email_account_without_duplicating_it(): void
    {
        $this->configureGoogle();
        $existing = new User();
        $existing->name = 'Existing';
        $existing->username = 'existing_'.Str::lower(Str::random(5));
        $existing->email = 'existing@example.com';
        $existing->password = 'secret-password';
        $existing->uid = 'DR-'.Str::upper(Str::random(6));
        $existing->role = 'user';
        $existing->referral_code = $existing->uid;
        $existing->save();

        [$idToken, $jwks] = $this->signedGoogleToken(['email' => 'existing@example.com', 'sub' => 'google-sub-existing']);
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['id_token' => $idToken], 200),
            'www.googleapis.com/oauth2/v3/certs' => Http::response($jwks, 200),
        ]);

        $this->withSession(['oauth.google.state' => 's'])
            ->get('/auth/google/callback?code=abc&state=s')
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($existing);
        $this->assertSame(1, User::where('email', 'existing@example.com')->count());
    }

    public function test_callback_rejects_tokens_for_another_client_or_banned_users(): void
    {
        $this->configureGoogle();
        [$wrongAudToken, $jwks] = $this->signedGoogleToken(['aud' => 'someone-else.apps.googleusercontent.com']);
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['id_token' => $wrongAudToken], 200),
            'www.googleapis.com/oauth2/v3/certs' => Http::response($jwks, 200),
        ]);

        $this->withSession(['oauth.google.state' => 's'])
            ->get('/auth/google/callback?code=abc&state=s')
            ->assertRedirect('/login')
            ->assertSessionHas('error');
        $this->assertGuest();

        $banned = new User();
        $banned->name = 'Banned';
        $banned->username = 'banned_'.Str::lower(Str::random(5));
        $banned->email = 'banned@example.com';
        $banned->password = 'secret-password';
        $banned->uid = 'DR-'.Str::upper(Str::random(6));
        $banned->role = 'user';
        $banned->is_banned = true;
        $banned->referral_code = $banned->uid;
        $banned->save();

        [$bannedToken, $jwks2] = $this->signedGoogleToken(['email' => 'banned@example.com', 'sub' => 'sub-banned']);
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['id_token' => $bannedToken], 200),
            'www.googleapis.com/oauth2/v3/certs' => Http::response($jwks2, 200),
        ]);
        $this->app['auth']->forgetGuards();

        $this->withSession(['oauth.google.state' => 's2'])
            ->get('/auth/google/callback?code=abc&state=s2')
            ->assertRedirect('/login')
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_callback_handles_denied_consent(): void
    {
        $this->configureGoogle();

        $this->withSession(['oauth.google.state' => 's'])
            ->get('/auth/google/callback?error=access_denied&state=s')
            ->assertRedirect('/login')
            ->assertSessionHas('error');
    }

    public function test_login_page_keeps_the_redirect_param_on_the_google_button(): void
    {
        $this->get('/login?redirect=/wallet')->assertOk()->assertSee('auth/google?redirect='.urlencode('/wallet'), false);
    }
}
