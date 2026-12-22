<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SettingsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Settings Admin';
        $admin->username = 'settings_admin_' . Str::lower(Str::random(5));
        $admin->email = 'settings_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    public function test_settings_page_renders_the_demo_tabs_and_forms(): void
    {
        $html = $this->actingAs($this->makeAdmin())->get('/settings')->assertOk()->getContent();

        $this->assertStringContainsString('Application Settings', $html);
        $this->assertStringContainsString('Configure global application parameters, SEO metadata, API keys, AI models, and server connections.', $html);
        foreach (['general' => 'General Settings', 'seo' => 'SEO & Meta', 'ai' => 'AI & Models', 'authentication' => 'Authentication', 'social' => 'Social Media', 'smtp' => 'SMTP Mail Server', 'firebase' => 'Firebase Push API', 'ads' => 'Ads Management'] as $tab => $label) {
            $this->assertStringContainsString("@click=\"setTab('" . $tab . "')\"", $html);
            $this->assertStringContainsString('<span>' . $label . '</span>', $html);
        }
        foreach (['general', 'seo', 'authentication', 'social', 'smtp', 'firebase', 'ads', 'ai'] as $tab) {
            $this->assertStringContainsString('action="' . url('/settings/' . $tab) . '"', $html);
        }
        $this->assertStringContainsString('class="brc"', $html);
        $this->assertStringContainsString('x-data="brandColors(', $html);
        $this->assertStringContainsString('<span>Save colors</span>', $html);
        $this->assertStringContainsString('<span>Save general settings</span>', $html);
        $this->assertStringContainsString('<span>Save SEO Settings</span>', $html);
        $this->assertStringContainsString('<span>Save Authentication Settings</span>', $html);
        $this->assertStringContainsString('<span>Save Social Settings</span>', $html);
        $this->assertStringContainsString('<span>Save to .env & Database</span>', $html);
        $this->assertStringContainsString('<span>Save Firebase Credentials</span>', $html);
        $this->assertStringContainsString('dr-settings-toggle-track', $html);
        $this->assertStringContainsString('function brandColors(init)', $html);
    }

    public function test_brand_colors_form_updates_only_color_settings(): void
    {
        $admin = $this->makeAdmin();
        setting_put('app_name', 'ViralStories AI');

        $this->actingAs($admin)
            ->put('/settings/general', [
                'theme_color_mode' => 'solid',
                'primary_color' => '#6366f1',
                'primary_color_to' => '',
                'website_grid_effect' => '0',
            ])
            ->assertRedirect();

        $this->assertSame('solid', setting('theme_color_mode'));
        $this->assertSame('#6366f1', setting('primary_color'));
        $this->assertSame('0', setting('website_grid_effect'));
        $this->assertSame('ViralStories AI', setting('app_name'));
    }

    public function test_general_settings_form_saves_identity_support_defaults_and_toggles(): void
    {
        $admin = $this->makeAdmin();
        setting_put('currency', 'EUR');

        $this->actingAs($admin)
            ->put('/settings/general', [
                'app_name' => 'ViralStories AI',
                'support_email' => 'help@example.com',
                'support_phone' => '+1 (800) 555-555',
                'timezone' => 'Europe/London',
                'currency' => 'USD',
                'welcome_bonus_coins' => '25',
                'show_site_logo' => '0',
                'hide_site_name' => '1',
                'delete_player_loading_logo' => '0',
                'maintenance_mode' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('ViralStories AI', setting('app_name'));
        $this->assertSame('help@example.com', setting('support_email'));
        $this->assertSame('Europe/London', setting('timezone'));
        $this->assertSame('25', setting('welcome_bonus_coins'));
        $this->assertSame('0', setting('show_site_logo'));
        $this->assertSame('1', setting('hide_site_name'));
        $this->assertSame('1', setting('maintenance_mode'));
        $this->assertSame('EUR', setting('currency'));
    }

    public function test_seo_settings_toggle_google_analytics_off(): void
    {
        $admin = $this->makeAdmin();
        setting_put('ga_enabled', '1');

        $this->actingAs($admin)
            ->put('/settings/seo', [
                'meta_title' => 'DrameReel - Short Drama & Reels Management',
                'meta_description' => 'Enterprise admin dashboard for managing mobile drama reels app.',
                'ga_enabled' => '0',
                'ga_measurement_id' => 'G-ABC123',
            ])
            ->assertRedirect();

        $this->assertSame('DrameReel - Short Drama & Reels Management', setting('meta_title'));
        $this->assertSame('0', setting('ga_enabled'));
        $this->assertSame('G-ABC123', setting('ga_measurement_id'));
    }

    public function test_authentication_settings_keep_secret_when_blank(): void
    {
        $admin = $this->makeAdmin();
        setting_put('google_client_secret', 'existing-secret');

        $this->actingAs($admin)
            ->put('/settings/authentication', [
                'google_oauth_enabled' => '0',
                'google_client_id' => 'client-id.apps.googleusercontent.com',
                'google_client_secret' => '',
                'apple_login_enabled' => '1',
                'apple_client_id' => 'com.example.app',
                'phone_login_enabled' => '1',
                'username_prefix' => 'Drama',
                'mobile_allow_email_verification_skip' => '0',
            ])
            ->assertRedirect();

        $this->assertSame('0', setting('google_oauth_enabled'));
        $this->assertSame('client-id.apps.googleusercontent.com', setting('google_client_id'));
        $this->assertSame('existing-secret', setting('google_client_secret'));
        $this->assertSame('1', setting('apple_login_enabled'));
        $this->assertSame('1', setting('phone_login_enabled'));
        $this->assertSame('0', setting('mobile_allow_email_verification_skip'));
    }

    public function test_social_settings_render_saved_app_store_links(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->put('/settings/social', [
                'facebook_url' => 'https://facebook.com/dramereel',
                'whatsapp_number' => '+10000000000',
                'play_store_url' => 'https://play.google.com',
                'app_store_url' => 'https://www.apple.com',
            ])
            ->assertRedirect();

        $this->assertSame('https://play.google.com', setting('play_store_url'));
        $this->assertSame('+10000000000', setting('whatsapp_number'));

        $html = $this->actingAs($admin)->get('/settings?tab=social')->assertOk()->getContent();
        $this->assertStringContainsString('Saved Links:', $html);
        $this->assertStringContainsString('href="https://play.google.com"', $html);
        $this->assertStringContainsString('Open Google Play', $html);
        $this->assertStringContainsString('Open App Store', $html);
    }

    public function test_smtp_settings_ajax_save_returns_json_and_keeps_password_when_blank(): void
    {
        $admin = $this->makeAdmin();
        setting_put('mail_password', 'app-password');

        $response = $this->actingAs($admin)
            ->putJson('/settings/smtp', [
                'smtp_provider' => 'custom',
                'mail_host' => 'smtp.example.com',
                'mail_port' => '587',
                'mail_encryption' => 'tls',
                'mail_username' => 'user@example.com',
                'mail_password' => '',
                'mail_from_address' => 'user@example.com',
                'mail_from_name' => 'DrameReel',
            ])
            ->assertOk()
            ->assertJson(['status' => true, 'message' => 'SMTP settings updated successfully in .env and database!']);

        $this->assertSame('smtp.example.com', setting('mail_host'));
        $this->assertSame('user@example.com', setting('mail_username'));
        $this->assertSame('app-password', setting('mail_password'));

        $this->actingAs($admin)->putJson('/settings/smtp', ['mail_host' => 'smtp.example.com', 'mail_password' => 'new-secret'])->assertOk();
        $this->assertSame('new-secret', setting('mail_password'));
    }

    public function test_smtp_test_email_endpoint_validates_recipient(): void
    {
        $this->actingAs($this->makeAdmin())
            ->postJson('/settings/smtp/test', ['to' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJson(['status' => false, 'message' => 'Please enter a recipient email address.']);
    }

    public function test_smtp_test_email_endpoint_reports_failure_for_unreachable_server(): void
    {
        $this->actingAs($this->makeAdmin())
            ->postJson('/settings/smtp/test', [
                'to' => 'viewer@example.com',
                'mail_host' => '127.0.0.1',
                'mail_port' => 1,
                'mail_scheme' => 'smtp',
                'mail_username' => 'user@example.com',
                'mail_password' => 'secret',
                'mail_from_address' => 'user@example.com',
                'mail_from_name' => 'DrameReel',
            ])
            ->assertOk()
            ->assertJson([
                'status' => false,
                'message' => 'Failed to send test email. Please check your SMTP host, port, and credentials.',
            ]);
    }

    public function test_firebase_settings_keep_credentials_when_blank(): void
    {
        $admin = $this->makeAdmin();
        setting_put('firebase_credentials', '{"type":"service_account"}');

        $this->actingAs($admin)
            ->put('/settings/firebase', ['firebase_project_id' => 'dramereel-3aed6', 'firebase_credentials' => ''])
            ->assertRedirect();

        $this->assertSame('dramereel-3aed6', setting('firebase_project_id'));
        $this->assertSame('{"type":"service_account"}', setting('firebase_credentials'));
    }
}
