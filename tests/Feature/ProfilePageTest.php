<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'DrameReel';
        $admin->username = 'superadmin';
        $admin->email = 'admin@smartappspro.online';
        $admin->password = 'Admin@123456';
        $admin->uid = 'DR-ZDEF4C';
        $admin->role = 'super_admin';
        $admin->referral_code = 'DR-ZDEF4C';
        $admin->save();

        return $admin;
    }

    public function test_profile_page_renders_account_and_password_cards(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->get('/profile');

        $response->assertOk()
            ->assertSee('Account Settings')
            ->assertSee('Manage your personal profile, avatar, and security settings.')
            ->assertSee('Profile Information')
            ->assertSee('Update your account details and profile photo.')
            ->assertSee('Change Avatar')
            ->assertSee('JPG, PNG, or WEBP up to 2MB.')
            ->assertSee('alt="DrameReel"', false)
            ->assertSee('class="w-20 h-20 rounded-full object-cover border-2 border-indigo-500 shadow-md"', false)
            ->assertSee('value="DrameReel"', false)
            ->assertSee('value="superadmin"', false)
            ->assertSee('value="admin@smartappspro.online"', false)
            ->assertSee('Save Changes')
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('Security &amp; Password', false)
            ->assertSee('Ensure your account is using a long and secure password.')
            ->assertSee('Current Password')
            ->assertSee('New Password')
            ->assertSee('Confirm New Password')
            ->assertSee('action="' . url('/profile/password') . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('Update Password')
            ->assertSee('data-lucide="shield" class="w-4 h-4"', false);
    }

    public function test_profile_can_be_updated_with_patch(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->patch('/profile', [
                'name' => 'Renamed Admin',
                'username' => 'renamed_admin',
                'email' => 'admin@smartappspro.online',
                'phone' => '+15550001111',
            ])
            ->assertRedirect();

        $admin->refresh();
        $this->assertSame('Renamed Admin', $admin->name);
        $this->assertSame('renamed_admin', $admin->username);
        $this->assertSame('+15550001111', $admin->phone);
    }

    public function test_password_can_be_changed_with_put(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->put('/profile/password', [
                'current_password' => 'Admin@123456',
                'password' => 'NewSecret123',
                'password_confirmation' => 'NewSecret123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('NewSecret123', $admin->fresh()->password));

        $this->actingAs($admin)
            ->put('/profile/password', [
                'current_password' => 'WrongPassword',
                'password' => 'AnotherSecret123',
                'password_confirmation' => 'AnotherSecret123',
            ])
            ->assertSessionHasErrors('current_password');
    }
}
