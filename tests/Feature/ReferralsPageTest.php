<?php

namespace Tests\Feature;

use App\Models\Referral;
use App\Models\User;
use App\Support\SettingStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReferralsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Referral Admin';
        $admin->username = 'referral_admin_' . Str::lower(Str::random(5));
        $admin->email = 'referral_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function makeUser(string $name): User
    {
        $user = new User();
        $user->name = $name;
        $user->username = Str::lower(Str::random(8));
        $user->email = Str::lower(Str::random(8)) . '@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-' . Str::upper(Str::random(6));
        $user->role = 'user';
        $user->referral_code = $user->uid;
        $user->save();

        return $user;
    }

    public function test_page_renders_kpis_settings_and_empty_states(): void
    {
        setting_put('invite_enabled', '1');
        setting_put('invite_inviter_coins', '50');
        setting_put('invite_invitee_coins', '30');
        setting_put('invite_redeem_days', '7');
        setting_put('invite_daily_cap', '10');
        SettingStore::flush();

        $response = $this->actingAs($this->makeAdmin())->get('/payments/referrals');

        $response->assertOk()
            ->assertSee('Invite Friends')
            ->assertSee('Users share their code (shown in the app under Profile &rarr; Invite friends). A new user who types it gets welcome coins and the inviter gets a reward.', false)
            ->assertSee('> On </span>', false)
            ->assertSee('Invites (all time)')
            ->assertSee('Invites (30 days)')
            ->assertSee('Coins given (30 days)')
            ->assertSee('Inviters + new users')
            ->assertSee('Active inviters (30 days)')
            ->assertSee('linear-card linear-card-hover p-6 flex flex-col justify-between', false)
            ->assertSee('data-lucide="users"', false)
            ->assertSee('data-lucide="user-plus"', false)
            ->assertSee('data-lucide="coins"', false)
            ->assertSee('data-lucide="share-2"', false)
            ->assertSee('Changes apply to the next invite.')
            ->assertSee('Enable invites')
            ->assertSee('When off, the app hides the Invite friends screen.')
            ->assertSee('Inviter gets')
            ->assertSee('name="inviter_coins" type="number" min="0" value="50"', false)
            ->assertSee('name="invitee_coins" type="number" min="0" value="30"', false)
            ->assertSee('name="redeem_days" type="number" min="1" max="365" value="7"', false)
            ->assertSee('name="daily_cap" type="number" min="0" max="1000" value="10"', false)
            ->assertSee('coins per friend')
            ->assertSee('welcome coins')
            ->assertSee('days after sign-up')
            ->assertSee('per inviter, 0 = no limit')
            ->assertSee('Built-in protection')
            ->assertSee('Only accounts with a verified email can use a code, once, within the days above.')
            ->assertSee('Save settings')
            ->assertSee('Top inviters')
            ->assertSee('Last 30 days')
            ->assertSee('No invites yet.')
            ->assertSee('Latest invites')
            ->assertSee('No invites yet. They will appear here as soon as a new user types a code.')
            ->assertSee('action="' . url('/payments/referrals') . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="enabled" value="1" class="mt-0.5 w-4 h-4 rounded" checked>', false);
    }

    public function test_disabled_badge_when_invites_turned_off(): void
    {
        setting_put('invite_enabled', '0');
        SettingStore::flush();

        $this->actingAs($this->makeAdmin())
            ->get('/payments/referrals')
            ->assertOk()
            ->assertSee('> Off </span>', false)
            ->assertSee('name="enabled" value="1" class="mt-0.5 w-4 h-4 rounded" >', false);
    }

    public function test_kpis_and_tables_reflect_recorded_invites(): void
    {
        $admin = $this->makeAdmin();
        $inviter = $this->makeUser('Ada Lovelace');
        $invitee = $this->makeUser('Grace Hopper');

        Referral::create([
            'inviter_id' => $inviter->id,
            'invitee_id' => $invitee->id,
            'code' => 'DR-REF001',
            'inviter_coins' => 50,
            'invitee_coins' => 30,
        ]);

        $response = $this->actingAs($admin)->get('/payments/referrals');

        $response->assertOk()
            ->assertDontSee('No invites yet.')
            ->assertSee('Ada Lovelace')
            ->assertSee('Grace Hopper')
            ->assertSee('DR-REF001')
            ->assertSee('tabular-nums">1</div>', false)
            ->assertSee('tabular-nums">80</div>', false);
    }

    public function test_settings_can_be_updated(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->put('/payments/referrals', [
                'enabled' => '1',
                'inviter_coins' => 75,
                'invitee_coins' => 40,
                'redeem_days' => 14,
                'daily_cap' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Referral settings saved.');

        SettingStore::flush();
        $this->assertSame('1', setting('invite_enabled'));
        $this->assertSame('75', setting('invite_inviter_coins'));
        $this->assertSame('40', setting('invite_invitee_coins'));
        $this->assertSame('14', setting('invite_redeem_days'));
        $this->assertSame('5', setting('invite_daily_cap'));

        $this->actingAs($admin)
            ->put('/payments/referrals', [
                'inviter_coins' => 75,
                'invitee_coins' => 40,
                'redeem_days' => 14,
                'daily_cap' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Referral settings saved.');

        SettingStore::flush();
        $this->assertSame('0', setting('invite_enabled'));
    }
}
