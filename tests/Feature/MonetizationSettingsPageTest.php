<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MonetizationSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Monetization Admin';
        $admin->username = 'monetization_admin_' . Str::lower(Str::random(4));
        $admin->email = 'monetization_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    public function test_monetization_page_renders_sections_currency_select_and_live_state(): void
    {
        setting_put('store_currency', 'EUR');
        setting_put('coin_system_enabled', '1');
        setting_put('episode_unlock_cost', '35');
        setting_put('episode_unlock_method', 'coins');
        setting_put('episode_unlock_allow_vip', '0');
        setting_put('daily_ad_unlock_limit', '7');
        setting_put('ad_ssv_required', '1');
        setting_put('web_ad_provider', 'custom');
        setting_put('web_ad_type', 'interstitial');

        $response = $this->actingAs($this->makeAdmin())->get('/payments/settings');

        $response->assertOk()
            ->assertSee('Monetization')
            ->assertSee('Currency, coin economy, episode prices, rewarded ads and ad fraud protection for web and the apps.')
            ->assertSee('coinEnabled: true,')
            ->assertSee("unlockMethod: 'coins',", false)
            ->assertSee("webProvider: 'custom',", false)
            ->assertSee("webType: 'interstitial',", false)
            ->assertSee("selectedCurrency: 'EUR',", false)
            ->assertSee('<option value="EUR" selected>EUR (€) - Euro</option>', false)
            ->assertSee('<option value="USD" >USD ($) - US Dollar</option>', false)
            ->assertSee('<optgroup label="Global Currencies">', false)
            ->assertSee('<optgroup label="Arab Currencies">', false)
            ->assertSee('<option value="MRU" >MRU (MRU) - Mauritanian Ouguiya</option>', false)
            ->assertSee('35')
            ->assertSee('value="7" required', false)
            ->assertSee('name="coin_system_enabled" value="1" x-model="coinEnabled" checked', false)
            ->assertSee('name="ad_ssv_required" value="1" checked', false)
            ->assertSee('name="episode_unlock_allow_vip" value="1" >', false)
            ->assertSee('Store currency')
            ->assertSee('Coin economy')
            ->assertSee('Episode price')
            ->assertSee('Unlock method')
            ->assertSee('VIP watches free')
            ->assertSee('Rewarded ads')
            ->assertSee('Daily ad unlocks')
            ->assertSee('Ad fraud protection')
            ->assertSee('Require SSV')
            ->assertSee('Callback URL')
            ->assertSee(url('/api/v1/ads/admob/ssv'))
            ->assertSee('Save changes')
            ->assertSee("localStorage.getItem('ms_open')", false);
    }

    public function test_monetization_settings_can_be_saved(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->put('/payments/settings', [
                'store_currency' => 'SAR',
                'coin_system_enabled' => '0',
                'episode_unlock_cost' => 45,
                'episode_unlock_method' => 'coins',
                'episode_unlock_allow_vip' => '1',
                'daily_ad_unlock_limit' => 5,
                'web_ad_provider' => 'none',
                'web_ad_type' => 'interstitial',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Monetization settings saved.');

        $this->assertSame('SAR', setting('store_currency'));
        $this->assertSame('SAR', setting('currency'));
        $this->assertSame('0', setting('coin_system_enabled'));
        $this->assertSame('45', setting('episode_unlock_cost'));
        $this->assertSame('coins', setting('episode_unlock_method'));
        $this->assertSame('1', setting('episode_unlock_allow_vip'));
        $this->assertSame('5', setting('daily_ad_unlock_limit'));
        $this->assertSame('0', setting('ad_ssv_required'));
        $this->assertSame('none', setting('web_ad_provider'));
        $this->assertSame('interstitial', setting('web_ad_type'));
    }

    public function test_monetization_settings_reject_unknown_currency_and_unknown_options(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->put('/payments/settings', ['store_currency' => 'XXX'])
            ->assertSessionHasErrors('store_currency');

        $this->actingAs($admin)
            ->put('/payments/settings', [
                'store_currency' => 'USD',
                'episode_unlock_method' => 'coins_only',
                'web_ad_provider' => 'off',
                'web_ad_type' => 'rewarded_video',
            ])
            ->assertSessionHasErrors(['episode_unlock_method', 'web_ad_provider', 'web_ad_type']);
    }
}
