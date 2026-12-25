<?php

namespace Tests\Feature;

use App\Models\PushNotification;
use App\Models\User;
use App\Models\WebPushSubscription;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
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
        $this->assertStringContainsString("serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' })", $html);
        $this->assertStringContainsString('apple-touch-icon', $html);
    }

    public function test_pwa_assets_are_present(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        foreach (['icon-192.png', 'icon-512.png', 'maskable-192.png', 'maskable-512.png', 'apple-touch-icon.png', 'favicon-32.png'] as $icon) {
            $this->assertFileExists(public_path('pwa/'.$icon));
        }

        $sw = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("addEventListener('push'", $sw);
        $this->assertStringContainsString("addEventListener('notificationclick'", $sw);
    }

    public function test_install_prompt_banner_uses_the_admin_text_and_can_be_disabled(): void
    {
        setting_put('pwa_install_prompt_enabled', '1');
        setting_put('pwa_install_title', 'Get the ViralStories app');
        setting_put('pwa_install_text', 'Install now and watch on the go.');
        setting_put('pwa_install_button', 'Install now');

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('id="pwa-install-banner"', $html);
        $this->assertStringContainsString('Get the ViralStories app', $html);
        $this->assertStringContainsString('Install now and watch on the go.', $html);
        $this->assertStringContainsString('>Install now<', $html);

        setting_put('pwa_install_prompt_enabled', '0');
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('id="pwa-install-banner"', $html);
    }

    public function test_notification_prompt_requires_web_push_to_be_enabled_with_keys(): void
    {
        $service = app(WebPushService::class);
        setting_put('web_push_prompt_enabled', '1');
        setting_put('web_push_prompt_title', 'New episodes alert');
        setting_put('web_push_prompt_text', 'We will ping you when dramas drop.');

        setting_put('web_push_enabled', '0');
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('id="pwa-notify-banner"', $html);

        setting_put('web_push_enabled', '1');
        $keys = $service->ensureKeys();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('id="pwa-notify-banner"', $html);
        $this->assertStringContainsString('New episodes alert', $html);
        $this->assertStringContainsString('We will ping you when dramas drop.', $html);
        $this->assertStringContainsString($keys['publicKey'], $html);
        $this->assertStringContainsString(json_encode(url('/push/subscribe')), $html);
    }

    public function test_visitors_can_subscribe_and_unsubscribe_to_web_push(): void
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123';
        $payload = [
            'endpoint' => $endpoint,
            'keys' => ['p256dh' => 'BOrq'.str_repeat('a', 40), 'auth' => 'auth-token-123'],
            'contentEncoding' => 'aes128gcm',
        ];

        $this->postJson('/push/subscribe', $payload)->assertOk()->assertJsonPath('status', true);
        $this->assertDatabaseHas('web_push_subscriptions', [
            'endpoint_hash' => WebPushSubscription::hashEndpoint($endpoint),
            'p256dh' => $payload['keys']['p256dh'],
            'auth' => 'auth-token-123',
            'user_id' => null,
            'content_encoding' => 'aes128gcm',
        ]);

        $user = User::create([
            'name' => 'Subscriber', 'username' => 'sub_'.Str::lower(Str::random(5)),
            'email' => 'sub_'.Str::lower(Str::random(5)).'@example.com', 'password' => 'secret-password',
            'uid' => 'DR-'.Str::upper(Str::random(6)), 'role' => 'user',
        ]);
        $this->actingAs($user)->postJson('/push/subscribe', $payload)->assertOk();
        $this->assertSame(1, WebPushSubscription::count());
        $this->assertSame($user->id, WebPushSubscription::first()->user_id);

        $this->postJson('/push/subscribe', ['endpoint' => 'http://insecure.example/x', 'keys' => $payload['keys']])->assertStatus(422);
        $this->postJson('/push/subscribe', ['endpoint' => $endpoint])->assertStatus(422);

        $this->postJson('/push/unsubscribe', ['endpoint' => $endpoint])->assertOk()->assertJsonPath('status', true);
        $this->assertSame(0, WebPushSubscription::count());
    }

    public function test_admin_can_save_pwa_settings_and_regenerate_vapid_keys(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->put('/settings/pwa', [
            'pwa_install_prompt_enabled' => '1',
            'pwa_install_title' => 'Install the app',
            'pwa_install_text' => 'One tap to add it to your phone.',
            'pwa_install_button' => 'Install',
            'pwa_install_ios_hint' => 'Share -> Add to Home Screen',
            'web_push_enabled' => '1',
            'web_push_prompt_enabled' => '1',
            'web_push_prompt_title' => 'Stay tuned',
            'web_push_prompt_text' => 'Enable alerts for new episodes.',
            'web_push_prompt_button' => 'Turn on',
            'web_push_subject' => 'support@viralstoriesai.com',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('Install the app', setting('pwa_install_title'));
        $this->assertSame('Stay tuned', setting('web_push_prompt_title'));
        $this->assertSame('support@viralstoriesai.com', setting('web_push_subject'));
        $this->assertTrue(setting_bool('web_push_enabled'));

        $public = (string) setting('web_push_vapid_public');
        $private = (string) setting('web_push_vapid_private');
        $this->assertSame(87, strlen($public));
        $this->assertSame(43, strlen($private));

        $this->actingAs($admin)->post('/settings/pwa/regenerate-vapid')->assertRedirect()->assertSessionHas('success');
        $this->assertNotSame($public, setting('web_push_vapid_public'));
        $this->assertSame(87, strlen((string) setting('web_push_vapid_public')));
    }

    public function test_admin_can_send_a_web_push_to_subscribers(): void
    {
        $admin = $this->makeAdmin();
        setting_put('web_push_enabled', '1');
        app(WebPushService::class)->ensureKeys();
        WebPushSubscription::create([
            'endpoint_hash' => WebPushSubscription::hashEndpoint('https://push.example/sub/1'),
            'endpoint' => 'https://push.example/sub/1',
            'p256dh' => str_repeat('B', 87),
            'auth' => str_repeat('C', 22),
        ]);

        $fake = new class extends WebPushService
        {
            public array $sentPayload = [];

            public function sendToAll(array $payload): array
            {
                $this->sentPayload = $payload;
                return ['sent' => 1, 'removed' => 2, 'failed' => 0];
            }
        };
        $this->app->instance(WebPushService::class, $fake);

        $this->actingAs($admin)
            ->post('/settings/push-notifications/web', [
                'title' => 'Episode 4 is live',
                'message' => 'Shadow Reborn just dropped a new episode.',
                'url' => 'watch/shadow-reborn',
            ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('Episode 4 is live', $fake->sentPayload['title']);
        $this->assertSame('/watch/shadow-reborn', $fake->sentPayload['url']);
        $this->assertDatabaseHas('push_notifications', ['title' => 'Episode 4 is live', 'audience' => 'Web Push', 'action_url' => '/watch/shadow-reborn']);

        $this->actingAs($admin)->post('/settings/push-notifications/web', ['title' => '', 'message' => ''])->assertSessionHasErrors(['title', 'message']);
    }

    public function test_sending_web_push_is_refused_until_web_push_is_ready(): void
    {
        $admin = $this->makeAdmin();
        setting_put('web_push_enabled', '0');

        $this->actingAs($admin)
            ->post('/settings/push-notifications/web', ['title' => 'Hi', 'message' => 'Hello'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(0, PushNotification::count());
    }

    public function test_admin_settings_and_push_pages_render_the_pwa_controls(): void
    {
        $admin = $this->makeAdmin();

        $settings = $this->actingAs($admin)->get('/settings?tab=pwa')->assertOk()->getContent();
        $this->assertStringContainsString("@click=\"setTab('pwa')\"", $settings);
        $this->assertStringContainsString('<span>Web App (PWA)</span>', $settings);
        $this->assertStringContainsString('action="'.url('/settings/pwa').'"', $settings);
        $this->assertStringContainsString('action="'.url('/settings/pwa/regenerate-vapid').'"', $settings);
        $this->assertStringContainsString('VAPID public key', $settings);

        $push = $this->actingAs($admin)->get('/settings/push-notifications')->assertOk()->getContent();
        $this->assertStringContainsString('action="'.url('/settings/push-notifications/web').'"', $push);
        $this->assertStringContainsString('Web Push (installed site)', $push);
    }

    public function test_web_push_degrades_gracefully_when_the_composer_library_is_missing(): void
    {
        $admin = $this->makeAdmin();
        $this->assertTrue(WebPushService::libraryInstalled());

        $fake = new class extends WebPushService
        {
            public function hasLibrary(): bool
            {
                return false;
            }
        };
        $this->app->instance(WebPushService::class, $fake);
        setting_put('web_push_vapid_public', 'existing-public');
        setting_put('web_push_vapid_private', 'existing-private');
        WebPushSubscription::create([
            'endpoint_hash' => WebPushSubscription::hashEndpoint('https://push.example/no-lib'),
            'endpoint' => 'https://push.example/no-lib',
            'p256dh' => str_repeat('B', 87),
            'auth' => str_repeat('C', 22),
        ]);

        $this->actingAs($admin)->get('/settings?tab=pwa')->assertOk()->assertSee('Web push library missing');

        $this->assertFalse($fake->ready());
        $this->assertSame(['sent' => 0, 'removed' => 0, 'failed' => 0], $fake->sendToAll(['title' => 'Hi', 'body' => 'There']));
        $this->assertSame(['publicKey' => 'existing-public', 'privateKey' => 'existing-private'], $fake->ensureKeys());
        $this->assertSame(['publicKey' => 'existing-public', 'privateKey' => 'existing-private'], $fake->regenerateKeys());

        $this->actingAs($admin)->put('/settings/pwa', [
            'pwa_install_prompt_enabled' => '1',
            'web_push_enabled' => '1',
            'web_push_prompt_enabled' => '1',
        ])->assertRedirect()->assertSessionHas('success')->assertSessionHas('error');

        $this->actingAs($admin)->post('/settings/pwa/regenerate-vapid')->assertRedirect()->assertSessionHas('error');
        $this->assertSame('existing-public', setting('web_push_vapid_public'));

        $this->actingAs($admin)
            ->post('/settings/push-notifications/web', ['title' => 'Episode 2', 'message' => 'Out now'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(0, PushNotification::count());
    }

    public function test_pwa_check_command_reports_the_web_push_stack(): void
    {
        setting_put('web_push_vapid_public', 'public-key');
        setting_put('web_push_vapid_private', 'private-key');

        $this->artisan('pwa:check')
            ->expectsOutputToContain('minishlink/web-push package: installed')
            ->expectsOutputToContain('VAPID keys: present')
            ->assertExitCode(0);

        $this->app->instance(WebPushService::class, new class extends WebPushService
        {
            public function hasLibrary(): bool
            {
                return false;
            }
        });

        $this->artisan('pwa:check')
            ->expectsOutputToContain('minishlink/web-push package: MISSING')
            ->expectsOutputToContain('composer install --no-dev')
            ->assertExitCode(1);
    }

    public function test_push_failures_report_prune_dead_subscriptions_and_expose_the_reason(): void
    {
        $service = app(WebPushService::class);
        $make = fn (string $endpoint) => WebPushSubscription::create([
            'endpoint_hash' => WebPushSubscription::hashEndpoint($endpoint),
            'endpoint' => $endpoint,
            'p256dh' => str_repeat('B', 87),
            'auth' => str_repeat('C', 22),
        ]);

        // 410 Gone → pruned.
        $make('https://push.example/gone');
        $result = ['sent' => 0, 'removed' => 0, 'failed' => 0];
        $service->handleReport(new \Minishlink\WebPush\MessageSentReport(
            new \GuzzleHttp\Psr7\Request('POST', 'https://push.example/gone'),
            new \GuzzleHttp\Psr7\Response(410),
            false,
            'Gone'
        ), $result);
        $this->assertSame(1, $result['removed']);
        $this->assertSame(0, WebPushSubscription::where('endpoint', 'https://push.example/gone')->count());

        // Subscription pinned to an old VAPID key → pruned so the browser re-subscribes on next visit.
        $make('https://push.example/stale');
        $result = ['sent' => 0, 'removed' => 0, 'failed' => 0];
        $service->handleReport(new \Minishlink\WebPush\MessageSentReport(
            new \GuzzleHttp\Psr7\Request('POST', 'https://push.example/stale'),
            new \GuzzleHttp\Psr7\Response(403, [], '{"code":"VapidPkHashMismatch"}'),
            false,
            'Forbidden'
        ), $result);
        $this->assertSame(1, $result['removed']);
        $this->assertSame(0, WebPushSubscription::where('endpoint', 'https://push.example/stale')->count());

        // Other failures stay subscribed and surface the reason for the admin.
        $make('https://push.example/flaky');
        $result = ['sent' => 0, 'removed' => 0, 'failed' => 0];
        $service->handleReport(new \Minishlink\WebPush\MessageSentReport(
            new \GuzzleHttp\Psr7\Request('POST', 'https://push.example/flaky'),
            new \GuzzleHttp\Psr7\Response(500),
            false,
            'Internal Server Error'
        ), $result);
        $this->assertSame(1, $result['failed']);
        $this->assertStringContainsString('500', (string) $result['reason']);
        $this->assertSame(1, WebPushSubscription::where('endpoint', 'https://push.example/flaky')->count());
    }

    public function test_web_app_tab_panel_sits_inside_the_settings_alpine_scope(): void
    {
        $html = $this->actingAs($this->makeAdmin())->get('/settings?tab=pwa')->assertOk()->getContent();

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $panel = (new \DOMXPath($dom))->query("//*[@x-show=\"activeTab === 'pwa'\"]")->item(0);
        $this->assertNotNull($panel, 'The Web App (PWA) tab panel is missing from the settings page.');

        $scoped = false;
        for ($node = $panel->parentNode; $node; $node = $node->parentNode) {
            if ($node instanceof \DOMElement && str_contains((string) $node->getAttribute('x-data'), 'activeTab')) {
                $scoped = true;
                break;
            }
        }
        $this->assertTrue($scoped, 'The Web App (PWA) tab panel is outside the Alpine scope that owns activeTab.');
    }

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'PWA Admin';
        $admin->username = 'pwa_admin_'.Str::lower(Str::random(5));
        $admin->email = 'pwa_admin_'.Str::lower(Str::random(6)).'@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-'.Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }
}
