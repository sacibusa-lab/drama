<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StorageSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Storage Admin';
        $admin->username = 'storage_admin_' . Str::lower(Str::random(5));
        $admin->email = 'storage_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    public function test_storage_page_renders_sections_provider_cards_accordions_and_modals(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/settings/storage')
            ->assertOk()
            ->assertSee('Storage Settings')
            ->assertSee('Save Changes')
            ->assertSee('Global Storage Settings')
            ->assertSee('Max Video Upload Size (MB)')
            ->assertSee('Check Server Limits')
            ->assertSee('Direct Upload Endpoint')
            ->assertSee('Cloudflare Bypass')
            ->assertSee('How it works')
            ->assertSee('Active Storage Provider')
            ->assertSee('Local Server')
            ->assertSee('DigitalOcean')
            ->assertSee('Amazon S3')
            ->assertSee('Google Cloud')
            ->assertSee('Backblaze B2')
            ->assertSee('Bunny.net')
            ->assertSee('Video Protection')
            ->assertSee('Enable Protection')
            ->assertSee('Link Rotation Period')
            ->assertSee('DigitalOcean Spaces Configuration')
            ->assertSee('Amazon S3 Configuration')
            ->assertSee('Google Cloud Storage (S3 HMAC)')
            ->assertSee('Backblaze B2 (S3 API) Configuration')
            ->assertSee('Bunny.net Storage & CDN Configuration')
            ->assertSee('Server & PHP Upload Limits')
            ->assertSee('Direct Upload Endpoint Setup')
            ->assertSee('PHP upload_max_filesize')
            ->assertSee('PHP post_max_size')
            ->assertSee('function storageConsole()', false);
    }

    public function test_storage_save_accepts_do_provider_and_keeps_blank_secrets(): void
    {
        $admin = $this->makeAdmin();
        setting_put('s3_secret', 'existing-secret');

        $this->actingAs($admin)
            ->post('/settings/storage', [
                'max_video_upload_size' => '1024',
                'active_storage_provider' => 'do',
                's3_secret' => '',
                's3_bucket' => 'my-bucket',
                'video_protection_enabled' => '1',
                'video_protection_rotation_minutes' => '360',
            ])
            ->assertRedirect();

        $this->assertSame('do', setting('active_storage_provider'));
        $this->assertSame('1024', setting('max_video_upload_size'));
        $this->assertSame('my-bucket', setting('s3_bucket'));
        $this->assertSame('existing-secret', setting('s3_secret'));
        $this->assertSame('1', setting('video_protection_enabled'));
        $this->assertSame('360', setting('video_protection_rotation_minutes'));
    }

    public function test_connection_test_reports_missing_credentials_and_success(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->postJson('/settings/storage/test', ['provider' => 'do'])
            ->assertOk()
            ->assertJson(['success' => false]);

        $this->actingAs($admin)
            ->postJson('/settings/storage/test', [
                'provider' => 'do',
                'do_spaces_bucket' => 'bucket',
                'do_spaces_key' => 'key',
                'do_spaces_secret' => 'secret',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);
    }
}
