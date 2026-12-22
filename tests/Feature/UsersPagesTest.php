<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\MembershipPackage;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UsersPagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(int $id = 1): User
    {
        $admin = new User();
        $admin->id = $id;
        $admin->name = 'DrameReel';
        $admin->username = 'superadmin';
        $admin->email = 'admin@smartappspro.online';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-ZDEF4C';
        $admin->role = 'super_admin';
        $admin->status = 'active';
        $admin->coins = 60220;
        $admin->phone = '+1234567890';
        $admin->referral_code = 'DR-ZDEF4C';
        $admin->save();

        return $admin;
    }

    private function makeUser(array $overrides = []): User
    {
        $user = new User();
        $user->name = $overrides['name'] ?? 'World History';
        $user->username = $overrides['username'] ?? 'Drama_16928';
        $user->email = $overrides['email'] ?? 'world@example.com';
        $user->password = 'secret-password';
        $user->uid = $overrides['uid'] ?? 'DR-S1Z004';
        $user->role = $overrides['role'] ?? 'user';
        $user->status = $overrides['status'] ?? 'active';
        $user->coins = $overrides['coins'] ?? 10;
        $user->provider = $overrides['provider'] ?? 'google';
        $user->signup_source = $overrides['signup_source'] ?? 'App';
        $user->phone = $overrides['phone'] ?? null;
        $user->email_verified_at = $overrides['verified'] ?? now();
        $user->referral_code = $user->uid;
        if (isset($overrides['id'])) $user->id = $overrides['id'];
        $user->save();

        return $user;
    }

    private function makePackage(): MembershipPackage
    {
        $pkg = new MembershipPackage();
        $pkg->code = 'vip_7_days';
        $pkg->name = 'Vip 7 day';
        $pkg->days = 7;
        $pkg->amount = 5;
        $pkg->currency = 'USD';
        $pkg->is_active = true;
        $pkg->sort_order = 0;
        $pkg->save();

        return $pkg;
    }

    public function test_users_index_pins_staff_first_and_renders_row_variants(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeUser(['id' => 172, 'name' => 'World History', 'coins' => 10, 'provider' => 'google', 'signup_source' => 'App']);
        $demoUser = $this->makeUser(['id' => 54, 'name' => 'Demo User', 'username' => 'a', 'email' => 'user@smartappspro.online', 'uid' => 'DR-KHNTWD', 'coins' => 39930, 'provider' => 'email', 'signup_source' => 'Web']);

        $response = $this->actingAs($admin)->get('/users');

        $response->assertOk()
            ->assertSee('Users & Accounts', false)
            ->assertSee('Manage mobile app users, web users, VIP members, coin wallets, and pinned staff accounts.')
            ->assertSee('Search code (DR-XXX), name, email, phone...')
            ->assertSee('All Statuses')
            ->assertSee('All Roles')
            ->assertSee('<option value="Super Admin" >Super Admin</option>', false)
            ->assertSee('Apply Filters')
            ->assertSee('Export CSV')
            ->assertSee('Add New Account')
            ->assertSee('User UID / Name')
            ->assertSee('Coins Wallet')
            ->assertSee('Joined Date')
            ->assertSee('selectedIds = selectAll ? [' . $customer->id . ',' . $demoUser->id . '] : []', false)
            ->assertSee('value="1" x-model="selectedIds" disabled', false)
            // pinned staff row comes first
            ->assertSeeInOrder(['block truncate">DrameReel</a>', 'block truncate">World History</a>', 'block truncate">Demo User</a>'], false)
            ->assertSee('— Staff —')
            ->assertSee('bg-indigo-50/20 dark:bg-indigo-950/10', false)
            ->assertSee('rounded-full p-[3px] bg-indigo-500 dark:bg-indigo-400', false)
            ->assertSee('block truncate">DrameReel</a>', false)
            ->assertSee('>Admin</span>', false)
            ->assertSee('data-lucide="key" class="w-3 h-3"></i> Google', false)
            ->assertSee('data-lucide="smartphone" class="w-3 h-3"></i> App', false)
            ->assertSee('data-lucide="mail" class="w-3 h-3"></i> Email', false)
            ->assertSee('data-lucide="monitor" class="w-3 h-3"></i> Web', false)
            ->assertSee('data-lucide="coins" class="w-3.5 h-3.5 text-amber-500"></i>', false)
            ->assertSee('39,930')
            ->assertSee('> Active </span>', false)
            ->assertSee('@Drama_16928')
            // demo accounts keep their real email, everyone else is masked
            ->assertSee('mailto:user@smartappspro.online', false)
            ->assertSee('w•••@•••.com')
            ->assertSee('title="Ban User"', false)
            ->assertSee('confirmDeleteUser(172, \'World History\')', false)
            ->assertSee('id="bulkForm"', false)
            ->assertSee('Delete Selected Users?', false);
    }

    public function test_users_index_filters_and_empty_state(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeUser(['id' => 172, 'name' => 'World History']);

        $this->actingAs($admin)
            ->get('/users?search=World')
            ->assertOk()
            ->assertSee('World History')
            ->assertSee('title="Clear filters"', false)
            ->assertSee('value="World"', false);

        $this->actingAs($admin)
            ->get('/users?role=Super%20Admin')
            ->assertOk()
            ->assertSee('DrameReel')
            ->assertDontSee('World History');

        $this->actingAs($admin)
            ->get('/users?status=banned')
            ->assertOk()
            ->assertSee('No accounts found')
            ->assertSee('Try adjusting your filter parameters or create a new user account.')
            ->assertSee('data-lucide="inbox" class="w-6 h-6"', false)
            ->assertDontSee('value="' . $customer->id . '"', false);
    }

    public function test_create_and_edit_user_forms(): void
    {
        $admin = $this->makeAdmin();
        $pkg = $this->makePackage();
        $customer = $this->makeUser(['id' => 110, 'name' => 'new account', 'username' => 'Drama_68765', 'email' => 'someone@example.com', 'uid' => 'DR-KJJGKJ', 'phone' => '+91999999211', 'provider' => 'email', 'signup_source' => 'Web']);

        $this->actingAs($admin)->get('/users/create')
            ->assertOk()
            ->assertSee('Create New User')
            ->assertSee('>Create User</span>', false)
            ->assertSee('Initial Coins Balance 🪙')
            ->assertSee('name="coins_balance" value="50"', false);

        $this->actingAs($admin)->get('/users/110/edit')
            ->assertOk()
            ->assertSee('Edit User: new account')
            ->assertSee('DR-KJJGKJ')
            ->assertSee('value="s•••@•••.com"', false)
            ->assertSee('value="+91•••••211"', false)
            ->assertSee('Coins Wallet Balance 🪙')
            ->assertSee('New Password (leave blank to keep current)')
            ->assertSee('action="' . url('/users/110') . '"', false)
            ->assertSee('<input type="hidden" name="_method" value="PUT">', false)
            ->assertSee('Manual VIP')
            ->assertSee('Grant VIP membership manually without payment.')
            ->assertSee('No VIP')
            ->assertSee('action="' . url('/users/110/grant-vip') . '"', false)
            ->assertSee('data-duration="7">Vip 7 day (7 days)</option>', false)
            ->assertSee('confirmGrantVip()', false)
            ->assertSee('Open Profile');
    }

    public function test_updating_user_keeps_masked_contact_details_and_maps_role(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeUser(['id' => 110, 'name' => 'new account', 'email' => 'someone@example.com', 'phone' => '+91999999211', 'coins' => 10]);

        $this->actingAs($admin)->put('/users/110', [
            'name' => 'Renamed Account',
            'username' => 'Drama_68765',
            'email' => 's•••@•••.com',
            'phone' => '+91•••••211',
            'coins_balance' => 250,
            'role' => 'Moderator',
            'status' => 'inactive',
        ])->assertRedirect('/users/110')->assertSessionHas('success', 'User updated successfully.');

        $customer->refresh();
        $this->assertSame('Renamed Account', $customer->name);
        $this->assertSame('someone@example.com', $customer->email);
        $this->assertSame('+91999999211', $customer->phone);
        $this->assertSame(250, (int) $customer->coins);
        $this->assertSame('moderator', $customer->role);
        $this->assertSame('inactive', $customer->status);
    }

    public function test_vip_can_be_granted_from_package_and_revoked(): void
    {
        $admin = $this->makeAdmin();
        $pkg = $this->makePackage();
        $customer = $this->makeUser(['id' => 110]);

        $this->actingAs($admin)
            ->post('/users/110/grant-vip', ['membership_package_id' => $pkg->id])
            ->assertRedirect()
            ->assertSessionHas('success', 'VIP membership granted.');

        $this->assertSame(7, (int) round(now()->diffInDays($customer->fresh()->vip_expires_at)));

        $this->actingAs($admin)
            ->post('/users/110/revoke-vip')
            ->assertRedirect()
            ->assertSessionHas('success', 'VIP membership revoked.');

        $this->assertNull($customer->fresh()->vip_expires_at);
    }

    public function test_profile_page_renders_header_metadata_timeline_orders_and_devices(): void
    {
        $admin = $this->makeAdmin();
        $pkg = $this->makePackage();
        $customer = $this->makeUser([
            'id' => 54,
            'name' => 'Demo User',
            'username' => 'a',
            'email' => 'user@smartappspro.online',
            'uid' => 'DR-KHNTWD',
            'coins' => 39930,
            'provider' => 'email',
            'signup_source' => 'App',
        ]);
        $customer->vip_expires_at = now()->addDays(50);
        $customer->save();

        ActivityLog::create([
            'user_id' => $customer->id,
            'user_name' => $customer->name,
            'event' => 'login',
            'description' => 'User logged into admin dashboard.',
            'ip_address' => '172.68.11.22',
        ]);

        Transaction::create([
            'id' => '01m72nxmhafnx4fqn4msmz0m2a',
            'user_id' => $customer->id,
            'type' => 'membership',
            'package_id' => $pkg->id,
            'package_name' => 'Vip 7 day',
            'coins' => 0,
            'amount' => 5,
            'currency' => 'USD',
            'gateway' => 'stripe',
            'status' => 'paid',
        ]);

        Device::create([
            'user_id' => $customer->id,
            'platform' => 'web',
            'device' => 'Google Chrome macOS',
            'name' => 'Google Chrome on macOS',
            'app_version' => 'Web (1.0.5)',
            'is_physical' => false,
            'last_seen_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/users/54');

        $response->assertOk()
            ->assertSee('Demo User')
            ->assertSee('DR-KHNTWD')
            ->assertSee('VIP: Vip 7 day')
            ->assertSee('Coins: 39,930')
            ->assertSee('Mobile User')
            ->assertSee('data-lucide="shield-check" class="w-3 h-3 sm:w-3.5 sm:h-3.5 mr-0.5 sm:mr-1"></i> Mobile User', false)
            ->assertSee('action="' . url('/users/54/revoke-vip') . '"', false)
            ->assertSee('confirmRevokeVip(54, \'Demo User\')', false)
            ->assertSee('Account Metadata')
            ->assertSee('Assigned Role')
            ->assertSee('🪙 39,930 Coins')
            ->assertSee('Membership Expires')
            ->assertSee('50 days left')
            ->assertSee('Verified (')
            ->assertSee('Signup Provider')
            ->assertSee('Total Activity Events')
            ->assertSee('1 Events')
            ->assertSee('Recent Activity Timeline')
            ->assertSee('User logged into admin dashboard.')
            ->assertSee('172.68.•••.•••')
            ->assertSee('Membership Orders')
            ->assertSee('Open in Orders')
            ->assertSee(url('/payments/orders?search=DR-KHNTWD'))
            ->assertSee('#01m72nxm')
            ->assertSee('7 Days')
            ->assertSee('5.00 USD')
            ->assertSee('> PAID </span>', false)
            ->assertSee('Devices')
            ->assertSee('Google Chrome macOS')
            ->assertSee('Web (1.0.5)')
            ->assertSee('Revoke VIP?');
    }

    public function test_profile_page_shows_empty_states_without_membership_or_devices(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeUser(['id' => 110, 'name' => 'new account', 'email' => 'someone@example.com']);

        $this->actingAs($admin)->get('/users/110')
            ->assertOk()
            ->assertSee('No membership orders found.')
            ->assertSee('No devices registered yet.')
            ->assertSee('>None</span>', false)
            ->assertDontSee(url('/users/110/revoke-vip'))
            ->assertSee('Ban Account');
    }

    public function test_toggling_ban_and_protecting_system_admin(): void
    {
        $admin = $this->makeAdmin();
        $customer = $this->makeUser(['id' => 110]);

        $this->actingAs($admin)->post('/users/110/toggle-ban')->assertSessionHas('success', 'User banned.');
        $this->assertTrue((bool) $customer->fresh()->is_banned);
        $this->assertSame('banned', $customer->fresh()->status);

        $this->actingAs($admin)->post('/users/110/toggle-ban')->assertSessionHas('success', 'User unbanned.');
        $this->assertFalse((bool) $customer->fresh()->is_banned);

        $this->actingAs($admin)->post('/users/1/toggle-ban')->assertSessionHas('error', 'The pinned admin account cannot be banned.');
        $this->assertSame(0, (int) $admin->fresh()->is_banned);
    }
}
