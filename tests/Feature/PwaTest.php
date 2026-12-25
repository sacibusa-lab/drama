<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_describes_an_installable_app(): void
    {
        setting_put('app_name', 'ViralStories AI');
        setting_put('primary_color', '#e11d48');

        $response = $this->get('/manifest.webmanifest');

        $response->assertOk();
        $this->assertStringContainsString('application/manifest+json', (string) $response->headers->get('Content-Type'));

        $manifest = $response->json();
        $this->assertSame('ViralStories AI', $manifest['name']);
        $this->assertSame('ViralStories', $manifest['short_name']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#e11d48', $manifest['theme_color']);
        $this->assertSame('#0B0B10', $manifest['background_color']);

        $sizes = collect($manifest['icons'])->map(fn ($icon) => $icon['sizes'].':'.$icon['purpose'])->all();
        $this->assertContains('192x192:any', $sizes);
        $this->assertContains('512x512:any', $sizes);
        $this->assertContains('192x192:maskable', $sizes);
        $this->assertContains('512x512:maskable', $sizes);
        foreach ($manifest['icons'] as $icon) {
            $this->assertStringEndsWith('.png', $icon['src']);
        }
    }

    public function test_manifest_stays_available_in_maintenance_mode(): void
    {
        setting_put('maintenance_mode', '1');

        $this->get('/manifest.webmanifest')->assertOk();
    }

    public function test_home_page_links_the_manifest_and_registers_the_service_worker(): void
    {
        setting_put('primary_color', '#e11d48');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('rel="manifest"', $html);
        $this->assertStringContainsString('manifest.webmanifest', $html);
        $this->assertStringContainsString('<meta name="theme-color" content="#e11d48">', $html);
        $this->assertStringContainsString("serviceWorker.register('/sw.js'", $html);
        $this->assertStringContainsString('apple-touch-icon', $html);
    }

    public function test_pwa_assets_are_present(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        foreach (['icon-192.png', 'icon-512.png', 'maskable-192.png', 'maskable-512.png', 'apple-touch-icon.png', 'favicon-32.png'] as $icon) {
            $this->assertFileExists(public_path('pwa/'.$icon));
        }
    }
}
