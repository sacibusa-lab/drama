<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'AI Admin';
        $admin->username = 'ai_admin_' . Str::lower(Str::random(5));
        $admin->email = 'ai_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    public function test_ai_settings_page_renders_provider_cards_and_models(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/settings?tab=ai')
            ->assertOk()
            ->assertSee('Artificial Intelligence &amp; Metadata Engine', false)
            ->assertSee('Google Gemini')
            ->assertSee('OpenAI (ChatGPT)')
            ->assertSee('gemini-3.1-flash-lite (Flash-Lite - High Efficiency &amp; Fast - Recommended)', false)
            ->assertSee('gemini-3.6-flash (Flash 3.6)')
            ->assertSee('gpt-4o (Flagship Model)')
            ->assertSee('gpt-3.5-turbo');
    }

    public function test_ai_settings_save_persists_provider_and_models(): void
    {
        $this->actingAs($this->makeAdmin())
            ->put('/settings/ai', [
                'ai_provider' => 'openai',
                'gemini_model' => 'gemini-3.6-flash',
                'openai_model' => 'gpt-4o',
            ])
            ->assertRedirect();

        $this->assertSame('openai', setting('ai_provider'));
        $this->assertSame('gemini-3.6-flash', setting('gemini_model'));
        $this->assertSame('gpt-4o', setting('openai_model'));
    }
}
