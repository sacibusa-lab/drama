<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebAdsTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_analytics_script_is_injected_when_enabled(): void
    {
        setting_put('ga_enabled', '1');
        setting_put('ga_measurement_id', 'G-TEST123456');

        $this->get('/')
            ->assertOk()
            ->assertSee('googletagmanager.com/gtag/js?id=G-TEST123456', false)
            ->assertSee('G-TEST123456', false);
    }

    public function test_google_analytics_script_is_not_injected_when_disabled(): void
    {
        setting_put('ga_enabled', '0');
        setting_put('ga_measurement_id', 'G-TEST123456');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('googletagmanager.com/gtag/js', false);
    }

    public function test_ad_slot_renders_when_enabled_and_web_ads_mode_active(): void
    {
        setting_put('web_ads_mode', 'adsense');
        setting_put('web_ad_above_header_status', '1');
        setting_put('web_ad_above_header_code', '<div id="test-above-header-ad">AD CODE</div>');

        $this->get('/')
            ->assertOk()
            ->assertSee('data-ad-slot="above_header"', false)
            ->assertSee('test-above-header-ad', false);
    }

    public function test_ad_slot_does_not_render_when_web_ads_disabled(): void
    {
        setting_put('web_ads_mode', 'disabled');
        setting_put('web_ad_above_header_status', '1');
        setting_put('web_ad_above_header_code', '<div id="test-above-header-ad">AD CODE</div>');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('test-above-header-ad', false);
    }

    public function test_custom_web_ad_scripts_are_injected_when_enabled(): void
    {
        setting_put('custom_web_ads_status', '1');
        setting_put('custom_web_ads_header_script', '<meta name="test-custom-ad-header" content="1">');
        setting_put('custom_web_ads_banner_code', '<div id="test-custom-banner">BANNER</div>');

        $this->get('/')
            ->assertOk()
            ->assertSee('test-custom-ad-header', false)
            ->assertSee('test-custom-banner', false);
    }

    public function test_adsense_code_injected_in_adsense_mode(): void
    {
        setting_put('web_ads_mode', 'adsense');
        setting_put('adsense_code', '<script data-test-adsense="1"></script>');

        $this->get('/')
            ->assertOk()
            ->assertSee('data-test-adsense="1"', false);
    }

    public function test_ad_slot_renders_when_status_saved_as_enabled_value(): void
    {
        setting_put('web_ads_mode', 'custom');
        setting_put('web_ad_above_header_status', 'enabled');
        setting_put('web_ad_above_header_code', '<div id="test-above-header-ad-enabled">AD CODE</div>');

        $this->get('/')
            ->assertOk()
            ->assertSee('data-ad-slot="above_header"', false)
            ->assertSee('test-above-header-ad-enabled', false);
    }

    public function test_custom_web_ad_scripts_render_when_status_saved_as_enabled_value(): void
    {
        setting_put('custom_web_ads_status', 'enabled');
        setting_put('custom_web_ads_header_script', '<meta name="test-custom-ad-header-enabled" content="1">');

        $this->get('/')
            ->assertOk()
            ->assertSee('test-custom-ad-header-enabled', false);
    }

    public function test_ads_settings_save_redirects_back_to_selected_subtab_and_platform(): void
    {
        $admin = new User();
        $admin->name = 'Ads Admin';
        $admin->username = 'ads_admin_' . Str::lower(Str::random(5));
        $admin->email = 'ads_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        $this->actingAs($admin)
            ->put('/settings/ads', [
                '_return_tab' => 'ads',
                '_ads_subtab' => 'mobile',
                '_ads_platform' => 'mediation',
                'web_ads_mode' => 'custom',
                'web_ad_above_header_status' => 'enabled',
                'app_ad_provider' => 'mediation',
                'ad_mediation_mode' => 'rotation',
                'ad_mediation_weights' => 'admob:60,applovin:40,unity:0,ironsource:0',
            ])
            ->assertRedirect('/settings?tab=ads&adsSubTab=mobile&adsPlatform=mediation');

        $this->assertSame('custom', setting('web_ads_mode'));
        $this->assertSame('enabled', setting('web_ad_above_header_status'));
        $this->assertSame('mediation', setting('app_ad_provider'));
        $this->assertSame('rotation', setting('ad_mediation_mode'));
        $this->assertSame('admob:60,applovin:40,unity:0,ironsource:0', setting('ad_mediation_weights'));
    }
}
