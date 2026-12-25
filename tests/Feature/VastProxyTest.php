<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class VastProxyTest extends TestCase
{
    use RefreshDatabase;

    private const VAST = '<VAST version="3.0"><Ad><InLine><Creatives><Creative><Linear><MediaFiles><MediaFile type="video/mp4" width="640">https://cdn.example.com/ad.mp4</MediaFile></MediaFiles></Linear></Creative></Creatives></InLine></Ad></VAST>';

    public function test_proxy_fetches_the_configured_tag_with_macros_filled(): void
    {
        setting_put('web_vast_url', 'https://ads.example.com/vast?ts=[TIMESTAMP]&cb=[CACHEBUSTING]&ip=[IP]&ua=[UA]&domain=[DOMAIN]&page=[PAGEURL]&c=[COUNTRY]&ts2=[timestamp]');
        Http::fake(['ads.example.com/*' => Http::response(self::VAST, 200)]);

        $response = $this->withHeaders([
            'User-Agent' => 'TestBrowser/1.0',
            'Referer' => 'https://viralstoriesai.com/watch/demo',
            'CF-IPCountry' => 'NG',
        ])->get('/ads/vast-proxy');

        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<VAST', $response->getContent());

        Http::assertSent(function ($request) {
            $url = $request->url();

            return str_starts_with($url, 'https://ads.example.com/vast?')
                && preg_match('/ts=\d{10}/', $url)
                && preg_match('/cb=\d{8}/', $url)
                && preg_match('/ts2=\d{10}/', $url)
                && str_contains($url, 'ip=127.0.0.1')
                && str_contains($url, 'ua=TestBrowser')
                && str_contains($url, 'c=NG')
                && ! str_contains($url, '[')
                && $request->hasHeader('Referer', 'https://viralstoriesai.com/watch/demo');
        });
    }

    public function test_proxy_returns_no_content_without_a_tag_or_on_empty_responses(): void
    {
        setting_put('web_vast_url', '');
        $this->get('/ads/vast-proxy')->assertStatus(204);

        setting_put('web_vast_url', 'https://ads.example.com/vast');
        Http::fake(['ads.example.com/*' => Http::response('', 500)]);
        $this->get('/ads/vast-proxy')->assertStatus(204);

        Http::fake(['ads.example.com/*' => Http::response('<html>not a vast document</html>', 200)]);
        $this->get('/ads/vast-proxy')->assertStatus(204);
    }

    public function test_proxy_only_allows_the_configured_host_and_its_subdomains(): void
    {
        setting_put('web_vast_url', 'https://ads.example.com/vast');
        Http::fake(['*' => Http::response(self::VAST, 200)]);

        $this->get('/ads/vast-proxy?url='.urlencode('https://cdn.example.com/wrapper.xml'))->assertOk();
        $this->get('/ads/vast-proxy?url='.urlencode('https://evil.example.org/x.xml'))->assertStatus(204);
        $this->get('/ads/vast-proxy?url='.urlencode('http://127.0.0.1/internal.xml'))->assertStatus(204);
        $this->get('/ads/vast-proxy?url='.urlencode('file:///etc/passwd'))->assertStatus(204);
        $this->get('/ads/vast-proxy?url='.urlencode('https://example.com.evil.net/x.xml'))->assertStatus(204);
    }

    public function test_admin_can_test_the_configured_vast_tag(): void
    {
        $admin = new User();
        $admin->name = 'VAST Admin';
        $admin->username = 'vast_admin_'.Str::lower(Str::random(5));
        $admin->email = 'vast_admin_'.Str::lower(Str::random(6)).'@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-'.Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        setting_put('web_vast_url', 'https://ads.example.com/vast');
        Http::fake([
            'ads.example.com/*' => Http::sequence()
                ->push(self::VAST, 200)
                ->push('<VAST version="4.0"><Ad><Wrapper><VASTAdTagURI>https://cdn.example.com/next.xml</VASTAdTagURI></Wrapper></Ad></VAST>', 200)
                ->push('Forbidden', 403),
        ]);
        $this->actingAs($admin)->post('/settings/ads/test-vast')->assertRedirect()->assertSessionHas('success');
        $this->actingAs($admin)->post('/settings/ads/test-vast')->assertRedirect()->assertSessionHas('success');
        $this->actingAs($admin)->post('/settings/ads/test-vast')->assertRedirect()->assertSessionHas('error');

        setting_put('web_vast_url', '');
        $this->actingAs($admin)->post('/settings/ads/test-vast')->assertRedirect()->assertSessionHas('error');
    }

    public function test_watch_page_uses_wrapper_aware_vast_player_with_tracking_and_proxy_fallback(): void
    {
        setting_put('web_vast_status', 'enabled');
        setting_put('web_vast_url', 'https://ads.example.com/vast?cb=[CACHEBUSTING]');

        $slug = 'vast-demo-'.Str::lower(Str::random(5));
        $series = new Series();
        $series->title = 'VAST Demo';
        $series->slug = $slug;
        $series->synopsis = 'Demo.';
        $series->is_premium = true;
        $series->is_featured = false;
        $series->is_dubbed = false;
        $series->status = 'active';
        $series->content_rating = 'all';
        $series->free_episodes = 1;
        $series->views = 0;
        $series->likes = 0;
        $series->episode_price = 20;
        $series->save();
        foreach ([1, 2] as $n) {
            $episode = new Episode();
            $episode->series_id = $series->id;
            $episode->number = $n;
            $episode->title = 'Episode '.$n;
            $episode->video_path = $slug.'/e'.$n.'.mp4';
            $episode->source_type = 'upload';
            $episode->quality = '1080p';
            $episode->is_active = true;
            $episode->save();
        }
        $user = new User();
        $user->name = 'VAST Viewer';
        $user->username = 'vast_'.Str::lower(Str::random(6));
        $user->email = 'vast_'.Str::lower(Str::random(6)).'@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-'.Str::upper(Str::random(6));
        $user->role = 'user';
        $user->coins = 0;
        $user->referral_code = $user->uid;
        $user->save();

        $html = $this->actingAs($user)->get('/watch/'.$slug.'?episode=1')->assertOk()->getContent();

        foreach (['resolveVast', 'VASTAdTagURI', 'vastFillMacros', 'fetchVastXml', 'firstquartile', 'midpoint', 'thirdquartile', 'Impression', 'ClickTracking', 'ads\\/vast-proxy'] as $needle) {
            $this->assertStringContainsString($needle, $html, 'Watch page VAST player is missing: '.$needle);
        }
    }
}
