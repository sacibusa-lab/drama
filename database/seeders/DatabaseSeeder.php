<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    private function data(string $file): array
    {
        return json_decode(file_get_contents(database_path('seeders/data/' . $file)), true) ?? [];
    }

    public function run(): void
    {
        $now = now();

        // Settings
        $settings = [
            'app_name' => 'DrameReel',
            'logo' => 'storage/settings/xGh6tHt7tDi4u4Qd54e5VVL3sSZcI2Md1uzstOeZ.svg',
            'favicon' => 'storage/settings/xGh6tHt7tDi4u4Qd54e5VVL3sSZcI2Md1uzstOeZ.svg',
            'player_loading_logo' => 'storage/settings/xGh6tHt7tDi4u4Qd54e5VVL3sSZcI2Md1uzstOeZ.svg',
            'show_site_logo' => '1',
            'hide_site_name' => '0',
            'support_email' => 'support@mail.com',
            'support_phone' => '+1 (800) 555-555',
            'timezone' => 'UTC',
            'currency' => 'USD',
            'welcome_bonus_coins' => '10',
            'tmdb_api_key' => '',
            'maintenance_mode' => '0',
            'theme_color_mode' => 'gradient',
            'primary_color' => '#e11d48',
            'primary_color_to' => '#f97316',
            'website_grid_effect' => '1',
            'meta_title' => 'DrameReel - Short Drama & Reels Management',
            'meta_description' => 'Enterprise admin dashboard for managing mobile drama reels app.',
            'ga_enabled' => '1',
            'ga_measurement_id' => '',
            'google_oauth_enabled' => '1',
            'google_client_id' => '',
            'google_client_secret' => '',
            'apple_login_enabled' => '0',
            'apple_client_id' => '',
            'phone_login_enabled' => '1',
            'firebase_project_id' => 'dramereel-3aed6',
            'firebase_web_api_key' => '',
            'firebase_web_auth_domain' => '',
            'firebase_web_app_id' => '',
            'firebase_web_messaging_sender_id' => '',
            'mobile_allow_email_verification_skip' => '1',
            'username_prefix' => 'Drama',
            'facebook_url' => 'https://facebook.com/dramereel',
            'twitter_url' => 'https://x.com/dramereel',
            'instagram_url' => 'https://instagram.com/dramereel',
            'youtube_url' => 'https://instagram.com/dramereel',
            'tiktok_url' => 'https://instagram.com/dramereel',
            'snapchat_url' => 'https://instagram.com/dramereel',
            'telegram_url' => 'https://instagram.com/dramereel',
            'whatsapp_number' => '+10000000000',
            'play_store_url' => 'https://play.google.com',
            'app_store_url' => 'https://www.apple.com',
            'smtp_provider' => 'custom',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => '587',
            'mail_encryption' => 'tls',
            'mail_username' => '',
            'mail_password' => '',
            'mail_from_address' => 'support@mail.com',
            'mail_from_name' => 'Laravel',
            'firebase_credentials' => '',
            'web_ads_mode' => 'disabled',
            'adsense_publisher_id' => '',
            'adsense_code' => '',
            'web_ad_above_header_status' => '0',
            'web_ad_above_header_code' => '',
            'web_ad_below_header_status' => '0',
            'web_ad_below_header_code' => '',
            'web_ad_below_player_status' => '0',
            'web_ad_below_player_code' => '',
            'web_ad_above_footer_status' => '0',
            'web_ad_above_footer_code' => '',
            'custom_web_ads_status' => '0',
            'custom_web_ads_header_script' => '',
            'custom_web_ads_banner_code' => '',
            'web_vast_status' => '1',
            'web_vast_url' => 'https://pubads.g.doubleclick.net/gampad/ads?iu=/21775744923/external/single_preroll_skippable&sz=640x480&ciu_szs=300x250%2C728x90&gdfp_req=1&output=vast&unviewed_position_start=1&env=vp&correlator=',
            'web_vast_skip_seconds' => '5',
            'web_vast_frequency' => '2',
            'app_ads_enabled' => '1',
            'app_ad_provider' => 'mediation',
            'app_ad_type' => 'interstitial',
            'admob_status_android' => '0',
            'admob_app_id_android' => '',
            'admob_banner_id_android' => 'ca-app-pub-3940256099942544/9214589741',
            'admob_interstitial_id_android' => 'ca-app-pub-3940256099942544/1033173712',
            'admob_rewarded_id_android' => 'ca-app-pub-3940256099942544/5224354917',
            'applovin_status_android' => '0', 'applovin_sdk_key_android' => '', 'applovin_banner_id_android' => '', 'applovin_interstitial_id_android' => '', 'applovin_rewarded_id_android' => '',
            'unity_status_android' => '0', 'unity_game_id_android' => '800112275', 'unity_banner_id_android' => 'Banner_Android', 'unity_interstitial_id_android' => 'Interstitial_Android', 'unity_rewarded_id_android' => 'Rewarded_Android',
            'ironsource_status_android' => '0', 'ironsource_app_key_android' => '', 'ironsource_banner_id_android' => '', 'ironsource_interstitial_id_android' => '', 'ironsource_rewarded_id_android' => '',
            'admob_status_ios' => '0', 'admob_app_id_ios' => '', 'admob_banner_id_ios' => '', 'admob_interstitial_id_ios' => '', 'admob_rewarded_id_ios' => '',
            'applovin_status_ios' => '0', 'applovin_sdk_key_ios' => '', 'applovin_banner_id_ios' => '', 'applovin_interstitial_id_ios' => '', 'applovin_rewarded_id_ios' => '',
            'unity_status_ios' => '0', 'unity_game_id_ios' => '', 'unity_banner_id_ios' => '', 'unity_interstitial_id_ios' => '', 'unity_rewarded_id_ios' => '',
            'ironsource_status_ios' => '0', 'ironsource_app_key_ios' => '', 'ironsource_banner_id_ios' => '', 'ironsource_interstitial_id_ios' => '', 'ironsource_rewarded_id_ios' => '',
            'app_vast_status' => '1',
            'app_vast_url' => 'https://pubads.g.doubleclick.net/gampad/ads?iu=/21775744923/external/single_preroll_skippable&sz=640x480&ciu_szs=300x250%2C728x90&gdfp_req=1&output=vast&unviewed_position_start=1&env=vp&correlator=',
            'app_vast_skip_seconds' => '5',
            'ad_mediation_mode' => 'priority',
            'ad_mediation_weights' => 'admob:25,applovin:25,unity:25,ironsource:25',
            'ai_provider' => 'gemini',
            'gemini_api_key' => '',
            'gemini_model' => 'gemini-3.1-flash-lite',
            'openai_api_key' => '',
            'openai_model' => 'gpt-4o-mini',
            'android_privacy_policy' => 'https://www.termsfeed.com/live/67c86c44-bf93-4bb9-b9c5-ef609197d288',
            'android_terms_of_service' => 'https://www.termsfeed.com/live/67c86c44-bf93-4bb9-b9c5-ef609197d288',
            'android_rate_us_link' => 'https://play.google.com',
            'android_force_update' => '1',
            'android_cast_enabled' => '1',
            'android_update_link' => '',
            'android_version_code' => '1',
            'android_api_base_url' => '',
            'android_api_key' => '',
            'ios_privacy_policy' => '',
            'ios_terms_of_service' => '',
            'ios_rate_us_link' => '',
            'ios_force_update' => '0',
            'ios_cast_enabled' => '1',
            'ios_update_link' => '',
            'ios_version_code' => '1.0.0',
            'ios_api_base_url' => '',
            'ios_api_key' => '',
            'store_currency' => 'USD',
            'coin_system_enabled' => '1',
            'episode_unlock_cost' => '20',
            'episode_unlock_method' => 'coins_ads',
            'episode_unlock_allow_vip' => '1',
            'daily_ad_unlock_limit' => '3',
            'ad_ssv_required' => '0',
            'web_ad_provider' => 'adsense',
            'web_ad_type' => 'rewarded_video',
            'rewards_enabled' => '1',
            'reward_day_1' => '10', 'reward_day_2' => '20', 'reward_day_3' => '30', 'reward_day_4' => '40',
            'reward_day_5' => '50', 'reward_day_6' => '60', 'reward_day_7' => '70',
            'invite_enabled' => '1',
            'invite_inviter_coins' => '50',
            'invite_invitee_coins' => '30',
            'invite_redeem_days' => '7',
            'invite_daily_cap' => '10',
            'smart_notif_new_episodes' => '1',
            'smart_notif_continue_watching' => '1',
            'smart_notif_vip_expiring' => '1',
            'activity_log_enabled' => '1',
            'storage_provider' => 'local',
            'max_video_upload_mb' => '512',
            'direct_upload_endpoint' => '',
            'video_protection_enabled' => '1',
            'link_rotation_minutes' => '15',
            'web_push_enabled' => '0',
        ];
        $adPlacements = [
            'global' => ['cooldown_seconds' => 60, 'max_per_day' => 20, 'new_user_grace_minutes' => 0],
            'placements' => [
                'home_banner' => ['enabled' => true, 'hide_for_vip' => true, 'network' => 'automatic'],
                'my_list_banner' => ['enabled' => true, 'hide_for_vip' => true, 'network' => 'automatic'],
                'search_banner' => ['enabled' => true, 'hide_for_vip' => true, 'network' => 'automatic'],
                'watch_preroll' => ['enabled' => true, 'hide_for_vip' => true, 'format' => 'vast', 'network' => 'automatic', 'every' => 1, 'start_after' => 0],
                'watch_between_episodes' => ['enabled' => true, 'hide_for_vip' => true, 'format' => 'interstitial', 'network' => 'automatic', 'every' => 3, 'start_after' => 2],
                'watch_exit' => ['enabled' => true, 'hide_for_vip' => true, 'network' => 'automatic', 'every' => 2, 'start_after' => 0],
                'reels_swipe' => ['enabled' => true, 'hide_for_vip' => true, 'network' => 'automatic', 'every' => 6, 'start_after' => 0],
                'unlock_episode' => ['enabled' => true, 'network' => 'automatic'],
                'rewards_task' => ['enabled' => true, 'network' => 'automatic'],
            ],
        ];
        $settings['ad_placements'] = json_encode($adPlacements);
        foreach ($settings as $k => $v) {
            DB::table('settings')->updateOrInsert(['key' => $k], ['value' => $v, 'group' => 'general', 'updated_at' => $now, 'created_at' => $now]);
        }

        // Roles
        $roles = [
            ['id' => 1, 'name' => 'Super Admin', 'slug' => 'super_admin', 'is_system' => 1, 'permissions' => json_encode(['view_users','create_users','edit_users','delete_users','manage_roles','manage_categories','manage_settings','manage_media','view_logs','manage_app','manage_payments','manage_series','manage_episodes','manage_users','view_support_tickets','reply_support_tickets'])],
            ['id' => 2, 'name' => 'Admin', 'slug' => 'admin', 'is_system' => 1, 'permissions' => json_encode(['view_users','create_users','edit_users','manage_categories','manage_media','view_logs','manage_app','manage_payments','manage_series','manage_episodes','view_support_tickets','reply_support_tickets'])],
            ['id' => 3, 'name' => 'Moderator', 'slug' => 'moderator', 'is_system' => 0, 'permissions' => json_encode(['view_support_tickets'])],
        ];
        foreach ($roles as $r) {
            $r['created_at'] = $now; $r['updated_at'] = $now;
            DB::table('roles')->updateOrInsert(['id' => $r['id']], $r);
        }

        // Users (exact 102 from reference)
        $users = $this->data('users.json');
        $userRowByUid = [];
        $special = [
            1 => ['email' => 'admin@smartappspro.online', 'password' => 'Admin@123456', 'role' => 'super_admin', 'role_id' => 1, 'name' => 'DrameReel', 'username' => 'superadmin', 'phone' => '+1234567890', 'vip' => '2027-01-07 22:35:00'],
            52 => ['email' => 'demo@smartappspro.online', 'password' => 'Demo@123456', 'role' => 'admin', 'role_id' => 2, 'name' => 'Demo Admin', 'username' => 'demo_admin', 'coins' => 10],
            54 => ['email' => 'user@smartappspro.online', 'password' => 'user@123456', 'role' => 'user', 'role_id' => null, 'name' => 'Demo User', 'username' => 'a', 'coins' => 39920, 'vip' => '2027-02-10 12:00:00'],
        ];
        $vipIds = [1 => '2027-01-07 22:35:00', 54 => '2027-02-10 12:00:00', 165 => '2027-01-15 12:00:00', 170 => '2027-03-01 12:00:00'];
        $pushTokens = $this->data('push_tokens.json');
        $rows = [];
        foreach ($users as $u) {
            $id = (int)$u['id'];
            $cells = $u['cells'];
            $role = $id === 1 ? 'super_admin' : ($id === 52 ? 'admin' : 'user');
            $sp = $special[$id] ?? [];
            $name = $u['name'];
            if ($id === 1) $name = 'DrameReel';
            if ($id === 52) $name = 'Demo Admin';
            if ($id === 54) $name = 'Demo User';
            $username = ltrim($u['username'] ?? '', '@');
            $coins = 0;
            if (isset($cells[4]) && preg_match('/^[\d,]+$/', trim($cells[4]))) $coins = (int)str_replace(',', '', trim($cells[4]));
            if ($id === 52) $coins = 10;
            if ($id === 54) $coins = 39920;
            if ($id === 1) $coins = 60220;
            $source = $cells[3] ?? 'Email Web';
            $provider = str_contains($source, 'Google') ? 'google' : 'email';
            $signup = str_contains($source, 'App') ? 'App' : 'Web';
            $joined = trim($u['joined'] ?? '');
            $date = Carbon::now();
            if (preg_match('/([A-Z][a-z]{2} \d{1,2}, \d{4})/', $joined, $m)) {
                try { $date = Carbon::createFromFormat('M d, Y', $m[1])->setTime(rand(8, 22), rand(0, 59)); } catch (\Throwable $e) {}
            }
            if ($id === 172) $date = Carbon::parse('2026-12-20 07:00:00');
            if ($id === 171) $date = Carbon::parse('2026-12-19 19:30:00');
            if ($id === 170 || $id === 169) $date = Carbon::parse('2026-12-17 14:00:00');
            if ($id === 168) $date = Carbon::parse('2026-12-15 11:00:00');
            if ($id === 1) $date = Carbon::parse('2026-07-30 16:07:40');
            if ($id === 52) $date = Carbon::parse('2026-08-11 12:00:00');
            if ($id === 54) $date = Carbon::parse('2026-08-12 10:00:00');
            $email = $sp['email'] ?? (Str::slug($name) . $id . '@mail.com');
            $rows[] = [
                'id' => $id,
                'uid' => $u['uid'] ?: 'DR-' . strtoupper(Str::random(6)),
                'name' => $name,
                'username' => $sp['username'] ?? $username,
                'email' => $email,
                'phone' => $sp['phone'] ?? null,
                'avatar' => null,
                'password' => Hash::make($sp['password'] ?? 'password'),
                'role' => $role,
                'role_id' => $sp['role_id'] ?? null,
                'coins' => $coins,
                'bonus_coins' => 0,
                'vip_expires_at' => $vipIds[$id] ?? null,
                'is_banned' => 0,
                'provider' => $provider,
                'provider_id' => null,
                'signup_source' => $signup,
                'referral_code' => $u['uid'] ?: 'DR-' . strtoupper(Str::random(6)),
                'referred_by' => null,
                'email_verified_at' => $date,
                'last_seen_at' => $now,
                'remember_token' => null,
                'fcm_token' => $pushTokens[(string)$id] ?? null,
                'created_at' => $date,
                'updated_at' => $date,
            ];
            $userRowByUid[$u['uid']] = $id;
        }
        foreach (array_chunk($rows, 50) as $chunk) DB::table('users')->insertOrIgnore($chunk);
        $userRowByUid['DR-ZDEF4C'] = 1;
        $userRowByUid['DR-LICGOE'] = 52;
        $userRowByUid['DR-KHNTWD'] = 54;

        // Categories
        $cats = $this->data('categories.json');
        $catIdByName = [];
        foreach ($cats as $c) {
            $c['created_at'] = $now; $c['updated_at'] = $now;
            DB::table('categories')->updateOrInsert(['id' => $c['id']], $c);
            $catIdByName[$c['name']] = $c['id'];
        }

        // Series + episodes
        $seriesList = $this->data('series.json');
        $episodeSeed = [];
        $seriesIdBySlug = [];
        foreach ($seriesList as $i => $s) {
            $sid = (int)$s['id'];
            $seriesIdBySlug[$s['slug']] = $sid;
            $ts = Carbon::parse('2026-09-24 15:18:00')->addMinutes($sid);
            DB::table('series')->updateOrInsert(['id' => $sid], [
                'title' => $s['title'], 'slug' => $s['slug'], 'synopsis' => $s['synopsis'],
                'poster' => $s['poster'], 'featured_image' => $s['featured_image'], 'logo' => $s['logo'],
                'is_premium' => $s['is_premium'] ? 1 : 0, 'is_featured' => $s['is_featured'] ? 1 : 0, 'is_dubbed' => $s['is_dubbed'] ? 1 : 0,
                'status' => $s['status'], 'content_rating' => $s['content_rating'],
                'free_episodes' => $s['free_episodes'], 'views' => $s['views'], 'likes' => $s['likes'],
                'meta_title' => $s['meta_title'], 'meta_keywords' => $s['meta_keywords'], 'meta_description' => $s['meta_description'],
                'plot_tags' => json_encode($s['plot_tags']), 'languages' => json_encode($s['languages']),
                'created_at' => $ts, 'updated_at' => $ts,
            ]);
            foreach ($s['genres'] as $g) {
                if (isset($catIdByName[$g])) {
                    DB::table('category_series')->insertOrIgnore(['category_id' => $catIdByName[$g], 'series_id' => $sid]);
                }
            }
            for ($n = 1; $n <= $s['episode_count']; $n++) {
                $episodeSeed[] = [
                    'series_id' => $sid, 'number' => $n, 'title' => null,
                    'video_path' => 'media/5/episode_' . $n . '.mp4', 'video_url' => null, 'embed_code' => null,
                    'source_type' => 'upload', 'quality' => '1080p', 'is_active' => 1,
                    'created_at' => Carbon::parse('2026-09-24 15:18:00'), 'updated_at' => Carbon::parse('2026-09-24 15:18:00'),
                ];
            }
        }
        foreach (array_chunk($episodeSeed, 80) as $chunk) DB::table('episodes')->insertOrIgnore($chunk);

        // Coin & Membership packages
        foreach ($this->data('coin_packages.json') as $p) {
            $p['created_at'] = $now; $p['updated_at'] = $now;
            DB::table('coin_packages')->updateOrInsert(['id' => $p['id']], $p);
        }
        foreach ($this->data('membership_packages.json') as $p) {
            $p['created_at'] = $now; $p['updated_at'] = $now;
            DB::table('membership_packages')->updateOrInsert(['id' => $p['id']], $p);
        }

        // Orders / transactions
        $orders = $this->data('orders.json');
        $txRows = [];
        foreach ($orders as $o) {
            $uid = $userRowByUid[$o['uid']] ?? $userRowByUid['DR-KHNTWD'] ?? 54;
            $pkgName = preg_replace('/\s+(coins_\d+|vip_\d+_days)\s*$/', '', $o['package_name']);
            $isVip = str_starts_with($pkgName, 'Vip');
            $type = $isVip ? 'membership' : 'coins';
            $code = $isVip ? (preg_match('/vip_\d+_days/', $o['package_name'], $m) ? $m[0] : null) : (preg_match('/coins_\d+/', $o['package_name'], $m) ? $m[0] : null);
            $pkgId = null;
            if ($code) {
                $pkgId = $isVip ? (DB::table('membership_packages')->where('code', $code)->value('id')) : (DB::table('coin_packages')->where('code', $code)->value('id'));
            }
            $created = Carbon::parse($o['created_at']);
            $payload = null;
            if ($o['id'] === '01ma1zq05eqd3gr57mtstkcgpb') {
                $payload = json_encode(['status' => 'success', 'message' => 'Hosted Link', 'data' => ['link' => 'https://checkout-v2.dev-flutterwave.com/v3/hosted/pay/494dfefc945ff259992d']]);
            }
            $txRows[] = [
                'id' => $o['id'], 'user_id' => $uid, 'type' => $type, 'package_id' => $pkgId, 'package_name' => $pkgName,
                'coins' => $o['coins'], 'amount' => $o['amount'], 'currency' => $o['currency'], 'gateway' => $o['gateway'],
                'status' => $o['status'], 'provider_ref' => strtoupper($o['gateway']) . '-' . strtoupper($o['id']),
                'provider_order_id' => null, 'provider_payment_id' => null, 'payload' => $payload, 'admin_note' => null,
                'paid_at' => $o['status'] === 'paid' ? $created : null, 'created_at' => $created, 'updated_at' => $created,
            ];
        }
        foreach (array_chunk($txRows, 50) as $chunk) DB::table('transactions')->insertOrIgnore($chunk);

        // Reward tasks
        foreach ($this->data('reward_tasks.json') as $t) {
            $t['created_at'] = Carbon::parse('2026-08-12 18:55:13'); $t['updated_at'] = $t['created_at'];
            DB::table('reward_tasks')->updateOrInsert(['id' => $t['id']], $t);
        }

        // Static pages
        foreach ($this->data('static_pages.json') as $i => $p) {
            DB::table('static_pages')->updateOrInsert(['slug' => $p['slug']], [
                'title' => $p['title'], 'slug' => $p['slug'], 'content' => $p['content'],
                'show_in_footer' => 1, 'is_active' => 1,
                'created_at' => Carbon::parse('2026-07-30 00:00:00'), 'updated_at' => Carbon::parse('2026-07-30 00:00:00'),
            ]);
        }

        // Languages + translations
        foreach ($this->data('languages.json') as $l) {
            $l['created_at'] = $now; $l['updated_at'] = $now;
            DB::table('languages')->updateOrInsert(['id' => $l['id']], $l);
        }
        $tr = $this->data('translations.json');
        $trRows = [];
        foreach ($tr['values'] as $lid => $vals) {
            foreach ($vals as $key => $val) {
                $trRows[] = ['language_id' => (int)$lid, 'key' => $key, 'value' => $val, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        foreach (array_chunk($trRows, 500) as $chunk) DB::table('translations')->insertOrIgnore($chunk);

        // Demo user favorites / history / unlocks
        $favs = [11, 12, 17];
        foreach ($favs as $sid) DB::table('favorites')->insertOrIgnore(['user_id' => 54, 'series_id' => $sid, 'created_at' => $now, 'updated_at' => $now]);
        $hist = [
            ['slug' => 'beneath-the-hypnosis', 'ep' => 1, 'progress' => 69, 'days' => 2],
            ['slug' => 'shadow-reborn', 'ep' => 1, 'progress' => 8, 'days' => 2],
            ['slug' => 'life-story-rewrote', 'ep' => 7, 'progress' => 13, 'days' => 2],
            ['slug' => 'love-lies-latte', 'ep' => 4, 'progress' => 72, 'days' => 3],
            ['slug' => 'when-the-wolf-fell-in-love', 'ep' => 17, 'progress' => 7, 'days' => 7],
            ['slug' => 'lost-in-goodbyes', 'ep' => 19, 'progress' => 100, 'days' => 7],
            ['slug' => 'eclipse-of-souls', 'ep' => 1, 'progress' => 70, 'days' => 8],
            ['slug' => 'the-heiress-and-the-tailor-king', 'ep' => 9, 'progress' => 6, 'days' => 9],
            ['slug' => 'lunas-verdict-the-sacrificed-wolf-queen', 'ep' => 2, 'progress' => 45, 'days' => 21],
            ['slug' => 'when-we-meet-again', 'ep' => 2, 'progress' => 48, 'days' => 21],
        ];
        foreach ($hist as $h) {
            $sid = $seriesIdBySlug[$h['slug']] ?? null;
            if (!$sid) continue;
            $epId = DB::table('episodes')->where('series_id', $sid)->where('number', $h['ep'])->value('id');
            $dur = 180000;
            DB::table('watch_histories')->insertOrIgnore([
                'user_id' => 54, 'series_id' => $sid, 'episode_id' => $epId,
                'progress_ms' => (int)round($dur * $h['progress'] / 100), 'duration_ms' => $dur,
                'watched_at' => now()->subDays($h['days']), 'created_at' => now()->subDays($h['days']), 'updated_at' => now()->subDays($h['days']),
            ]);
        }
        // Coin unlocks for When the Wolf Fell in Love episodes 18..67
        $wolfId = $seriesIdBySlug['when-the-wolf-fell-in-love'] ?? 18;
        $unlockEps = DB::table('episodes')->where('series_id', $wolfId)->where('number', '>=', 18)->get();
        $unlockRows = [];
        foreach ($unlockEps as $e) {
            $unlockRows[] = ['user_id' => 54, 'episode_id' => $e->id, 'method' => 'coins', 'coins_spent' => 20, 'created_at' => Carbon::parse('2026-09-27 10:54:00'), 'updated_at' => Carbon::parse('2026-09-27 10:54:00')];
        }
        foreach (array_chunk($unlockRows, 50) as $chunk) DB::table('episode_unlocks')->insertOrIgnore($chunk);

        // Analytics demo dataset (favorites, viewers, in-range unlocks and episode starts)
        $analyticsUsers = [54, 172, 171, 170, 169, 168, 167, 166, 165, 72, 71, 70, 69, 68, 66, 65, 64];
        $favTargets = [9 => 2, 17 => 5, 12 => 5, 13 => 1, 14 => 5, 16 => 4, 18 => 4, 10 => 2, 11 => 4, 15 => 6];
        $otherUsers = array_values(array_filter($analyticsUsers, fn ($id) => $id !== 54));
        foreach ($favTargets as $sid => $target) {
            $existingUsers = DB::table('favorites')->where('series_id', $sid)->pluck('user_id')->all();
            $idx = 0;
            while (count($existingUsers) < $target && $idx < count($otherUsers) * 3) {
                $uid = $otherUsers[$idx % count($otherUsers)];
                if (!in_array($uid, $existingUsers, true) && DB::table('users')->where('id', $uid)->exists()) {
                    DB::table('favorites')->insertOrIgnore(['user_id' => $uid, 'series_id' => $sid, 'created_at' => now()->subDays(5), 'updated_at' => now()->subDays(5)]);
                    $existingUsers[] = $uid;
                }
                $idx++;
            }
        }
        $viewerSets = [
            9 => [54, 172, 171, 170, 169],
            17 => [54, 172, 171, 170, 169, 168, 167, 166, 165, 72, 71],
            12 => [54, 172, 171, 170],
            13 => [54, 70, 69],
            14 => [54, 168, 167, 70, 68],
            16 => [54, 172, 171, 166, 165, 69, 66, 65],
            18 => [54, 172, 170, 169, 72, 71, 68, 64],
            10 => [54, 70, 69, 68],
            11 => [54, 171, 169, 166, 69, 65],
            15 => [54, 168, 165, 72, 66],
        ];
        foreach ($viewerSets as $sid => $users) {
            $firstEp = DB::table('episodes')->where('series_id', $sid)->orderBy('number')->value('id');
            foreach ($users as $i => $uid) {
                if ($uid === 54) continue;
                if (!DB::table('users')->where('id', $uid)->exists()) continue;
                $watched = now()->subDays(($i % 20) + 1);
                DB::table('watch_histories')->insertOrIgnore([
                    'user_id' => $uid, 'series_id' => $sid, 'episode_id' => $firstEp,
                    'progress_ms' => 45000, 'duration_ms' => 180000,
                    'watched_at' => $watched, 'created_at' => $watched, 'updated_at' => $watched,
                ]);
            }
        }
        $analyticsUnlocks = [
            // [series_id, user_id, episode_number, method, days_ago]
            [9, 54, 1, 'coins', 20], [9, 54, 2, 'coins', 17], [9, 54, 3, 'coins', 14],
            [17, 54, 1, 'coins', 18], [17, 172, 2, 'coins', 11],
            [12, 172, 1, 'coins', 9], [13, 171, 1, 'coins', 8], [14, 170, 1, 'coins', 6],
            [16, 171, 1, 'coins', 5], [18, 171, 1, 'coins', 4],
            [9, 169, 1, 'ad', 19], [9, 168, 2, 'ad', 16], [9, 167, 3, 'ad', 12],
            [17, 168, 1, 'ad', 15], [17, 167, 1, 'ad', 10], [12, 171, 2, 'ad', 7], [13, 166, 1, 'ad', 3],
            [14, 169, 1, 'ad', 13], [14, 168, 1, 'ad', 9], [14, 167, 1, 'ad', 7], [14, 166, 1, 'ad', 5], [14, 165, 1, 'ad', 2],
            [11, 172, 1, 'ad', 17], [11, 171, 1, 'ad', 12], [11, 170, 1, 'ad', 8], [11, 169, 1, 'ad', 4],
            [15, 168, 1, 'ad', 6],
        ];
        foreach ($analyticsUnlocks as [$sid, $uid, $epNum, $method, $daysAgo]) {
            $epId = DB::table('episodes')->where('series_id', $sid)->where('number', $epNum)->value('id');
            if (!$epId || !DB::table('users')->where('id', $uid)->exists()) continue;
            $dt = now()->subDays($daysAgo)->setTime(12, 0, 0);
            DB::table('episode_unlocks')->insertOrIgnore([
                'user_id' => $uid, 'episode_id' => $epId, 'method' => $method,
                'coins_spent' => $method === 'coins' ? 20 : 0, 'created_at' => $dt, 'updated_at' => $dt,
            ]);
        }
        $startTargets = [9 => 7, 17 => 20, 12 => 9, 13 => 2, 14 => 16, 16 => 6, 18 => 17, 10 => 3, 11 => 7, 15 => 24];
        $startRows = [];
        foreach ($startTargets as $sid => $count) {
            $epIds = DB::table('episodes')->where('series_id', $sid)->orderBy('number')->pluck('id')->all();
            if (!$epIds) continue;
            for ($i = 0; $i < $count; $i++) {
                $dt = now()->subDays(($i % 28) + 1)->setTime(9 + ($i % 10), ($i * 7) % 60, 0);
                $startRows[] = [
                    'user_id' => $analyticsUsers[$i % count($analyticsUsers)],
                    'series_id' => $sid,
                    'episode_id' => $epIds[$i % count($epIds)],
                    'started_at' => $dt, 'created_at' => $dt, 'updated_at' => $dt,
                ];
            }
        }
        foreach (array_chunk($startRows, 60) as $chunk) DB::table('episode_starts')->insert($chunk);

        // Support tickets 2, 3, 5
        $pratiId = DB::table('users')->where('name', 'prati')->value('id') ?? 165;
        $tickets = [
            ['id' => 2, 'user_id' => 54, 'subject' => 'Hello Support Team,', 'status' => 'open', 'created_at' => '2026-08-13 02:40:00', 'msgs' => [
                ['user', 54, 'This is a test support ticket created to verify that the support ticket system is working correctly. No action is required.', '2026-08-13 02:40:00'],
                ['support', null, 'Thanks for contacting us.\nPlease describe your issue in detail and we will get back to you as soon as possible.', '2026-08-13 02:40:00'],
            ]],
            ['id' => 3, 'user_id' => $pratiId, 'subject' => 'support??123', 'status' => 'open', 'created_at' => '2026-09-17 12:09:00', 'msgs' => [
                ['user', $pratiId, 'hi', '2026-09-17 12:09:00'],
                ['support', null, 'Thanks for contacting us.\nPlease describe your issue in detail and we will get back to you as soon as possible.', '2026-09-17 12:09:00'],
            ]],
            ['id' => 5, 'user_id' => 54, 'subject' => 'f', 'status' => 'open', 'created_at' => '2026-10-22 20:49:00', 'msgs' => [
                ['user', 54, 't', '2026-10-22 20:49:00'],
                ['support', null, 'Obrigado por entrar em contato.\nDescreva seu problema em detalhes e responderemos o quanto antes.', '2026-10-22 20:49:00'],
            ]],
        ];
        foreach ($tickets as $t) {
            $dt = Carbon::parse($t['created_at']);
            DB::table('support_tickets')->updateOrInsert(['id' => $t['id']], ['user_id' => $t['user_id'], 'subject' => $t['subject'], 'status' => $t['status'], 'created_at' => $dt, 'updated_at' => $dt]);
            foreach ($t['msgs'] as $msg) {
                DB::table('support_ticket_messages')->insert(['support_ticket_id' => $t['id'], 'user_id' => $msg[1], 'sender_type' => $msg[0], 'body' => $msg[2], 'created_at' => Carbon::parse($msg[3]), 'updated_at' => Carbon::parse($msg[3])]);
            }
        }

        // Admin notifications (15; first 9 unread)
        $notifs = [
            ['New User Registration', 'New mobile user registered: sbhshs snhsh (DR-T6B1IL)', 'new_user', 3, false],
            ['New User Registration', 'New mobile user registered: Tata Chacha (DR-AMGLFW)', 'new_user', 3, false],
            ['New User Registration', 'New mobile user registered: vipex (DR-BDZZCS)', 'new_user', 7, false],
            ['New User Registration', 'New mobile user registered: QA Probe (DR-HFLCTK)', 'new_user', 7, false],
            ['New User Registration', 'New mobile user registered: RT (DR-ROK6WS)', 'new_user', 7, false],
            ['New User Registration', 'New mobile user registered: RT (DR-HS4H9X)', 'new_user', 7, false],
            ['New User Registration', 'New mobile user registered: RT (DR-2PGTNV)', 'new_user', 7, false],
            ['New User Registration', 'New mobile user registered: RT (DR-RGOT9T)', 'new_user', 7, false],
            ['New User Registration', 'New mobile user registered: RT (DR-H1FXVA)', 'new_user', 7, false],
            ['New User Registration', 'New mobile user registered: QA Enum (DR-E0QHW8)', 'new_user', 7, true],
            ['New Payment Received', 'Payment received for 50000 coins via stripe', 'payment', 14, true],
            ['New User Registration', 'New mobile user registered: th (DR-NN61N1)', 'new_user', 21, true],
            ['New User Registration', 'New mobile user registered: netshort (DR-R0VQTH)', 'new_user', 21, true],
            ['New User Registration', 'New mobile user registered: test (DR-P9SK52)', 'new_user', 21, true],
            ['New Payment Received', 'Payment received for 50000 coins via stripe', 'payment', 30, true],
        ];
        foreach ($notifs as $n) {
            $id = (string) Str::uuid();
            $dt = now()->subDays($n[3]);
            DB::table('notifications')->insert([
                'id' => $id, 'type' => 'App\\Notifications\\AdminNotification', 'notifiable_type' => 'App\\Models\\User', 'notifiable_id' => 1,
                'data' => json_encode(['title' => $n[0], 'body' => $n[1], 'kind' => $n[2]]),
                'read_at' => $n[4] ? $dt->copy()->addHour() : null, 'created_at' => $dt, 'updated_at' => $dt,
            ]);
        }

        // Activity logs
        $activity = [
            ['demo', 'login', 'User logged into admin dashboard.', 0],
            ['demo', 'login', 'User logged into admin dashboard.', 7],
            ['system', 'api_login', 'Mobile user logged in via Google: World History', 480],
            ['demo', 'login', 'User logged into admin dashboard.', 900],
            ['demo', 'login', 'User logged into admin dashboard.', 960],
            ['demo', 'login', 'User logged into admin dashboard.', 1440],
            ['system', 'api_login', 'Mobile user logged in via Google: Janvi Sinha', 1460],
            ['demo', 'login', 'User logged into admin dashboard.', 1600],
            ['demo', 'login', 'User logged into admin dashboard.', 1700],
            ['demo', 'login', 'User logged into admin dashboard.', 1800],
            ['demo', 'login', 'User logged into admin dashboard.', 1900],
            ['demo', 'login', 'User logged into admin dashboard.', 2000],
            ['demo', 'login', 'User logged into admin dashboard.', 2100],
            ['demo', 'login', 'User logged into admin dashboard.', 2200],
            ['demo', 'login', 'User logged into admin dashboard.', 2300],
            ['demo', 'login', 'User logged into admin dashboard.', 2400],
            ['user', 'logout', 'User logged out.', 2500],
            ['user', 'login', 'User logged into admin dashboard.', 2600],
            ['demo', 'login', 'User logged into admin dashboard.', 2800],
        ];
        foreach ($activity as $a) {
            $isDemo = $a[0] === 'demo';
            $isSystem = $a[0] === 'system';
            DB::table('activity_logs')->insert([
                'user_id' => $isDemo ? 52 : (!$isSystem ? 54 : null),
                'user_name' => $isSystem ? 'System / Guest' : ($isDemo ? 'Demo Admin' : 'Demo User'),
                'event' => $a[1], 'description' => $a[2], 'ip_address' => $isSystem ? '104.22.10.22' : '104.23.10.22',
                'user_agent' => $isSystem ? 'Dart/3.12 (dart:io)' : 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'created_at' => now()->subMinutes($a[3]), 'updated_at' => now()->subMinutes($a[3]),
            ]);
        }

        // Media folders
        DB::table('media_folders')->updateOrInsert(['id' => 5], ['name' => 'Drama Test', 'parent_id' => null, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('media_folders')->updateOrInsert(['id' => 6], ['name' => 'The Heiress and the Tailor King', 'parent_id' => null, 'created_at' => now(), 'updated_at' => now()]);

        // Devices
        DB::table('user_devices')->insert(['user_id' => 1, 'platform' => 'web', 'device' => 'Google Chrome Windows', 'name' => 'Google Chrome on Windows', 'app_version' => 'Web (1.0.5)', 'is_physical' => 0, 'last_seen_at' => now()->subDays(4), 'created_at' => now(), 'updated_at' => now()]);

        // Seed FCM dispatch history log entries matching the demo site
        if (\App\Models\PushNotification::count() === 0) {
            $pushSamples = [
                3 => ['2026-11-11 13:32:00', 'All Users'],
                2 => ['2026-09-24 15:23:00', 'All Users'],
                1 => ['2026-08-12 21:22:00', 'Mobile Only'],
            ];
            foreach ($pushSamples as $pushId => [$sentAt, $audience]) {
                DB::table('push_notifications')->insert([
                    'id' => $pushId,
                    'title' => '🎬 New Notification Test',
                    'body' => '✨ This is a test notification from DrameReel to make sure the notification system is working correctly. Enjoy the latest dramas and new episodes!',
                    'audience' => $audience,
                    'status' => 'Dispatched',
                    'sent_at' => Carbon::parse($sentAt),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        log_activity('seed', 'Database seeded with DrameReel demo data.', null);
    }
}
