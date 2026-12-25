<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user', bool $withTwoFactor = false): array
    {
        $secret = Totp::secret();
        $user = new User();
        $user->name = 'Two Factor User';
        $user->username = 'twofactor_'.Str::lower(Str::random(5));
        $user->email = 'twofactor_'.Str::lower(Str::random(6)).'@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-'.Str::upper(Str::random(6));
        $user->role = $role;
        $user->referral_code = $user->uid;
        if ($withTwoFactor) {
            $user->two_factor_secret = ['secret' => $secret];
            $user->two_factor_confirmed_at = now();
        }
        $user->save();

        return [$user, $secret];
    }

    public function test_password_login_with_two_factor_enabled_pauses_for_the_code(): void
    {
        [$user, $secret] = $this->makeUser('user', true);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password'])
            ->assertRedirect('/login/2fa');

        $this->assertGuest();
        $this->assertSame($user->id, session('login.2fa.user_id'));

        $this->get('/login/2fa')->assertOk()->assertSee('Two-Factor Verification');
    }

    public function test_wrong_code_is_rejected_and_correct_code_completes_login(): void
    {
        [$user, $secret] = $this->makeUser('user', true);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password'])->assertRedirect('/login/2fa');

        $this->post('/login/2fa', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/login/2fa', ['code' => Totp::code($secret)])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertNull(session('login.2fa'));
    }

    public function test_admin_with_two_factor_lands_on_the_dashboard_after_verifying(): void
    {
        [$admin, $secret] = $this->makeUser('super_admin', true);

        $this->post('/login', ['email' => $admin->email, 'password' => 'secret-password'])->assertRedirect('/login/2fa');
        $this->post('/login/2fa', ['code' => Totp::code($secret)])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
    }

    public function test_two_factor_page_requires_a_pending_login(): void
    {
        $this->get('/login/2fa')->assertRedirect('/login');
        $this->post('/login/2fa', ['code' => '123456'])->assertRedirect('/login');
    }

    public function test_login_ignores_open_redirect_targets(): void
    {
        [$user] = $this->makeUser('user', false);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password', 'redirect' => '//evil.example/phish'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        auth()->logout();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password', 'redirect' => '/wallet'])
            ->assertRedirect('/wallet');
    }
}
