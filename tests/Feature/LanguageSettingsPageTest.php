<?php

namespace Tests\Feature;

use App\Models\Language;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LanguageSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Lang Admin';
        $admin->username = 'lang_admin_' . Str::lower(Str::random(5));
        $admin->email = 'lang_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    public function test_languages_page_renders_table_flags_toggles_and_modals(): void
    {
        Language::create(['name' => 'English', 'code' => 'en', 'flag' => 'us', 'is_default' => true, 'is_active' => true]);
        Language::create(['name' => 'Español', 'code' => 'es', 'flag' => 'es', 'is_default' => false, 'is_active' => true]);

        $this->actingAs($this->makeAdmin())
            ->get('/settings/languages')
            ->assertOk()
            ->assertSee('Manage Languages')
            ->assertSee('Add, edit, or delete languages for your app.')
            ->assertSee('All Languages (2)')
            ->assertSee('Listed application languages and regional locales.')
            ->assertSee('Flag')
            ->assertSee('Language Code')
            ->assertSee('🇺🇸')
            ->assertSee('🇪🇸')
            ->assertSee('English')
            ->assertSee('Español')
            ->assertSee('Default')
            ->assertSee('Set as Default')
            ->assertSee('UI Strings / Translations')
            ->assertSee('Add Language')
            ->assertSee('Edit Language')
            ->assertSee('Flag Code (2 Chars)')
            ->assertSee('Set as Default Language');
    }

    public function test_language_can_be_added_and_deleted(): void
    {
        $admin = $this->makeAdmin();
        Language::create(['name' => 'English', 'code' => 'en', 'flag' => 'us', 'is_default' => true, 'is_active' => true]);

        $this->actingAs($admin)
            ->post('/settings/languages', ['name' => 'Deutsch', 'code' => 'de', 'flag' => 'de'])
            ->assertRedirect();

        $created = Language::where('code', 'de')->first();
        $this->assertNotNull($created);
        $this->assertSame('Deutsch', $created->name);
        $this->assertTrue($created->is_active);

        $this->actingAs($admin)
            ->delete('/settings/languages/' . $created->id)
            ->assertRedirect();

        $this->assertNull(Language::find($created->id));
    }
}
