<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CoinPackage;
use App\Models\Episode;
use App\Models\EpisodeUnlock;
use App\Models\Favorite;
use App\Models\MembershipPackage;
use App\Models\Referral;
use App\Models\RewardTask;
use App\Models\Series;
use App\Models\User;
use App\Services\AdMobSsvVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attributes = []): User
    {
        $user = new User();
        $user->name = $attributes['name'] ?? 'App Viewer';
        $user->username = $attributes['username'] ?? 'viewer_' . uniqid();
        $user->email = $attributes['email'] ?? 'viewer_' . uniqid() . '@example.com';
        $user->password = $attributes['password'] ?? 'secret-password';
        $user->uid = $attributes['uid'] ?? 'DR-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
        $user->role = 'user';
        $user->status = 'active';
        $user->coins = $attributes['coins'] ?? 100;
        $user->referral_code = $attributes['referral_code'] ?? $user->uid;
        $user->vip_expires_at = $attributes['vip_expires_at'] ?? null;
        $user->is_banned = $attributes['is_banned'] ?? false;
        $user->save();

        return $user;
    }

    private function makeSeries(array $attributes = []): Series
    {
        $slug = $attributes['slug'] ?? 'series-' . uniqid();
        $series = new Series();
        $series->title = $attributes['title'] ?? 'Test Series';
        $series->slug = $slug;
        $series->synopsis = $attributes['synopsis'] ?? 'A test synopsis.';
        $series->is_premium = $attributes['is_premium'] ?? false;
        $series->is_featured = $attributes['is_featured'] ?? false;
        $series->status = 'active';
        $series->content_rating = 'all';
        $series->free_episodes = $attributes['free_episodes'] ?? 1;
        $series->views = $attributes['views'] ?? 0;
        $series->likes = $attributes['likes'] ?? 0;
        $series->episode_price = $attributes['episode_price'] ?? 20;
        $series->save();

        $count = $attributes['episodes'] ?? 3;
        for ($i = 1; $i <= $count; $i++) {
            $episode = new Episode();
            $episode->series_id = $series->id;
            $episode->number = $i;
            $episode->title = 'Episode ' . $i;
            $episode->video_path = $slug . '/episode-' . $i . '.mp4';
            $episode->source_type = 'upload';
            $episode->is_active = true;
            $episode->save();
        }

        return $series->fresh();
    }

    public function test_app_config_exposes_mobile_settings_per_platform(): void
    {
        setting_put('app_name', 'ViralStories AI');
        setting_put('android_version_code', '7');
        setting_put('android_force_update', '1');
        setting_put('admob_status_android', 'enabled');
        setting_put('admob_banner_id_android', 'ca-app-pub-banner');

        $this->getJson('/api/v1/app/config?platform=android')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.app.name', 'ViralStories AI')
            ->assertJsonPath('data.update.platform', 'android')
            ->assertJsonPath('data.update.version_code', '7')
            ->assertJsonPath('data.update.force_update', true)
            ->assertJsonPath('data.ads.admob_status', true)
            ->assertJsonPath('data.ads.admob_banner_id', 'ca-app-pub-banner');

        $this->getJson('/api/v1/app/config?platform=ios')
            ->assertOk()
            ->assertJsonPath('data.update.platform', 'ios')
            ->assertJsonPath('data.update.version_code', '1.0.0');
    }

    public function test_categories_endpoint_lists_only_active_categories_in_order(): void
    {
        Category::create(['name' => 'Drama', 'slug' => 'drama', 'icon' => 'film', 'sort_order' => 1, 'is_active' => true]);
        Category::create(['name' => 'Hidden', 'slug' => 'hidden', 'icon' => 'eye-off', 'sort_order' => 0, 'is_active' => false]);
        Category::create(['name' => 'Romance', 'slug' => 'romance', 'icon' => 'heart', 'sort_order' => 2, 'is_active' => true]);

        $json = $this->getJson('/api/v1/categories')->assertOk()->json('data');

        $this->assertSame(['Drama', 'Romance'], array_column($json, 'name'));
    }

    public function test_series_index_supports_category_search_sort_and_pagination(): void
    {
        $drama = Category::create(['name' => 'Drama', 'slug' => 'drama', 'is_active' => true]);
        $comedy = Category::create(['name' => 'Comedy', 'slug' => 'comedy', 'is_active' => true]);
        $a = $this->makeSeries(['title' => 'Alpha Wolf', 'slug' => 'alpha-wolf', 'views' => 50]);
        $b = $this->makeSeries(['title' => 'Beta Bride', 'slug' => 'beta-bride', 'views' => 500]);
        $a->categories()->attach($drama->id);
        $b->categories()->attach($comedy->id);

        $this->getJson('/api/v1/series?category=drama')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'alpha-wolf');

        $this->getJson('/api/v1/series?search=Beta')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'beta-bride');

        $this->getJson('/api/v1/series?sort=views')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'beta-bride');

        $this->getJson('/api/v1/series?per_page=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_series_detail_marks_episodes_locked_and_hides_stream_urls(): void
    {
        $series = $this->makeSeries(['slug' => 'locked-series', 'is_premium' => true, 'free_episodes' => 1, 'episodes' => 3]);
        $viewer = $this->makeUser();
        $vip = $this->makeUser(['vip_expires_at' => now()->addDays(10)]);

        $guest = $this->getJson('/api/v1/series/locked-series')->assertOk()->json('data');
        $this->assertTrue($guest['episodes'][0]['is_locked'] === false);
        $this->assertStringContainsString('/video-stream?', $guest['episodes'][0]['video_url']);
        $this->assertTrue($guest['episodes'][1]['is_locked']);
        $this->assertSame('', $guest['episodes'][1]['video_url']);

        $token = $viewer->createToken('test')->plainTextToken;
        $userView = $this->withToken($token)->getJson('/api/v1/series/locked-series')->assertOk()->json('data');
        $this->assertTrue($userView['episodes'][1]['is_locked']);
        $this->assertFalse($userView['is_favorite']);

        EpisodeUnlock::create(['user_id' => $viewer->id, 'episode_id' => $series->episodes[1]->id, 'method' => 'coins', 'coins_spent' => 20]);
        $unlocked = $this->withToken($token)->getJson('/api/v1/series/locked-series')->assertOk()->json('data');
        $this->assertFalse($unlocked['episodes'][1]['is_locked']);
        $this->assertNotSame('', $unlocked['episodes'][1]['video_url']);
        $this->assertTrue($unlocked['episodes'][2]['is_locked']);

        $this->app['auth']->forgetGuards();
        $vipToken = $vip->createToken('test')->plainTextToken;
        $vipView = $this->withToken($vipToken)->getJson('/api/v1/series/locked-series')->assertOk()->json('data');
        foreach ($vipView['episodes'] as $episode) {
            $this->assertFalse($episode['is_locked']);
        }
    }

    public function test_home_endpoint_returns_sections_and_continue_watching(): void
    {
        $featured = $this->makeSeries(['title' => 'Featured Show', 'slug' => 'featured-show', 'is_featured' => true]);
        $this->makeSeries(['title' => 'Normal Show', 'slug' => 'normal-show']);
        $user = $this->makeUser();
        \App\Models\WatchHistory::create([
            'user_id' => $user->id, 'series_id' => $featured->id, 'episode_id' => $featured->episodes[0]->id,
            'progress_ms' => 12000, 'duration_ms' => 60000, 'watched_at' => now(),
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $home = $this->withToken($token)->getJson('/api/v1/home')->assertOk()->json('data');

        $this->assertSame('featured-show', $home['featured'][0]['slug']);
        $this->assertCount(2, $home['latest']);
        $this->assertCount(1, $home['continue_watching']);
        $this->assertSame(12000, $home['continue_watching'][0]['progress_ms']);
    }

    public function test_register_creates_account_with_welcome_and_referral_coins(): void
    {
        setting_put('welcome_bonus_coins', '10');
        setting_put('invite_invitee_coins', '30');
        setting_put('invite_inviter_coins', '50');
        $inviter = $this->makeUser(['coins' => 5, 'referral_code' => 'DR-INVITE']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New Viewer',
            'email' => 'new.viewer@example.com',
            'password' => 'secret-password',
            'referral_code' => 'DR-INVITE',
            'device_name' => 'Pixel 9',
        ])->assertOk()->assertJsonPath('status', true);

        $token = $response->json('token');
        $this->assertNotEmpty($token);

        $created = User::where('email', 'new.viewer@example.com')->firstOrFail();
        $this->assertSame(40, (int) $created->coins);
        $this->assertSame($inviter->id, (int) $created->referred_by);
        $this->assertSame(55, (int) $inviter->fresh()->coins);
        $this->assertSame(1, Referral::where('inviter_id', $inviter->id)->where('invitee_id', $created->id)->count());

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'new.viewer@example.com')
            ->assertJsonPath('user.coins', 40);
    }

    public function test_login_returns_token_and_rejects_bad_credentials_and_banned_users(): void
    {
        $user = $this->makeUser(['email' => 'viewer@example.com', 'password' => 'secret-password']);
        $banned = $this->makeUser(['email' => 'banned@example.com', 'password' => 'secret-password', 'is_banned' => true]);

        $this->postJson('/api/v1/auth/login', ['email' => 'viewer@example.com', 'password' => 'secret-password'])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'coins', 'vip']]);

        $this->postJson('/api/v1/auth/login', ['email' => 'viewer@example.com', 'password' => 'wrong-password'])
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        $this->postJson('/api/v1/auth/login', ['email' => 'banned@example.com', 'password' => 'secret-password'])
            ->assertStatus(403)
            ->assertJsonPath('status', false);
    }

    public function test_me_and_logout_revoke_the_bearer_token(): void
    {
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('user.id', $user->id);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk()->assertJsonPath('status', true);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_favorites_toggle_and_my_list(): void
    {
        $user = $this->makeUser();
        $series = $this->makeSeries(['slug' => 'my-fav']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/series/' . $series->id . '/favorite')
            ->assertOk()->assertJsonPath('is_favorite', true);
        $this->assertSame(1, Favorite::where('user_id', $user->id)->count());

        $this->withToken($token)->getJson('/api/v1/my-list')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'my-fav');

        $this->withToken($token)->postJson('/api/v1/series/' . $series->id . '/favorite')
            ->assertOk()->assertJsonPath('is_favorite', false);
        $this->withToken($token)->getJson('/api/v1/my-list')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_watch_progress_history_and_remove(): void
    {
        $user = $this->makeUser();
        $series = $this->makeSeries(['slug' => 'history-show']);
        $episode = $series->episodes[0];
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/episodes/' . $episode->id . '/start')->assertOk();
        $this->assertDatabaseHas('episode_starts', ['user_id' => $user->id, 'episode_id' => $episode->id]);

        $this->withToken($token)->postJson('/api/v1/episodes/' . $episode->id . '/progress', ['progress_ms' => 45000, 'duration_ms' => 90000])
            ->assertOk()->assertJsonPath('status', true);

        $history = $this->withToken($token)->getJson('/api/v1/history')->assertOk()->json('data');
        $this->assertCount(1, $history);
        $this->assertSame(45000, $history[0]['progress_ms']);
        $this->assertSame('history-show', $history[0]['series']['slug']);

        $this->withToken($token)->deleteJson('/api/v1/history/' . $series->id)->assertOk();
        $this->withToken($token)->getJson('/api/v1/history')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_episode_unlock_with_coins_ad_limit_and_insufficient_balance(): void
    {
        setting_put('daily_ad_unlock_limit', '1');
        $series = $this->makeSeries(['slug' => 'paid-show', 'is_premium' => true, 'free_episodes' => 0, 'episode_price' => 20, 'episodes' => 4]);
        $user = $this->makeUser(['coins' => 50]);
        $token = $user->createToken('test')->plainTextToken;

        $first = $this->withToken($token)->postJson('/api/v1/episodes/' . $series->episodes[0]->id . '/unlock', ['method' => 'coins'])
            ->assertOk()->assertJsonPath('status', true);
        $this->assertSame(30, $first->json('data.coins'));
        $this->assertNotSame('', $first->json('data.video_url'));
        $this->assertDatabaseHas('episode_unlocks', ['user_id' => $user->id, 'episode_id' => $series->episodes[0]->id, 'method' => 'coins', 'coins_spent' => 20]);

        $again = $this->withToken($token)->postJson('/api/v1/episodes/' . $series->episodes[0]->id . '/unlock', ['method' => 'coins'])->assertOk();
        $this->assertSame(30, $again->json('data.coins'));

        // Rewarded unlocks cannot be self-granted through the API.
        $this->withToken($token)->postJson('/api/v1/episodes/' . $series->episodes[1]->id . '/unlock', ['method' => 'ad'])
            ->assertStatus(422)->assertJsonPath('status', false);
        $this->assertDatabaseMissing('episode_unlocks', ['user_id' => $user->id, 'episode_id' => $series->episodes[1]->id]);

        $this->withToken($token)->postJson('/api/v1/episodes/' . $series->episodes[3]->id . '/unlock', ['method' => 'coins'])->assertOk();
        $this->assertSame(10, (int) $user->fresh()->coins);

        $this->app['auth']->forgetGuards();
        $broke = $this->makeUser(['coins' => 5]);
        $brokeToken = $broke->createToken('test')->plainTextToken;
        $brokeSeries = $this->makeSeries(['slug' => 'expensive-show', 'is_premium' => true, 'free_episodes' => 0, 'episode_price' => 20]);
        $this->withToken($brokeToken)->postJson('/api/v1/episodes/' . $brokeSeries->episodes[0]->id . '/unlock', ['method' => 'coins'])
            ->assertStatus(422)->assertJsonPath('status', false);
    }

    public function test_rewards_checkin_and_task_completion(): void
    {
        $user = $this->makeUser(['coins' => 0]);
        $token = $user->createToken('test')->plainTextToken;
        $task = RewardTask::create(['platform' => 'android', 'title' => 'Watch a trailer', 'type' => 'link', 'reward_coins' => 15, 'is_active' => true, 'sort_order' => 1]);

        $this->withToken($token)->getJson('/api/v1/rewards')
            ->assertOk()
            ->assertJsonPath('data.checked_in_today', false)
            ->assertJsonPath('data.tasks.0.title', 'Watch a trailer')
            ->assertJsonPath('data.tasks.0.completed_today', false);

        $this->withToken($token)->postJson('/api/v1/rewards/checkin')
            ->assertOk()->assertJsonPath('status', true);
        $this->withToken($token)->postJson('/api/v1/rewards/checkin')->assertStatus(422);

        $this->withToken($token)->postJson('/api/v1/rewards/tasks/' . $task->id . '/complete')
            ->assertOk()->assertJsonPath('data.coins', 15);
        $this->withToken($token)->postJson('/api/v1/rewards/tasks/' . $task->id . '/complete')->assertStatus(422);

        $this->assertSame(25, (int) $user->fresh()->coins);
    }

    public function test_notifications_list_read_and_device_registration(): void
    {
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;
        $notificationId = (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\DB::table('notifications')->insert([
            'id' => $notificationId, 'type' => 'App\\Notifications\\AdminNotification', 'notifiable_type' => User::class,
            'notifiable_id' => $user->id, 'data' => json_encode(['title' => 'Welcome', 'body' => 'Enjoy the shows']),
            'read_at' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->withToken($token)->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('data.0.title', 'Welcome')
            ->assertJsonPath('data.0.is_read', false);

        $this->withToken($token)->postJson('/api/v1/notifications/' . $notificationId . '/read')->assertOk()->assertJsonPath('unread_count', 0);

        $this->withToken($token)->postJson('/api/v1/devices', [
            'fcm_token' => 'fcm-token-123', 'platform' => 'android', 'device' => 'Pixel 9', 'app_version' => '1.0.0',
        ])->assertOk()->assertJsonPath('status', true);
        $this->assertSame('fcm-token-123', $user->fresh()->fcm_token);
        $this->assertDatabaseHas('user_devices', ['user_id' => $user->id, 'platform' => 'android']);
    }

    public function test_wallet_and_packages_endpoints(): void
    {
        $user = $this->makeUser(['coins' => 77]);
        $token = $user->createToken('test')->plainTextToken;
        CoinPackage::create(['code' => 'coins_100', 'name' => '100 Coins', 'coins' => 100, 'bonus_coins' => 10, 'price_amount' => 4.99, 'price_currency' => 'USD', 'is_active' => true, 'sort_order' => 1]);
        MembershipPackage::create(['code' => 'vip_month', 'name' => 'VIP Monthly', 'days' => 30, 'amount' => 9.99, 'currency' => 'USD', 'is_active' => true, 'sort_order' => 1]);

        $this->getJson('/api/v1/coin-packages')
            ->assertOk()
            ->assertJsonPath('data.0.coins', 100)
            ->assertJsonPath('data.0.total_coins', 110);

        $this->getJson('/api/v1/membership-packages')
            ->assertOk()
            ->assertJsonPath('data.0.days', 30)
            ->assertJsonPath('data.0.effective_amount', 9.99);

        $this->withToken($token)->getJson('/api/v1/wallet')
            ->assertOk()
            ->assertJsonPath('data.user.coins', 77)
            ->assertJsonPath('data.transactions', []);
    }

    public function test_checkout_creates_pending_transaction_and_store_verify_credits_coins(): void
    {
        $user = $this->makeUser(['coins' => 5]);
        $token = $user->createToken('test')->plainTextToken;
        $package = CoinPackage::create(['code' => 'coins_500', 'name' => '500 Coins', 'coins' => 500, 'bonus_coins' => 25, 'price_amount' => 9.99, 'price_currency' => 'USD', 'is_active' => true, 'sort_order' => 1]);

        $checkout = $this->withToken($token)->postJson('/api/v1/checkout', [
            'item_type' => 'coins', 'item_id' => $package->id, 'gateway' => 'google_play',
        ])->assertOk()->assertJsonPath('status', true);

        $transactionId = $checkout->json('data.transaction_id');
        $this->assertNotEmpty($transactionId);
        $this->assertSame('coins_500', $checkout->json('data.product_id'));
        $this->assertSame(9.99, $checkout->json('data.amount'));
        $this->assertSame(525, $checkout->json('data.coins'));
        $this->assertSame(url('/api/v1/payments/google-play/verify'), $checkout->json('data.verify_url'));
        $this->assertDatabaseHas('transactions', ['id' => $transactionId, 'user_id' => $user->id, 'status' => 'pending', 'gateway' => 'google_play']);

        $this->postJson('/api/v1/payments/google-play/verify', [
            'transaction_id' => $transactionId, 'purchase_token' => 'gp-token-abc',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('transactions', ['id' => $transactionId, 'status' => 'paid', 'provider_ref' => 'gp-token-abc']);
        $this->assertSame(530, (int) $user->fresh()->coins);

        $membership = MembershipPackage::create(['code' => 'vip_month', 'name' => 'VIP Monthly', 'days' => 30, 'amount' => 9.99, 'currency' => 'USD', 'is_active' => true, 'sort_order' => 1]);
        $webCheckout = $this->withToken($token)->postJson('/api/v1/checkout', [
            'item_type' => 'membership', 'item_id' => $membership->id, 'gateway' => 'paystack',
        ])->assertOk();
        $this->assertStringContainsString('/wallet/pay/', $webCheckout->json('data.payment_url'));
        $this->assertArrayNotHasKey('product_id', $webCheckout->json('data'));

        $this->withToken($token)->postJson('/api/v1/checkout', [
            'item_type' => 'coins', 'item_id' => 999, 'gateway' => 'app_store',
        ])->assertStatus(404);
    }

    public function test_rewarded_ad_unlock_is_granted_only_by_verified_ssv_callback(): void
    {
        setting_put('daily_ad_unlock_limit', '1');
        $series = $this->makeSeries(['slug' => 'ad-show', 'is_premium' => true, 'free_episodes' => 0, 'episodes' => 2]);
        $user = $this->makeUser(['coins' => 0]);
        $token = $user->createToken('test')->plainTextToken;
        $episode = $series->episodes[0];
        $second = $series->episodes[1];

        $query = http_build_query([
            'user_id' => $user->id,
            'custom_data' => json_encode(['episode_id' => $episode->id]),
            'signature' => 'c2lnbmF0dXJl',
            'key_id' => '3335741209',
        ]);

        $this->app->instance(AdMobSsvVerifier::class, new class extends AdMobSsvVerifier {
            public function verify(Request $request): bool
            {
                return false;
            }
        });
        $this->get('/api/v1/ads/admob/ssv?' . $query)->assertStatus(403);
        $this->assertDatabaseMissing('episode_unlocks', ['user_id' => $user->id, 'episode_id' => $episode->id]);

        $this->app->instance(AdMobSsvVerifier::class, new class extends AdMobSsvVerifier {
            public function verify(Request $request): bool
            {
                return true;
            }
        });
        $this->get('/api/v1/ads/admob/ssv?' . $query)->assertOk();
        $this->assertDatabaseHas('episode_unlocks', ['user_id' => $user->id, 'episode_id' => $episode->id, 'method' => 'ad', 'coins_spent' => 0]);

        $this->withToken($token)->getJson('/api/v1/episodes/' . $episode->id)->assertOk()->assertJsonPath('data.is_locked', false);

        // The daily ad unlock limit still applies to SSV grants.
        $secondQuery = http_build_query([
            'user_id' => $user->id,
            'custom_data' => json_encode(['episode_id' => $second->id]),
            'signature' => 'c2lnbmF0dXJl',
            'key_id' => '3335741209',
        ]);
        $this->get('/api/v1/ads/admob/ssv?' . $secondQuery)->assertOk();
        $this->assertDatabaseMissing('episode_unlocks', ['user_id' => $user->id, 'episode_id' => $second->id]);
    }

    public function test_ssv_verifier_rejects_requests_without_signature(): void
    {
        $this->get('/api/v1/ads/admob/ssv?user_id=1&custom_data=%7B%7D')->assertStatus(403);
    }

    public function test_app_config_exposes_push_settings_when_firebase_is_configured(): void
    {
        $this->getJson('/api/v1/app/config')->assertOk()->assertJsonPath('data.push.enabled', false);

        setting_put('firebase_web_api_key', 'AIza-test');
        setting_put('firebase_project_id', 'viralstories-prod');
        setting_put('firebase_web_app_id', '1:123:web:abc');
        setting_put('firebase_web_messaging_sender_id', '123456');

        $this->getJson('/api/v1/app/config')
            ->assertOk()
            ->assertJsonPath('data.push.enabled', true)
            ->assertJsonPath('data.push.firebase.apiKey', 'AIza-test')
            ->assertJsonPath('data.push.firebase.projectId', 'viralstories-prod')
            ->assertJsonPath('data.push.firebase.storageBucket', 'viralstories-prod.appspot.com');
    }

    public function test_store_receipts_are_verified_with_store_apis_when_configured(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($key);
        openssl_pkey_export($key, $privateKey);
        setting_put('google_play_service_account_json', json_encode([
            'client_email' => 'svc@viralstories.iam.gserviceaccount.com', 'private_key' => $privateKey,
        ]));
        setting_put('android_package_name', 'com.viralstoriesai.viralstories');
        setting_put('app_store_shared_secret', 'shared-secret');

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test']),
            'androidpublisher.googleapis.com/*' => Http::sequence()
                ->push(['purchaseState' => 0, 'purchaseType' => 0])
                ->push(['purchaseState' => 1]),
            'buy.itunes.apple.com/verifyReceipt' => Http::response(['status' => 21007]),
            'sandbox.itunes.apple.com/verifyReceipt' => Http::sequence()
                ->push(['status' => 0])
                ->push(['status' => 21002]),
        ]);

        $user = $this->makeUser(['coins' => 0]);
        $token = $user->createToken('test')->plainTextToken;
        $package = CoinPackage::create([
            'code' => 'coins_100', 'name' => '100 Coins', 'coins' => 100, 'bonus_coins' => 0,
            'price_amount' => 1.99, 'price_currency' => 'USD', 'is_active' => true, 'sort_order' => 1,
        ]);
        $checkout = fn (string $gateway) => $this->withToken($token)->postJson('/api/v1/checkout', [
            'item_type' => 'coins', 'item_id' => $package->id, 'gateway' => $gateway,
        ])->assertOk()->json('data.transaction_id');

        $validGoogle = $checkout('google_play');
        $this->postJson('/api/v1/payments/google-play/verify', [
            'transaction_id' => $validGoogle, 'purchase_token' => 'gp-valid',
        ])->assertOk();
        $this->assertDatabaseHas('transactions', ['id' => $validGoogle, 'status' => 'paid']);
        $this->assertSame(100, (int) $user->fresh()->coins);

        $cancelledGoogle = $checkout('google_play');
        $this->postJson('/api/v1/payments/google-play/verify', [
            'transaction_id' => $cancelledGoogle, 'purchase_token' => 'gp-cancelled',
        ])->assertStatus(422)->assertJsonPath('status', false);
        $this->assertDatabaseHas('transactions', ['id' => $cancelledGoogle, 'status' => 'pending']);
        $this->assertSame(100, (int) $user->fresh()->coins);

        $validApple = $checkout('app_store');
        $this->postJson('/api/v1/payments/app-store/verify', [
            'transaction_id' => $validApple, 'receipt' => base64_encode('receipt-1'),
        ])->assertOk();
        $this->assertDatabaseHas('transactions', ['id' => $validApple, 'status' => 'paid']);
        $this->assertSame(200, (int) $user->fresh()->coins);

        $invalidApple = $checkout('app_store');
        $this->postJson('/api/v1/payments/app-store/verify', [
            'transaction_id' => $invalidApple, 'receipt' => base64_encode('receipt-2'),
        ])->assertStatus(422);
        $this->assertDatabaseHas('transactions', ['id' => $invalidApple, 'status' => 'pending']);
        $this->assertSame(200, (int) $user->fresh()->coins);
    }
}
