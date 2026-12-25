<?php

namespace Tests\Feature;

use App\Models\AdBooking;
use App\Models\Episode;
use App\Models\EpisodeUnlock;
use App\Models\Series;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MonetizationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attributes = []): User
    {
        $user = new User();
        $user->name = 'Viewer '.Str::lower(Str::random(4));
        $user->username = 'viewer_'.Str::lower(Str::random(6));
        $user->email = 'viewer_'.Str::lower(Str::random(8)).'@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-'.Str::upper(Str::random(6));
        $user->role = $attributes['role'] ?? 'user';
        $user->status = 'active';
        $user->coins = $attributes['coins'] ?? 0;
        $user->referral_code = $user->uid;
        $user->vip_expires_at = $attributes['vip_expires_at'] ?? null;
        $user->save();

        return $user;
    }

    private function makePremiumSeries(int $episodes = 3, int $free = 1): Series
    {
        $slug = 'premium-'.Str::lower(Str::random(6));
        $series = new Series();
        $series->title = 'Premium Drama';
        $series->slug = $slug;
        $series->synopsis = 'A test premium series.';
        $series->is_premium = true;
        $series->is_featured = false;
        $series->is_dubbed = false;
        $series->status = 'active';
        $series->content_rating = 'all';
        $series->free_episodes = $free;
        $series->views = 0;
        $series->likes = 0;
        $series->episode_price = 20;
        $series->save();
        for ($i = 1; $i <= $episodes; $i++) {
            $episode = new Episode();
            $episode->series_id = $series->id;
            $episode->number = $i;
            $episode->title = 'Episode '.$i;
            $episode->video_path = $slug.'/episode-'.$i.'.mp4';
            $episode->source_type = 'upload';
            $episode->quality = '1080p';
            $episode->is_active = true;
            $episode->save();
        }

        return $series->fresh();
    }

    private function enableCustomAds(): void
    {
        setting_put('web_ads_mode', 'custom');
        setting_put('web_ad_below_header_status', 'enabled');
        setting_put('web_ad_below_header_code', '<div id="slot-house-ad">Slot ad</div>');
        setting_put('custom_web_ads_status', 'enabled');
        setting_put('custom_web_ads_banner_code', '<div id="custom-house-ad">Custom ad</div>');
        setting_put('vip_ad_free', '1');
        setting_put('ad_free_upsell_enabled', '1');
    }

    public function test_vip_members_see_no_ads_while_others_get_the_upsell_and_ads(): void
    {
        $this->enableCustomAds();
        $vip = $this->makeUser(['vip_expires_at' => now()->addDays(10)]);
        $regular = $this->makeUser();

        $guest = $this->get('/')->assertOk();
        $guest->assertSee('slot-house-ad')->assertSee('custom-house-ad')->assertSee('ad-free-upsell');

        $this->actingAs($regular)->get('/')->assertOk()->assertSee('slot-house-ad')->assertSee('ad-free-upsell');
        auth()->logout();

        $this->actingAs($vip)->get('/')->assertOk()
            ->assertDontSee('slot-house-ad')
            ->assertDontSee('custom-house-ad')
            ->assertDontSee('ad-free-upsell');
        auth()->logout();

        setting_put('vip_ad_free', '0');
        $this->actingAs($vip)->get('/')->assertOk()->assertSee('slot-house-ad');
    }

    public function test_ad_network_scripts_and_popunder_render_only_for_non_vips(): void
    {
        setting_put('vip_ad_free', '1');
        setting_put('adnet_adsterra_status', 'enabled');
        setting_put('adnet_adsterra_code', '<script id="adsterra-script"></script>');
        setting_put('adnet_popunder_status', 'enabled');
        setting_put('adnet_popunder_code', '<script>window.__popunder = 1;</script>');

        $this->get('/')->assertOk()->assertSee('adsterra-script')->assertSee('vs_popunder_seen', false);

        $vip = $this->makeUser(['vip_expires_at' => now()->addDays(5)]);
        $this->actingAs($vip)->get('/')->assertOk()->assertDontSee('adsterra-script')->assertDontSee('window.__popunder');

        setting_put('adnet_adsterra_status', 'disabled');
        auth()->logout();
        $this->get('/')->assertOk()->assertDontSee('adsterra-script');
    }

    public function test_web_ad_unlock_requires_a_ticket_watched_for_the_minimum_time(): void
    {
        setting_put('web_vast_status', 'enabled');
        setting_put('web_vast_url', 'https://ads.example.com/vast.xml');
        setting_put('web_ad_min_seconds', '15');
        setting_put('daily_ad_unlock_limit', '3');
        setting_put('episode_unlock_method', 'coins_ads');

        $series = $this->makePremiumSeries();
        $episode = $series->episodes()->where('number', 2)->firstOrFail();
        $user = $this->makeUser(['coins' => 0]);

        // No ticket at all → no unlock.
        $this->actingAs($user)
            ->post('/unlock-episode/'.$episode->id, ['method' => 'ad'])
            ->assertRedirect();
        $this->assertSame(0, EpisodeUnlock::where('user_id', $user->id)->count());

        // A fresh ticket is too young.
        $ticket = $this->actingAs($user)
            ->postJson('/watch/'.$episode->id.'/ad-ticket')
            ->assertOk()
            ->json('ticket');
        $this->assertNotEmpty($ticket);

        $this->actingAs($user)
            ->post('/unlock-episode/'.$episode->id, ['method' => 'ad', 'ticket' => $ticket])
            ->assertRedirect();
        $this->assertSame(0, EpisodeUnlock::where('user_id', $user->id)->count());

        // After the minimum watch time the same ticket unlocks the episode once.
        DB::table('ad_tickets')->where('ticket', $ticket)->update(['created_at' => now()->subSeconds(30)]);
        $this->actingAs($user)
            ->post('/unlock-episode/'.$episode->id, ['method' => 'ad', 'ticket' => $ticket])
            ->assertRedirect();
        $this->assertSame(1, EpisodeUnlock::where('user_id', $user->id)->where('episode_id', $episode->id)->where('method', 'ad')->count());
        $this->assertTrue((bool) DB::table('ad_tickets')->where('ticket', $ticket)->value('rewarded'));

        // Reusing the spent ticket is refused.
        EpisodeUnlock::where('user_id', $user->id)->delete();
        $this->actingAs($user)
            ->post('/unlock-episode/'.$episode->id, ['method' => 'ad', 'ticket' => $ticket])
            ->assertRedirect();
        $this->assertSame(0, EpisodeUnlock::where('user_id', $user->id)->count());
    }

    public function test_ad_unlock_ticket_endpoint_is_unavailable_without_vast(): void
    {
        setting_put('web_vast_status', 'disabled');
        $series = $this->makePremiumSeries();
        $episode = $series->episodes()->where('number', 2)->firstOrFail();
        $user = $this->makeUser();

        $this->actingAs($user)
            ->postJson('/watch/'.$episode->id.'/ad-ticket')
            ->assertStatus(422);

        $this->get('/watch/'.$series->slug.'?episode=2')->assertOk()->assertDontSee('Watch an ad to unlock this episode');
    }

    public function test_watch_page_offers_the_ad_unlock_when_vast_is_configured(): void
    {
        setting_put('web_vast_status', 'enabled');
        setting_put('web_vast_url', 'https://ads.example.com/vast.xml');
        $series = $this->makePremiumSeries();
        $user = $this->makeUser();

        $this->actingAs($user)->get('/watch/'.$series->slug.'?episode=2')
            ->assertOk()
            ->assertSee('Watch an ad to unlock this episode')
            ->assertSee('startRewardedUnlock');
    }

    public function test_sponsorship_booking_goes_through_paystack_and_marks_booking_paid(): void
    {
        setting_put('payment_gateways', json_encode([
            'paystack' => ['enabled' => true, 'platforms' => ['web'], 'paystack_secret_key' => 'sk_test_x'],
        ]));
        setting_put('currency', 'NGN');
        setting_put('store_currency', 'NGN');
        $user = $this->makeUser();

        $response = $this->actingAs($user)->post('/advertise', [
            'name' => 'Ada Brand',
            'email' => 'ada@brand.example',
            'company' => 'Ada Cosmetics',
            'package' => 'header',
            'note' => 'Headline: glow all day',
        ]);
        $booking = AdBooking::firstOrFail();
        $response->assertRedirect('/wallet/pay/'.$booking->transaction_id);

        $this->assertSame('pending', $booking->status);
        $this->assertSame('sponsorship', $booking->transaction->type);
        $this->assertSame('paystack', $booking->transaction->gateway);
        $this->assertEquals(75000, (float) $booking->amount);

        mark_transaction_paid($booking->transaction, ['provider_ref' => 'paystack-ref']);
        $booking->refresh();
        $this->assertSame('paid', $booking->status);
        $this->assertNotNull($booking->starts_at);
        $this->assertTrue($booking->ends_at->isFuture());
        // Sponsorship payments never credit coins or VIP.
        $this->assertSame(0, (int) $user->fresh()->coins);
        $this->assertFalse($user->fresh()->isVip());
    }

    public function test_admin_manages_sponsorship_rate_card_and_bookings(): void
    {
        $admin = $this->makeUser(['role' => 'super_admin']);
        $user = $this->makeUser();
        setting_put('payment_gateways', json_encode(['paystack' => ['enabled' => true, 'platforms' => ['web']]]));
        $this->actingAs($user)->post('/advertise', [
            'name' => 'Booker', 'email' => 'booker@example.com', 'package' => 'player',
        ]);

        $this->actingAs($admin)->get('/payments/sponsorships')->assertOk()->assertSee('Booker');

        $booking = AdBooking::firstOrFail();
        $this->actingAs($admin)->put('/payments/sponsorships/'.$booking->id, ['status' => 'canceled'])->assertRedirect();
        $this->assertSame('canceled', $booking->fresh()->status);

        $this->actingAs($admin)->put('/payments/sponsorships/settings', [
            'sponsor_page_intro' => 'Advertise to thousands of drama fans.',
            'packages' => [
                ['key' => 'hero', 'name' => 'Homepage hero', 'placement' => 'Homepage top', 'price' => 200000, 'days' => 14, 'note' => 'Prime spot'],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertStringContainsString('Homepage hero', (string) setting('sponsor_packages'));
        auth()->logout();
        $this->get('/advertise')->assertOk()->assertSee('Homepage hero')->assertSee('Advertise to thousands of drama fans.');
    }

    public function test_advertise_page_prompts_guests_to_sign_in(): void
    {
        $this->get('/advertise')->assertOk()->assertSee('Sign in to book')->assertSee('Header banner');
    }
}
