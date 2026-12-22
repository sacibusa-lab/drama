<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Checkin;
use App\Models\CoinPackage;
use App\Models\Episode;
use App\Models\EpisodeUnlock;
use App\Models\MembershipPackage;
use App\Models\RewardTask;
use App\Models\Series;
use App\Models\Translation;
use App\Models\Language;
use App\Models\User;
use App\Services\AdMobSsvVerifier;
use App\Services\StoreReceiptVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'ViralStories_android_d24d914ee0526a1114a533ab1bbaa156';

    private function headers(?string $token = null): array
    {
        $headers = [
            'X-App-Key' => self::KEY,
            'X-App-Platform' => 'android',
            'Accept' => 'application/json',
        ];
        if ($token) {
            $headers['Authorization'] = 'Bearer '.$token;
        }
        return $headers;
    }

    private function makeUser(array $attributes = []): User
    {
        $user = new User();
        $user->name = $attributes['name'] ?? 'App Viewer';
        $user->username = $attributes['username'] ?? 'viewer_'.uniqid();
        $user->email = $attributes['email'] ?? 'viewer_'.uniqid().'@example.com';
        $user->password = $attributes['password'] ?? 'secret-password';
        $user->uid = $attributes['uid'] ?? 'DR-'.strtoupper(substr(md5(uniqid('', true)), 0, 6));
        $user->role = $attributes['role'] ?? 'user';
        $user->status = 'active';
        $user->coins = $attributes['coins'] ?? 100;
        $user->referral_code = $attributes['referral_code'] ?? $user->uid;
        $user->vip_expires_at = $attributes['vip_expires_at'] ?? null;
        $user->is_banned = $attributes['is_banned'] ?? false;
        $user->email_verified_at = array_key_exists('verified', $attributes) ? ($attributes['verified'] ? now() : null) : now();
        $user->save();

        return $user;
    }

    private function makeSeries(array $attributes = []): Series
    {
        $slug = $attributes['slug'] ?? 'series-'.uniqid();
        $series = new Series();
        $series->title = $attributes['title'] ?? 'Test Series';
        $series->slug = $slug;
        $series->synopsis = $attributes['synopsis'] ?? 'A test synopsis about love and revenge.';
        $series->is_premium = $attributes['is_premium'] ?? false;
        $series->is_featured = $attributes['is_featured'] ?? false;
        $series->is_dubbed = $attributes['is_dubbed'] ?? false;
        $series->status = 'active';
        $series->content_rating = 'all';
        $series->free_episodes = $attributes['free_episodes'] ?? 1;
        $series->views = $attributes['views'] ?? 0;
        $series->likes = $attributes['likes'] ?? 0;
        $series->episode_price = $attributes['episode_price'] ?? 20;
        $series->save();

        if (! empty($attributes['genre'])) {
            $category = Category::where('slug', $attributes['genre'])->first()
                ?: Category::create(['name' => ucfirst($attributes['genre']), 'slug' => $attributes['genre'], 'is_active' => true]);
            $series->categories()->attach($category->id);
        }

        $count = $attributes['episodes'] ?? 3;
        for ($i = 1; $i <= $count; $i++) {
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

    public function test_app_key_and_platform_headers_are_required(): void
    {
        $this->getJson('/api/v1/home?platform=android')
            ->assertStatus(401)
            ->assertJson(['success' => false, 'message' => 'API Access Key is required.']);

        $this->getJson('/api/v1/home', ['X-App-Key' => 'nope'])
            ->assertStatus(401);

        $this->getJson('/api/v1/home', ['X-App-Key' => self::KEY])
            ->assertStatus(400)
            ->assertJson(['success' => false, 'message' => 'Invalid or missing platform. Must be "android" or "ios".']);
    }

    public function test_app_config_returns_platform_bootstrap_payload(): void
    {
        setting_put('android_version_code', '7');
        setting_put('android_force_update', '1');
        setting_put('admob_status_android', 'enabled');
        setting_put('admob_rewarded_id_android', 'ca-app-pub-test/rewarded');

        $response = $this->getJson('/api/v1/app-config', $this->headers())->assertOk();

        $response->assertJsonPath('status', true)
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.general.version_code', '7')
            ->assertJsonPath('data.general.force_update', true)
            ->assertJsonPath('data.ads.admob.status', 'enabled')
            ->assertJsonPath('data.ads.admob.rewarded_id', 'ca-app-pub-test/rewarded')
            ->assertJsonPath('data.monetization.app_ad_provider', 'mediation');
    }

    public function test_settings_languages_and_translations_endpoints(): void
    {
        setting_put('app_name', 'ViralStories AI');
        setting_put('primary_color', '#e11d48');
        setting_put('episode_unlock_cost', '25');

        $this->getJson('/api/v1/settings', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.app_name', 'ViralStories AI')
            ->assertJsonPath('data.monetization.episode_unlock_cost', 25)
            ->assertJsonPath('data.auth.username_prefix', 'Drama');

        $language = Language::create(['name' => 'English', 'code' => 'en', 'flag' => 'us', 'is_default' => true, 'is_active' => true]);
        Translation::create(['language_id' => $language->id, 'key' => 'app_ok', 'value' => 'OK']);
        Translation::create(['language_id' => $language->id, 'key' => 'empty_key', 'value' => '']);

        $this->getJson('/api/v1/languages', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.default', 'en')
            ->assertJsonPath('data.languages.0.flag', "\u{1F1FA}\u{1F1F8}");

        $this->getJson('/api/v1/translations?lang=en', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.lang', 'en')
            ->assertJsonPath('data.translations.app_ok', 'OK');
    }

    public function test_home_genres_and_series_listing(): void
    {
        $featured = $this->makeSeries(['title' => 'Featured Show', 'is_featured' => true, 'views' => 900, 'genre' => 'revenge']);
        $plain = $this->makeSeries(['title' => 'Plain Show', 'views' => 100, 'genre' => 'drama']);
        $premium = $this->makeSeries(['title' => 'Premium Show', 'is_premium' => true, 'views' => 500]);

        $home = $this->getJson('/api/v1/home', $this->headers())->assertOk();
        $home->assertJsonPath('status', true);
        $home->assertJsonStructure(['data' => ['hero', 'categories', 'sections']]);
        $keys = collect($home->json('data.sections'))->pluck('key')->all();
        $this->assertContains('new_releases', $keys);
        $this->assertContains('popular', $keys);
        $this->assertContains('premium', $keys);
        $this->assertContains('genre:drama', $keys);
        $this->assertSame($featured->id, $home->json('data.hero.0.id'));

        $genreSections = collect($this->getJson('/api/v1/genres', $this->headers())->assertOk()->json('data.sections'))->pluck('key')->all();
        $this->assertContains('genre:drama', $genreSections);
        $this->assertContains('genre:revenge', $genreSections);

        $list = $this->getJson('/api/v1/series?sort=popular', $this->headers())->assertOk();
        $list->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.data.0.id', $featured->id);

        $this->getJson('/api/v1/series?premium=1', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $premium->id);

        $this->getJson('/api/v1/series?featured=1', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->getJson('/api/v1/series/'.$plain->slug, $this->headers())
            ->assertOk()
            ->assertJsonPath('data.id', $plain->id)
            ->assertJsonPath('data.title', 'Plain Show');

        $this->getJson('/api/v1/series/'.$plain->id, $this->headers())
            ->assertOk()
            ->assertJsonPath('data.slug', $plain->slug);
    }

    public function test_search_trending_and_tracking(): void
    {
        $match = $this->makeSeries(['title' => 'Hidden Love', 'genre' => 'romance']);
        $this->makeSeries(['title' => 'Other Story', 'synopsis' => 'Nothing related.', 'genre' => 'drama']);

        $this->getJson('/api/v1/search?q=love', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $match->id)
            ->assertJsonPath('data.data.0.genre', 'Romance');

        $this->getJson('/api/v1/search/trending', $this->headers())
            ->assertOk()
            ->assertJsonStructure(['data' => ['items']]);

        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $this->postJson('/api/v1/search/track', ['series_id' => $match->id], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.search_count', 1);

        $this->postJson('/api/v1/search/track', ['series_id' => 999999], $this->headers($token))
            ->assertStatus(404);

        $this->getJson('/api/v1/search/trending', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $match->id);
    }

    public function test_watch_payload_returns_locked_and_unlocked_episodes(): void
    {
        $series = $this->makeSeries(['is_premium' => true, 'free_episodes' => 1, 'episodes' => 3]);
        $user = $this->makeUser(['coins' => 100]);
        $token = $user->createToken('test')->plainTextToken;

        $guest = $this->getJson('/api/v1/watch/'.$series->slug, $this->headers())->assertOk();
        $guest->assertJsonPath('data.series.slug', $series->slug)
            ->assertJsonPath('data.episodes_total', 3)
            ->assertJsonPath('data.episodes_page', 1)
            ->assertJsonPath('data.episodes.0.is_unlocked', true)
            ->assertJsonPath('data.episodes.1.is_unlocked', false)
            ->assertJsonPath('data.episodes.1.video_url', '')
            ->assertJsonPath('data.unlock.cost', 20)
            ->assertJsonPath('data.resume', null);
        $this->assertStringContainsString('/video-stream', $guest->json('data.episodes.0.video_url'));

        $authed = $this->getJson('/api/v1/watch/'.$series->slug.'?episode=2', $this->headers($token))->assertOk();
        $authed->assertJsonPath('data.active_episode.episode_number', 2)
            ->assertJsonPath('data.series.is_favorited', false)
            ->assertJsonPath('data.series.is_liked', false);
    }

    public function test_unlock_flow_with_coins_and_rewarded_ad_and_limits(): void
    {
        setting_put('daily_ad_unlock_limit', '1');
        setting_put('ad_ssv_required', '0');
        $series = $this->makeSeries(['is_premium' => true, 'free_episodes' => 0, 'episodes' => 3, 'episode_price' => 20]);
        $user = $this->makeUser(['coins' => 30]);
        $token = $user->createToken('test')->plainTextToken;
        $episodes = $series->episodes()->get();

        $this->postJson('/api/v1/episodes/'.$episodes[0]->id.'/unlock', ['method' => 'coins'], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Episode unlocked successfully.')
            ->assertJsonPath('data.unlock_method', 'coins');
        $this->assertSame(10, (int) $user->fresh()->coins);
        $this->assertDatabaseHas('episode_unlocks', ['user_id' => $user->id, 'episode_id' => $episodes[0]->id, 'method' => 'coins', 'coins_spent' => 20]);

        $this->postJson('/api/v1/episodes/'.$episodes[1]->id.'/unlock', ['method' => 'coins'], $this->headers($token))
            ->assertStatus(422)
            ->assertJson(['status' => false, 'message' => 'Insufficient coins.']);

        $this->postJson('/api/v1/episodes/'.$episodes[1]->id.'/unlock', ['method' => 'ad'], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.unlock_method', 'ad');
        $this->assertDatabaseHas('episode_unlocks', ['user_id' => $user->id, 'episode_id' => $episodes[1]->id, 'method' => 'ad']);

        $this->postJson('/api/v1/episodes/'.$episodes[2]->id.'/unlock', ['method' => 'ad'], $this->headers($token))
            ->assertStatus(422)
            ->assertJson(['status' => false, 'message' => 'Daily ad limit reached.']);

        $this->postJson('/api/v1/episodes/'.$episodes[0]->id.'/unlock', [], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('message', 'Already unlocked.');

        $this->postJson('/api/v1/episodes/'.$episodes[2]->id.'/unlock', ['method' => 'bogus'], $this->headers($token))
            ->assertStatus(422);
    }

    public function test_unlock_with_ad_requires_verified_ticket_when_ssv_is_required(): void
    {
        setting_put('ad_ssv_required', '1');
        $series = $this->makeSeries(['is_premium' => true, 'free_episodes' => 0, 'episodes' => 1]);
        $episode = $series->episodes()->first();
        $user = $this->makeUser(['coins' => 0]);
        $token = $user->createToken('test')->plainTextToken;

        $this->postJson('/api/v1/episodes/'.$episode->id.'/unlock', ['method' => 'ad'], $this->headers($token))
            ->assertStatus(422)
            ->assertJson(['message' => 'Ad reward not verified.']);

        $ticket = $this->postJson('/api/v1/ads/ticket', ['type' => 'episode', 'id' => $episode->id], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.required', true)
            ->assertJsonPath('data.user_id', (string) $user->id)
            ->json('data.ticket');

        $this->postJson('/api/v1/episodes/'.$episode->id.'/unlock', ['method' => 'ad', 'ticket' => $ticket], $this->headers($token))
            ->assertStatus(422);

        $this->app->instance(AdMobSsvVerifier::class, new class extends AdMobSsvVerifier
        {
            public function verify(Request $request): bool
            {
                return true;
            }
        });
        $this->getJson('/api/v1/ads/admob/ssv?user_id='.$user->id.'&custom_data='.$ticket)
            ->assertOk();

        $this->postJson('/api/v1/episodes/'.$episode->id.'/unlock', ['method' => 'ad', 'ticket' => $ticket], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.unlock_method', 'ad')
            ->assertJsonPath('message', 'Episode unlocked successfully.');
    }

    public function test_watch_progress_and_continue_watching(): void
    {
        $series = $this->makeSeries(['episodes' => 2]);
        $episode = $series->episodes()->first();
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $this->putJson('/api/v1/watch/progress', [
            'series_id' => $series->id,
            'episode_number' => 1,
            'position_ms' => 30000,
            'duration_ms' => 120000,
        ], $this->headers($token))->assertOk()->assertJsonPath('status', true);

        $list = $this->getJson('/api/v1/continue-watching', $this->headers($token))->assertOk();
        $list->assertJsonPath('data.0.series.id', $series->id)
            ->assertJsonPath('data.0.episode_number', 1)
            ->assertJsonPath('data.0.position_ms', 30000)
            ->assertJsonPath('data.0.progress', 0.25)
            ->assertJsonPath('data.0.completed', false)
            ->assertJsonPath('data.0.series.episodes_total', 2);

        $watch = $this->getJson('/api/v1/watch/'.$series->slug, $this->headers($token))->assertOk();
        $watch->assertJsonPath('data.resume.episode_number', 1)
            ->assertJsonPath('data.resume.position_ms', 30000)
            ->assertJsonPath('data.active_episode.episode_number', 1);

        $this->deleteJson('/api/v1/continue-watching/'.$series->id, [], $this->headers($token))->assertOk();
        $this->assertSame(0, $this->getJson('/api/v1/continue-watching', $this->headers($token))->json('data') ? count($this->getJson('/api/v1/continue-watching', $this->headers($token))->json('data')) : 0);
    }

    public function test_my_list_and_likes(): void
    {
        $series = $this->makeSeries(['likes' => 5]);
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $this->postJson('/api/v1/my-list/'.$series->id.'/toggle', [], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.is_favorited', true);

        $this->getJson('/api/v1/my-list', $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $series->id);

        $this->getJson('/api/v1/my-list/ids', $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.ids', [$series->id]);

        $this->postJson('/api/v1/my-list/'.$series->id.'/toggle', [], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.is_favorited', false);
        $this->getJson('/api/v1/my-list/ids', $this->headers($token))->assertJsonPath('data.ids', []);

        $this->postJson('/api/v1/series/'.$series->id.'/like', [], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.is_liked', true)
            ->assertJsonPath('data.likes_count', 6);

        $this->postJson('/api/v1/series/'.$series->id.'/like', [], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.is_liked', false)
            ->assertJsonPath('data.likes_count', 5);
    }

    public function test_rewards_config_checkin_tasks_and_email_verification_gate(): void
    {
        $unverified = $this->makeUser(['verified' => false]);
        $token = $unverified->createToken('test')->plainTextToken;
        $task = RewardTask::create(['platform' => 'android', 'title' => 'Watch ad', 'type' => 'ad', 'reward_coins' => 30, 'sort_order' => 1, 'is_active' => true]);

        $this->postJson('/api/v1/rewards/checkin', [], $this->headers($token))
            ->assertStatus(403)
            ->assertJson(['status' => false, 'message' => 'Email verification required.']);

        $user = $this->makeUser(['coins' => 0]);
        $token = $user->createToken('test')->plainTextToken;
        $this->app['auth']->forgetGuards();

        $config = $this->getJson('/api/v1/rewards/config', $this->headers($token))->assertOk();
        $config->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.tasks.0.id', $task->id)
            ->assertJsonPath('data.tasks.0.reward_coins', 30)
            ->assertJsonPath('data.checkin.claimed_today', false)
            ->assertJsonPath('data.checkin.day', 1)
            ->assertJsonPath('data.checkin_schedule.0', 10)
            ->assertJsonPath('data.available_coins', 40);
        $this->assertSame(now()->toDateString(), $config->json('data.server_date'));

        $this->postJson('/api/v1/rewards/checkin', [], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.day', 1)
            ->assertJsonPath('data.coins', 10);
        $this->assertSame(10, (int) $user->fresh()->coins);

        $this->postJson('/api/v1/rewards/checkin', [], $this->headers($token))->assertStatus(422);

        $this->postJson('/api/v1/rewards/tasks/'.$task->id.'/claim', [], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.coins', 30);
        $this->assertSame(40, (int) $user->fresh()->coins);
        $this->assertDatabaseHas('reward_task_completions', ['user_id' => $user->id, 'reward_task_id' => $task->id]);

        $this->postJson('/api/v1/rewards/tasks/'.$task->id.'/claim', [], $this->headers($token))->assertStatus(422);
    }

    public function test_referral_info_and_redeem(): void
    {
        $inviter = $this->makeUser(['uid' => 'DR-INVITE', 'referral_code' => 'DR-INVITE', 'coins' => 0]);
        $invitee = $this->makeUser(['coins' => 0]);
        $token = $invitee->createToken('test')->plainTextToken;

        $this->getJson('/api/v1/referral', $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.code', $invitee->referral_code)
            ->assertJsonPath('data.can_redeem', true)
            ->assertJsonPath('data.inviter_coins', 50)
            ->assertJsonPath('data.invitee_coins', 30);

        $this->postJson('/api/v1/referral/redeem', ['code' => 'DR-NOPE'], $this->headers($token))->assertStatus(422);

        $this->postJson('/api/v1/referral/redeem', ['code' => 'DR-INVITE'], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.coins', 30);
        $this->assertSame(30, (int) $invitee->fresh()->coins);
        $this->assertSame(50, (int) $inviter->fresh()->coins);
        $this->assertDatabaseHas('referrals', ['inviter_id' => $inviter->id, 'invitee_id' => $invitee->id, 'code' => 'DR-INVITE']);

        $this->postJson('/api/v1/referral/redeem', ['code' => 'DR-INVITE'], $this->headers($token))->assertStatus(422);
    }

    public function test_wallet_packages_checkout_and_orders(): void
    {
        $package = CoinPackage::create(['code' => 'coins_500', 'name' => 'Pack 500 coins', 'coins' => 500, 'price_amount' => 9.99, 'price_currency' => 'USD', 'is_active' => true, 'sort_order' => 1]);
        $membership = MembershipPackage::create(['code' => 'vip_month', 'name' => 'VIP Month', 'days' => 30, 'amount' => 19.99, 'currency' => 'USD', 'is_active' => true, 'sort_order' => 1]);

        $this->getJson('/api/v1/coin-packages', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.0.code', 'coins_500')
            ->assertJsonPath('data.0.coins', 500);

        $this->getJson('/api/v1/membership-packages', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.0.code', 'vip_month')
            ->assertJsonPath('data.0.duration_days', 30);

        $user = $this->makeUser(['coins' => 0]);
        $token = $user->createToken('test')->plainTextToken;

        $checkout = $this->postJson('/api/v1/payments/checkout', ['package_code' => 'coins_500', 'provider' => 'stripe'], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.provider', 'stripe')
            ->assertJsonPath('data.item_type', 'coins')
            ->assertJsonPath('data.coins', 500)
            ->assertJsonPath('data.status', 'pending');
        $orderId = $checkout->json('data.payment_order_id');
        $this->assertStringContainsString('/wallet/pay/'.$orderId, $checkout->json('data.redirect_url'));

        $storeCheckout = $this->postJson('/api/v1/payments/checkout', ['package_code' => 'vip_month', 'provider' => 'google_play'], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.product_id', 'vip_month');
        $this->assertArrayNotHasKey('redirect_url', $storeCheckout->json('data'));

        $this->getJson('/api/v1/payments/orders/'.$orderId, $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.payment_order_id', $orderId)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.coins', 500);

        $this->getJson('/api/v1/wallet/payment-orders', $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.items.0.package_code', 'vip_month');

        $this->postJson('/api/v1/payments/checkout', ['package_code' => 'coins_500', 'provider' => 'nope'], $this->headers($token))
            ->assertStatus(422);
    }

    public function test_store_purchase_verification_credits_coins_and_vip(): void
    {
        $this->app->instance(StoreReceiptVerifier::class, new class extends StoreReceiptVerifier
        {
            public function googlePlay(string $purchaseToken, string $productId): ?bool
            {
                return $purchaseToken === 'good-token';
            }

            public function appStore(string $receipt): ?bool
            {
                return $receipt === 'good-receipt';
            }
        });

        CoinPackage::create(['code' => 'coins_500', 'name' => 'Pack 500 coins', 'coins' => 500, 'price_amount' => 9.99, 'price_currency' => 'USD', 'is_active' => true, 'sort_order' => 1]);
        MembershipPackage::create(['code' => 'vip_month', 'name' => 'VIP Month', 'days' => 30, 'amount' => 19.99, 'currency' => 'USD', 'is_active' => true, 'sort_order' => 1]);

        $user = $this->makeUser(['coins' => 0]);
        $token = $user->createToken('test')->plainTextToken;

        $this->postJson('/api/v1/payments/google-play/verify', [
            'package_code' => 'coins_500', 'product_id' => 'coins_500', 'purchase_token' => 'bad-token',
        ], $this->headers($token))->assertStatus(422);
        $this->assertSame(0, (int) $user->fresh()->coins);

        $this->postJson('/api/v1/payments/google-play/verify', [
            'package_code' => 'coins_500', 'product_id' => 'coins_500', 'purchase_token' => 'good-token',
        ], $this->headers($token))->assertOk();
        $this->assertSame(500, (int) $user->fresh()->coins);

        $this->postJson('/api/v1/payments/app-store/verify', [
            'package_code' => 'vip_month', 'product_id' => 'vip_month', 'receipt_data' => 'good-receipt',
        ], $this->headers($token))->assertOk();
        $this->assertTrue($user->fresh()->isVip());

        $this->postJson('/api/v1/payments/app-store/verify', [
            'package_code' => 'vip_month', 'product_id' => 'vip_month', 'receipt_data' => 'bad-receipt',
        ], $this->headers($token))->assertStatus(422);
    }

    public function test_register_login_refresh_and_me(): void
    {
        setting_put('welcome_bonus_coins', '15');
        setting_put('username_prefix', 'Drama');

        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'New Viewer',
            'email' => 'new@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ], $this->headers())->assertStatus(201);

        $register->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Mobile user account created successfully')
            ->assertJsonPath('data.user.email', 'new@example.com')
            ->assertJsonPath('data.user.coins_balance', 15)
            ->assertJsonPath('data.user.email_verified', false);
        $this->assertStringStartsWith('Drama_', $register->json('data.user.username'));
        $this->assertStringStartsWith('DR-', $register->json('data.user.user_code'));

        $this->postJson('/api/v1/auth/login', ['email' => 'new@example.com', 'password' => 'wrong'], $this->headers())
            ->assertStatus(401)
            ->assertJson(['status' => false, 'message' => 'Invalid email or password credentials']);

        $login = $this->postJson('/api/v1/auth/login', ['email' => 'new@example.com', 'password' => 'Password123'], $this->headers())
            ->assertOk()
            ->assertJsonPath('message', 'Logged in successfully');
        $token = $login->json('data.token');

        $this->getJson('/api/v1/auth/me', $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.user.email', 'new@example.com')
            ->assertJsonPath('data.user.checkin_streak', 0)
            ->assertJsonPath('data.user.available_rewards_coins', 10);

        $refreshed = $this->postJson('/api/v1/auth/refresh', [], $this->headers($token))->assertOk();
        $this->assertNotSame($token, $refreshed->json('data.token'));
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me', $this->headers($token))->assertStatus(401);
        $this->getJson('/api/v1/auth/me', $this->headers($refreshed->json('data.token')))->assertOk();
    }

    public function test_password_reset_email_verification_and_two_factor(): void
    {
        $user = $this->makeUser(['email' => 'reset@example.com', 'verified' => false]);
        $token = $user->createToken('test')->plainTextToken;

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'reset@example.com'], $this->headers())
            ->assertOk()
            ->assertJsonPath('message', 'If the email exists, a reset code has been sent');

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'missing@example.com'], $this->headers())
            ->assertOk();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'reset@example.com', 'code' => '000000', 'password' => 'NewPassword1',
        ], $this->headers())->assertStatus(422);

        $this->postJson('/api/v1/auth/password/update', [
            'current_password' => 'wrong', 'new_password' => 'NewPassword1',
        ], $this->headers($token))->assertStatus(422);

        $this->postJson('/api/v1/auth/password/update', [
            'current_password' => 'secret-password', 'new_password' => 'NewPassword1',
        ], $this->headers($token))->assertOk();

        $this->postJson('/api/v1/auth/email-otp/verify', ['code' => '000000'], $this->headers($token))
            ->assertStatus(422)
            ->assertJson(['message' => 'Invalid or expired code']);

        $this->postJson('/api/v1/auth/email-otp/resend', [], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('message', 'Verification code sent');

        $this->postJson('/api/v1/auth/2fa/setup', [], $this->headers($token))
            ->assertStatus(422)
            ->assertJson(['message' => 'Please verify your email first']);

        $user->forceFill(['email_verified_at' => now()])->save();
        $this->app['auth']->forgetGuards();
        $setup = $this->postJson('/api/v1/auth/2fa/setup', [], $this->headers($token))->assertOk();
        $this->assertNotEmpty($setup->json('data.secret'));
        $this->assertStringStartsWith('otpauth://totp/', $setup->json('data.otpauth_url'));

        $this->postJson('/api/v1/auth/2fa/confirm', ['code' => '000000'], $this->headers($token))->assertStatus(422);
    }

    public function test_profile_update_and_notification_settings(): void
    {
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $this->putJson('/api/v1/profile', ['name' => 'Renamed', 'email' => $user->email, 'phone' => '+123400'], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('message', 'Profile updated successfully')
            ->assertJsonPath('data.user.name', 'Renamed')
            ->assertJsonPath('data.user.phone', '+123400');

        $this->getJson('/api/v1/notification-settings', $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.new_episode', true);

        $this->putJson('/api/v1/notification-settings', ['continue_watching' => false], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.continue_watching', false)
            ->assertJsonPath('data.new_episode', true);
    }

    public function test_devices_registration_listing_push_token_and_logout_all(): void
    {
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $register = $this->postJson('/api/v1/device/register', [
            'device_uid' => 'device-abc',
            'platform' => 'android',
            'brand' => 'samsung',
            'model' => 'SM-G998U',
            'device_name' => 'Pixel',
            'os_version' => '15',
            'system_name' => 'Android',
            'app_version' => '1.0.5',
            'app_build' => '1',
            'is_physical_device' => true,
        ], $this->headers($token))->assertOk()->assertJsonPath('data.ok', true);
        $deviceId = $register->json('data.id');

        $this->postJson('/api/v1/device/push-token', [
            'fcm_token' => 'fcm-token-1', 'platform' => 'android', 'device_uid' => 'device-abc',
        ], $this->headers($token))->assertOk()->assertJsonPath('data.ok', true);
        $this->assertSame('fcm-token-1', $user->fresh()->fcm_token);

        $this->getJson('/api/v1/devices', $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.items.0.device_uid', 'device-abc')
            ->assertJsonPath('data.items.0.brand', 'samsung');

        $this->deleteJson('/api/v1/devices/'.$deviceId, [], $this->headers($token))->assertOk();
        $this->getJson('/api/v1/devices', $this->headers($token))->assertJsonPath('data.items', []);

        $other = $user->createToken('other')->plainTextToken;
        $this->postJson('/api/v1/devices/logout-all', [], $this->headers($token))->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me', $this->headers($other))->assertStatus(401);
        $this->getJson('/api/v1/auth/me', $this->headers($token))->assertOk();
    }

    public function test_inbox_listing_unread_read_and_delete(): void
    {
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        foreach (['Welcome', 'New episode'] as $index => $title) {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'type' => 'App\\Notifications\\AdminNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode(['title' => $title, 'body' => 'Body '.$index, 'action_url' => '/devices']),
                'read_at' => null,
                'created_at' => now()->subMinutes($index),
                'updated_at' => now()->subMinutes($index),
            ]);
        }

        $this->getJson('/api/v1/inbox/unread-count', $this->headers($token))->assertOk()->assertJsonPath('data.count', 2);

        $inbox = $this->getJson('/api/v1/inbox', $this->headers($token))->assertOk();
        $inbox->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.data.0.title', 'Welcome')
            ->assertJsonPath('data.data.0.action_url', '/devices');
        $firstId = $inbox->json('data.data.0.id');

        $this->postJson('/api/v1/inbox/'.$firstId.'/read', [], $this->headers($token))->assertOk();
        $this->getJson('/api/v1/inbox/unread-count', $this->headers($token))->assertJsonPath('data.count', 1);

        $this->postJson('/api/v1/inbox/read-all', [], $this->headers($token))->assertOk();
        $this->getJson('/api/v1/inbox/unread-count', $this->headers($token))->assertJsonPath('data.count', 0);

        $this->deleteJson('/api/v1/inbox/'.$firstId, [], $this->headers($token))->assertOk();
        $this->getJson('/api/v1/inbox', $this->headers($token))->assertJsonPath('data.total', 1);
    }

    public function test_support_tickets_flow(): void
    {
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $created = $this->postJson('/api/v1/support/tickets', ['subject' => 'Playback issue', 'message' => 'The video stalls.'], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.id', 1);
        $ticketId = $created->json('data.id');

        $this->getJson('/api/v1/support/tickets', $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.subject', 'Playback issue')
            ->assertJsonPath('data.data.0.status', 'open');

        $show = $this->getJson('/api/v1/support/tickets/'.$ticketId, $this->headers($token))->assertOk();
        $show->assertJsonPath('data.messages.0.sender', 'user')
            ->assertJsonPath('data.messages.0.body', 'The video stalls.')
            ->assertJsonPath('data.messages.1.sender', 'support');
        $this->assertStringContainsString('Thanks for contacting us', $show->json('data.messages.1.body'));

        $this->postJson('/api/v1/support/tickets/'.$ticketId.'/reply', ['message' => 'Still broken'], $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.ok', true);

        $this->getJson('/api/v1/support/tickets/'.$ticketId, $this->headers($token))
            ->assertJsonPath('data.messages.2.body', 'Still broken');

        $other = $this->makeUser();
        $otherToken = $other->createToken('test')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/support/tickets/'.$ticketId, $this->headers($otherToken))->assertStatus(404);
    }

    public function test_recommendations_and_episode_report(): void
    {
        $series = $this->makeSeries(['episodes' => 2]);
        $episode = $series->episodes()->first();
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $this->getJson('/api/v1/recommendations', $this->headers($token))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $series->id)
            ->assertJsonPath('data.items.0.watch.slug', $series->slug)
            ->assertJsonPath('data.items.0.watch.episode_number', 1);

        $this->postJson('/api/v1/episodes/'.$episode->id.'/report', ['reason' => 'Broken video', 'details' => 'Audio only'], $this->headers($token))
            ->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Report successfully submitted. Thank you for your feedback.')
            ->assertJsonPath('data.reason', 'Broken video')
            ->assertJsonPath('data.status', 'pending');

        $this->postJson('/api/v1/episodes/'.$episode->id.'/report', ['reason' => 'Again'], $this->headers($token))
            ->assertStatus(422);

        $this->postJson('/api/v1/episodes/'.$episode->id.'/report', [], $this->headers($token))->assertStatus(422);
    }
}
