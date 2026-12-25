<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        $user = new User();
        $user->name = ucfirst($role).' User';
        $user->username = $role.'_'.Str::lower(Str::random(5));
        $user->email = $role.'_'.Str::lower(Str::random(6)).'@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-'.Str::upper(Str::random(6));
        $user->role = $role;
        $user->referral_code = $user->uid;
        $user->save();

        return $user;
    }

    public function test_visitors_see_the_maintenance_page_while_public_pages_are_off(): void
    {
        setting_put('maintenance_mode', '1');

        $this->get('/')->assertStatus(503)->assertSee('Under Maintenance');
        $this->get('/dramas')->assertStatus(503);
    }

    public function test_guests_can_still_open_the_login_page_during_maintenance(): void
    {
        setting_put('maintenance_mode', '1');

        $this->get('/login')->assertOk()->assertSee('Welcome Back');
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
    }

    public function test_admin_can_log_in_during_maintenance_and_reach_the_dashboard(): void
    {
        setting_put('maintenance_mode', '1');
        $admin = $this->makeUser('super_admin');

        $this->post('/login', ['email' => $admin->email, 'password' => 'secret-password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->get('/dashboard')->assertOk();
        $this->get('/')->assertOk();
    }

    public function test_regular_user_can_log_in_but_still_sees_maintenance(): void
    {
        setting_put('maintenance_mode', '1');
        $user = $this->makeUser('user');

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertStatus(503);
    }
}
