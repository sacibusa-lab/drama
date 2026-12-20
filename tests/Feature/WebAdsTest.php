<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
