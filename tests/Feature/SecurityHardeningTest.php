<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'ViralStories_android_d24d914ee0526a1114a533ab1bbaa156';

    private function makeUser(): User
    {
        $user = new User();
        $user->name = 'Security User';
        $user->username = 'security_'.Str::lower(Str::random(5));
        $user->email = 'security_'.Str::lower(Str::random(6)).'@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-'.Str::upper(Str::random(6));
        $user->role = 'user';
        $user->referral_code = $user->uid;
        $user->save();

        return $user;
    }

    private function apiHeaders(?string $token = null): array
    {
        $headers = ['X-App-Key' => self::KEY, 'X-App-Platform' => 'android', 'Accept' => 'application/json'];
        if ($token) {
            $headers['Authorization'] = 'Bearer '.$token;
        }

        return $headers;
    }

    public function test_web_login_is_rate_limited(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertRedirect();
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertStatus(429);
    }

    public function test_api_auth_endpoints_are_rate_limited(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong'], $this->apiHeaders())->assertStatus(401);
        }
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong'], $this->apiHeaders())->assertStatus(429);
    }

    public function test_rate_limiters_are_registered(): void
    {
        foreach (['login', 'two-factor', 'register', 'password-reset', 'api-auth', 'api'] as $name) {
            $this->assertNotNull(RateLimiter::limiter($name), 'Missing rate limiter: '.$name);
        }
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->getJson('/api/v1/app-config', $this->apiHeaders())
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_sanctum_tokens_expire(): void
    {
        $this->assertGreaterThan(0, (int) config('sanctum.expiration'));

        $user = $this->makeUser();
        $token = $user->createToken('app');
        $plain = $token->plainTextToken;

        $this->getJson('/api/v1/auth/me', $this->apiHeaders($plain))->assertOk();

        $token->accessToken->forceFill(['created_at' => now()->subDays(31)])->save();
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/auth/me', $this->apiHeaders($plain))->assertStatus(401);
    }

    public function test_direct_video_downloads_are_denied_by_the_media_htaccess(): void
    {
        $path = public_path('storage/media/.htaccess');
        $this->assertFileExists($path);
        $contents = (string) file_get_contents($path);
        $this->assertStringContainsString('mp4', $contents);
        $this->assertStringContainsString('Require all denied', $contents);
    }
}
