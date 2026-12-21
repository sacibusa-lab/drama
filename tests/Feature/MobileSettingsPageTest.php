<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SettingStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Mobile Admin';
        $admin->username = 'mobile_admin_' . Str::lower(Str::random(5));
        $admin->email = 'mobile_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    public function test_mobile_settings_page_renders_os_tabs_and_cards(): void
    {
        setting_put('android_rate_us_link', 'https://play.google.com');
        setting_put('android_force_update', '1');
        setting_put('android_cast_enabled', '1');
        setting_put('android_version_code', '4');
        setting_put('ios_version_code', '1.0.0');
        setting_put('ios_cast_enabled', '1');
        setting_put('ios_force_update', '0');
        SettingStore::flush();

        $response = $this->actingAs($this->makeAdmin())->get('/settings/mobile');

        $response->assertOk()
            ->assertSee('Mobile App Settings')
            ->assertSee('Configure native app links, updates, and API access.')
            ->assertSee('Android App Settings')
            ->assertSee('iOS App Settings')
            ->assertSee('window.mobileSettings = function mobileSettings()', false)
            ->assertSee("localStorage.getItem('mobile_settings_active_os')", false)
            ->assertSee("Drame_' + platform + '_'", false)
            ->assertSee('Android General')
            ->assertSee('Public links and update information returned to the Android app.', false)
            ->assertSee('iOS General')
            ->assertSee('Public links and update information returned to the iOS app.', false)
            ->assertSee('Privacy Policy Link')
            ->assertSee('Terms Of Service Link')
            ->assertSee('Rate Us Link')
            ->assertSee('Force Update')
            ->assertSee('Require users with a lower Android version code to update before entering the app.')
            ->assertSee('Chromecast (TV casting)')
            ->assertSee('Show the Cast button in the iOS player so viewers can play unlocked episodes on a Chromecast or Google TV.')
            ->assertSee('Update Link')
            ->assertSee('Version Code')
            ->assertSee('API Connection')
            ->assertSee('Connection details used by the Android application.')
            ->assertSee('API Base URL')
            ->assertSee('API Access Key')
            ->assertSee('Save Android Settings')
            ->assertSee('Save iOS Settings')
            ->assertSee('action="' . url('/settings/mobile/android') . '"', false)
            ->assertSee('action="' . url('/settings/mobile/ios') . '"', false)
            ->assertSee('value="https://play.google.com"', false)
            ->assertSee('value="4"', false)
            ->assertSee('value="1.0.0"', false)
            ->assertSee('title="Generate new random key"', false)
            ->assertSee('title="Copy Key"', false);
    }

    public function test_tab_query_parameter_preselects_platform(): void
    {
        $response = $this->actingAs($this->makeAdmin())->get('/settings/mobile?tab=ios');

        $response->assertOk()
            ->assertSee("const serverTab = 'ios';", false);
    }

    public function test_android_settings_can_be_saved(): void
    {
        $this->actingAs($this->makeAdmin())
            ->put('/settings/mobile/android', [
                'android_privacy_policy' => 'https://example.com/privacy',
                'android_terms_of_service' => 'https://example.com/terms',
                'android_rate_us_link' => 'https://play.google.com/store/apps/details?id=com.example',
                'android_update_link' => 'https://example.com/app.apk',
                'android_api_key' => 'Drame_android_abcdef',
                'android_version_code' => '7',
                'android_force_update' => '1',
                'android_cast_enabled' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Android settings saved.');

        $this->assertSame('https://example.com/privacy', setting('android_privacy_policy'));
        $this->assertSame('https://example.com/terms', setting('android_terms_of_service'));
        $this->assertSame('https://play.google.com/store/apps/details?id=com.example', setting('android_rate_us_link'));
        $this->assertSame('https://example.com/app.apk', setting('android_update_link'));
        $this->assertSame('Drame_android_abcdef', setting('android_api_key'));
        $this->assertSame('7', setting('android_version_code'));
        $this->assertTrue(setting_bool('android_force_update'));
        $this->assertFalse(setting_bool('android_cast_enabled'));
    }

    public function test_ios_settings_can_be_saved_and_unknown_platform_404s(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->put('/settings/mobile/ios', [
                'ios_privacy_policy' => 'https://example.com/ios-privacy',
                'ios_rate_us_link' => 'https://apps.apple.com/app/id1',
                'ios_version_code' => '2.1.0',
                'ios_force_update' => '0',
                'ios_cast_enabled' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Ios settings saved.');

        $this->assertSame('https://example.com/ios-privacy', setting('ios_privacy_policy'));
        $this->assertSame('https://apps.apple.com/app/id1', setting('ios_rate_us_link'));
        $this->assertSame('2.1.0', setting('ios_version_code'));
        $this->assertFalse(setting_bool('ios_force_update'));
        $this->assertTrue(setting_bool('ios_cast_enabled'));

        $this->actingAs($admin)->put('/settings/mobile/windows', [])->assertNotFound();
    }
}
