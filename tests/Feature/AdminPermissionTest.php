<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPermissionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, ?int $roleId = null): User
    {
        $user = new User();
        $user->name = ucfirst($role).' Tester';
        $user->username = $role.'_'.Str::lower(Str::random(5));
        $user->email = $role.'_'.Str::lower(Str::random(6)).'@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-'.Str::upper(Str::random(6));
        $user->role = $role;
        $user->role_id = $roleId;
        $user->referral_code = $user->uid;
        $user->save();

        return $user;
    }

    public function test_support_staff_cannot_open_settings_or_payments_but_can_work_tickets(): void
    {
        $support = $this->makeUser('support');

        $this->actingAs($support)->get('/settings')->assertStatus(403);
        $this->actingAs($support)->get('/payments/settings')->assertStatus(403);
        $this->actingAs($support)->get('/dashboard')->assertOk();
        $this->actingAs($support)->get('/users')->assertOk();
        $this->actingAs($support)->get('/admin/support-tickets')->assertOk();
    }

    public function test_editor_can_manage_content_but_not_users_or_settings(): void
    {
        $editor = $this->makeUser('editor');

        $this->actingAs($editor)->get('/series')->assertOk();
        $this->actingAs($editor)->get('/media')->assertOk();
        $this->actingAs($editor)->get('/settings')->assertStatus(403);
        $this->actingAs($editor)->get('/users')->assertStatus(403);
    }

    public function test_custom_role_permissions_are_enforced(): void
    {
        $role = Role::create([
            'name' => 'Series Manager',
            'slug' => 'series_manager',
            'permissions' => ['manage_series'],
            'is_system' => false,
        ]);
        $manager = $this->makeUser('series_manager', $role->id);

        $this->actingAs($manager)->get('/series')->assertOk();
        $this->actingAs($manager)->get('/settings')->assertStatus(403);
        $this->actingAs($manager)->get('/roles')->assertStatus(403);
    }

    public function test_admin_and_super_admin_keep_full_access(): void
    {
        $admin = $this->makeUser('admin');
        $superAdmin = $this->makeUser('super_admin');

        $this->actingAs($admin)->get('/settings')->assertOk();
        $this->actingAs($admin)->get('/payments/settings')->assertOk();
        $this->actingAs($superAdmin)->get('/roles')->assertOk();
    }

    public function test_delete_requests_need_the_delete_permission(): void
    {
        $moderator = $this->makeUser('moderator');
        $victim = $this->makeUser('user');

        $this->actingAs($moderator)->get('/users')->assertOk();
        $this->actingAs($moderator)->delete('/users/'.$victim->id)->assertStatus(403);
        $this->assertDatabaseHas('users', ['id' => $victim->id]);
    }
}
