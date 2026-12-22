<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RoleManagementPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Role Admin';
        $admin->username = 'role_admin_' . Str::lower(Str::random(5));
        $admin->email = 'role_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->role_id = 1;
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function seedRoles(): void
    {
        Role::create(['id' => 1, 'name' => 'Super Admin', 'slug' => 'super_admin', 'is_system' => true, 'permissions' => ['view_users', 'manage_roles']]);
        Role::create(['id' => 2, 'name' => 'Admin', 'slug' => 'admin', 'is_system' => true, 'permissions' => ['view_users', 'manage_categories']]);
        Role::create(['id' => 3, 'name' => 'Moderator', 'slug' => 'moderator', 'is_system' => false, 'permissions' => ['view_support_tickets']]);
    }

    public function test_page_renders_the_demo_role_cards_and_modals(): void
    {
        $this->seedRoles();
        $first = $this->makeAdmin();
        $second = $this->makeAdmin();

        $html = $this->actingAs($first)->get('/roles')->assertOk()->getContent();

        $this->assertStringContainsString('<span class="sm:hidden">Roles &amp; Perm…</span>', $html);
        $this->assertStringContainsString('<span class="hidden sm:inline">Roles &amp; Permissions</span>', $html);
        $this->assertStringContainsString('Roles & Access Control', $html);
        $this->assertStringContainsString('Configure Spatie RBAC permissions for Super Admin, Admin, Moderator, Editor, and Support.', $html);
        $this->assertStringContainsString('<i data-lucide="shield-plus" class="w-4 h-4"></i>        <span>Create New Role</span>', $html);
        $this->assertStringContainsString('x-data="{ createModal: false, editModal: false, activeRole: null }"', $html);
        $this->assertStringContainsString('grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6', $html);
        $this->assertStringContainsString('Granted Permissions (2)', $html);
        $this->assertStringContainsString('Granted Permissions (1)', $html);
        $this->assertStringContainsString('ID: #1', $html);
        $this->assertStringContainsString('Protected System Role', $html);
        $this->assertStringContainsString('2 Users', $html);
        $this->assertStringContainsString('@click="activeRole = {&quot;id&quot;:2,&quot;name&quot;:&quot;Admin&quot;,&quot;permissions&quot;:[&quot;view_users&quot;,&quot;manage_categories&quot;]}; editModal = true"', $html);
        $this->assertStringContainsString('class="inline" onsubmit="return confirm(\'Delete this role?\')"', $html);
        $this->assertStringContainsString('action="' . url('/roles/2') . '"', $html);
        $this->assertStringContainsString('placeholder="e.g. Content Manager"', $html);
        $this->assertStringContainsString(':action="\'/roles/\' + activeRole.id"', $html);
        $this->assertStringContainsString(":checked=\"activeRole.permissions.includes('manage_roles')\"", $html);
        $this->assertStringContainsString('<span>Create Role</span>', $html);
        $this->assertStringContainsString('<span>Save Changes</span>', $html);
    }

    public function test_role_can_be_created_and_updated(): void
    {
        $this->seedRoles();
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/roles', ['name' => 'Content Manager', 'permissions' => ['view_users', 'manage_series']])
            ->assertRedirect();

        $role = Role::where('name', 'Content Manager')->firstOrFail();
        $this->assertSame('content_manager', $role->slug);
        $this->assertFalse($role->is_system);
        $this->assertSame(['view_users', 'manage_series'], $role->permissions);

        $this->actingAs($admin)
            ->put('/roles/' . $role->id, ['name' => 'Content Lead', 'permissions' => ['manage_series']])
            ->assertRedirect();

        $role->refresh();
        $this->assertSame('Content Lead', $role->name);
        $this->assertSame(['manage_series'], $role->permissions);
    }

    public function test_protected_super_admin_role_cannot_be_changed_or_deleted(): void
    {
        $this->seedRoles();
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->put('/roles/1', ['name' => 'Hacked', 'permissions' => []])->assertRedirect();
        $this->actingAs($admin)->delete('/roles/1')->assertRedirect();

        $superAdmin = Role::find(1);
        $this->assertSame('Super Admin', $superAdmin->name);
        $this->assertSame(['view_users', 'manage_roles'], $superAdmin->permissions);
    }

    public function test_role_assigned_to_users_cannot_be_deleted(): void
    {
        $this->seedRoles();
        $admin = $this->makeAdmin();
        Role::create(['id' => 4, 'name' => 'Support', 'slug' => 'support', 'is_system' => false, 'permissions' => []]);
        $agent = $this->makeAdmin();
        $agent->role_id = 4;
        $agent->save();

        $this->actingAs($admin)->delete('/roles/4')->assertRedirect();
        $this->assertNotNull(Role::find(4));

        $this->actingAs($admin)->delete('/roles/3')->assertRedirect();
        $this->assertNull(Role::find(3));
    }
}
