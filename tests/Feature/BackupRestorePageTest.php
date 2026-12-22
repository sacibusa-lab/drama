<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class BackupRestorePageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Backup Admin';
        $admin->username = 'backup_admin_' . Str::lower(Str::random(5));
        $admin->email = 'backup_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    public function test_page_renders_data_management_card_modals_and_script(): void
    {
        $response = $this->actingAs($this->makeAdmin())->get('/settings/backup');

        $response->assertOk()
            ->assertSee('Backup &amp; Restore', false)
            ->assertSee("Manage your application's data backups.", false)
            ->assertSee('Data Management')
            ->assertSee('Export your current database, import from a backup file, or test your connection.')
            ->assertSee('Database Connection')
            ->assertSee('Ready to check')
            ->assertSee('Verify that the server can connect to your database.')
            ->assertSee('Test Database')
            ->assertSee('Testing...')
            ->assertSee('Backup Data')
            ->assertSee('Database JSON Export')
            ->assertSee('Download a JSON backup file of your database.')
            ->assertSee('Export Database to JSON')
            ->assertSee('Restore Database')
            ->assertSee('Upload JSON Backup')
            ->assertSee('Restore your database from a previously exported JSON file.')
            ->assertSee('Import to Database')
            ->assertSee('accept=".json"', false)
            ->assertSee('name="backup_file"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('action="' . url('/settings/backup/export') . '"', false)
            ->assertSee('action="' . url('/settings/backup/import') . '"', false)
            ->assertSee('Restore Database Backup')
            ->assertSee('WARNING:')
            ->assertSee('Yes, Restore Database')
            ->assertSee('No Backup File Selected')
            ->assertSee('Please choose a database backup JSON file')
            ->assertSee('function databaseConsole()', false)
            ->assertSee("fetch('" . url('/settings/backup/test') . "'", false)
            ->assertSee('x-data="databaseConsole()"', false)
            ->assertSee('restoreModalOpen', false)
            ->assertSee('fileWarningModalOpen', false)
            ->assertSee('name="_token"', false)
            ->assertSee("'X-CSRF-TOKEN': '" . csrf_token() . "'", false);
    }

    public function test_database_connection_endpoint_returns_json(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)
            ->postJson('/settings/backup/test');

        $response->assertOk()
            ->assertJsonPath('success', true);
        $this->assertStringContainsString('Connected successfully', (string) $response->json('message'));
    }

    public function test_export_returns_json_backup_download(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->post('/settings/backup/export');

        $response->assertOk();
        $this->assertStringContainsString('application/json', (string) $response->headers->get('content-type'));
    }

    public function test_import_rejects_invalid_backup_file(): void
    {
        $admin = $this->makeAdmin();
        $file = UploadedFile::fake()->createWithContent('backup.json', '{"not":"a backup"}');

        $this->actingAs($admin)
            ->post('/settings/backup/import', ['backup_file' => $file])
            ->assertRedirect()
            ->assertSessionHas('error', 'Invalid backup file. Please upload a JSON backup exported from DrameReel.');
    }
}
