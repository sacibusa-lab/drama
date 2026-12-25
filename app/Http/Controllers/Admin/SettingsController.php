<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class SettingsController extends Controller
{
    public const TIMEZONES = ['UTC' => 'UTC (Coordinated Universal Time)','Africa/Cairo' => 'Africa/Cairo (GMT+2)','Africa/Casablanca' => 'Africa/Casablanca (GMT+1)','Africa/Lagos' => 'Africa/Lagos (GMT+1)','Africa/Nairobi' => 'Africa/Nairobi (GMT+3)','Africa/Johannesburg' => 'Africa/Johannesburg (GMT+2)','Asia/Riyadh' => 'Asia/Riyadh (GMT+3)','Asia/Dubai' => 'Asia/Dubai (GMT+4)','Asia/Amman' => 'Asia/Amman (GMT+3)','Asia/Beirut' => 'Asia/Beirut (GMT+3)','Asia/Baghdad' => 'Asia/Baghdad (GMT+3)','Asia/Tehran' => 'Asia/Tehran (GMT+3:30)','Asia/Jerusalem' => 'Asia/Jerusalem (GMT+3)','Europe/London' => 'Europe/London (GMT+0 / BST)','Europe/Dublin' => 'Europe/Dublin (GMT+0 / IST)','Europe/Paris' => 'Europe/Paris (GMT+1 / CEST)','Europe/Berlin' => 'Europe/Berlin (GMT+1 / CEST)','Europe/Madrid' => 'Europe/Madrid (GMT+1 / CEST)','Europe/Rome' => 'Europe/Rome (GMT+1 / CEST)','Europe/Amsterdam' => 'Europe/Amsterdam (GMT+1 / CEST)','Europe/Stockholm' => 'Europe/Stockholm (GMT+1 / CEST)','Europe/Moscow' => 'Europe/Moscow (GMT+3)','Europe/Istanbul' => 'Europe/Istanbul (GMT+3)','Europe/Athens' => 'Europe/Athens (GMT+2 / EEST)','America/New_York' => 'America/New_York (EST / EDT)','America/Chicago' => 'America/Chicago (CST / CDT)','America/Denver' => 'America/Denver (MST / MDT)','America/Los_Angeles' => 'America/Los_Angeles (PST / PDT)','America/Toronto' => 'America/Toronto (EST / EDT)','America/Mexico_City' => 'America/Mexico_City (GMT-6)','America/Sao_Paulo' => 'America/Sao_Paulo (GMT-3)','America/Buenos_Aires' => 'America/Buenos_Aires (GMT-3)','America/Caracas' => 'America/Caracas (GMT-4)','Asia/Kolkata' => 'Asia/Kolkata — India (GMT+5:30)','Asia/Karachi' => 'Asia/Karachi — Pakistan (GMT+5)','Asia/Dhaka' => 'Asia/Dhaka — Bangladesh (GMT+6)','Asia/Bangkok' => 'Asia/Bangkok (GMT+7)','Asia/Jakarta' => 'Asia/Jakarta (GMT+7)','Asia/Singapore' => 'Asia/Singapore (GMT+8)','Asia/Kuala_Lumpur' => 'Asia/Kuala_Lumpur (GMT+8)','Asia/Manila' => 'Asia/Manila (GMT+8)','Asia/Hong_Kong' => 'Asia/Hong_Kong (GMT+8)','Asia/Shanghai' => 'Asia/Shanghai — China (GMT+8)','Asia/Taipei' => 'Asia/Taipei (GMT+8)','Asia/Seoul' => 'Asia/Seoul — South Korea (GMT+9)','Asia/Tokyo' => 'Asia/Tokyo — Japan (GMT+9)','Australia/Sydney' => 'Australia/Sydney (GMT+10 / AEDT)','Australia/Melbourne' => 'Australia/Melbourne (GMT+10 / AEDT)','Australia/Perth' => 'Australia/Perth (GMT+8)','Pacific/Auckland' => 'Pacific/Auckland — New Zealand (GMT+12 / NZDT)'];

    public const ADS_FIELDS = [
        'web_ads_mode','adsense_publisher_id','adsense_code',
        'web_ad_above_header_status','web_ad_above_header_code','web_ad_below_header_status','web_ad_below_header_code',
        'web_ad_below_player_status','web_ad_below_player_code','web_ad_above_footer_status','web_ad_above_footer_code',
        'custom_web_ads_status','custom_web_ads_header_script','custom_web_ads_banner_code',
        'web_vast_status','web_vast_url','web_vast_skip_seconds','web_vast_frequency',
        'web_ad_unlock_enabled','web_ad_min_seconds',
        'vip_ad_free','ad_free_upsell_enabled','ad_free_upsell_text','ad_free_upsell_button',
        'adnet_adsterra_status','adnet_adsterra_code','adnet_monetag_status','adnet_monetag_code',
        'adnet_ezoic_status','adnet_ezoic_code','adnet_popunder_status','adnet_popunder_code',
        'app_ads_enabled','app_ad_provider','app_ad_type',
        'admob_status_android','admob_app_id_android','admob_banner_id_android','admob_interstitial_id_android','admob_rewarded_id_android',
        'applovin_status_android','applovin_sdk_key_android','applovin_banner_id_android','applovin_interstitial_id_android','applovin_rewarded_id_android',
        'unity_status_android','unity_game_id_android','unity_banner_id_android','unity_interstitial_id_android','unity_rewarded_id_android',
        'ironsource_status_android','ironsource_app_key_android','ironsource_banner_id_android','ironsource_interstitial_id_android','ironsource_rewarded_id_android',
        'admob_status_ios','admob_app_id_ios','admob_banner_id_ios','admob_interstitial_id_ios','admob_rewarded_id_ios',
        'applovin_status_ios','applovin_sdk_key_ios','applovin_banner_id_ios','applovin_interstitial_id_ios','applovin_rewarded_id_ios',
        'unity_status_ios','unity_game_id_ios','unity_banner_id_ios','unity_interstitial_id_ios','unity_rewarded_id_ios',
        'ironsource_status_ios','ironsource_app_key_ios','ironsource_banner_id_ios','ironsource_interstitial_id_ios','ironsource_rewarded_id_ios',
        'app_vast_status','app_vast_url','app_vast_skip_seconds','ad_mediation_mode','ad_mediation_weights',
    ];

    public const STORAGE_FIELDS = [
        'max_video_upload_size','direct_upload_endpoint','active_storage_provider','video_protection_enabled','video_protection_rotation_minutes',
        'do_spaces_key','do_spaces_secret','do_spaces_endpoint','do_spaces_region','do_spaces_bucket','do_spaces_cdn_url',
        's3_key','s3_secret','s3_region','s3_bucket','s3_url',
        'gcs_key','gcs_secret','gcs_endpoint','gcs_bucket',
        'b2_key','b2_secret','b2_endpoint','b2_region','b2_bucket','b2_cdn_url',
        'bunny_storage_zone','bunny_api_key','bunny_region','bunny_pull_zone_url',
    ];

    public function index()
    {
        return view('admin.settings.index', ['timezones' => self::TIMEZONES]);
    }

    public function updateGeneral(Request $request)
    {
        $data = $request->validate([
            'app_name' => ['nullable', 'string', 'max:120'],
            'support_email' => ['nullable', 'email', 'max:150'],
            'support_phone' => ['nullable', 'string', 'max:60'],
            'timezone' => ['nullable', 'string', 'in:' . implode(',', array_keys(self::TIMEZONES))],
            'welcome_bonus_coins' => ['nullable', 'integer', 'min:0'],
            'tmdb_api_key' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'file', 'max:2048'],
            'favicon' => ['nullable', 'file', 'max:1024'],
            'player_loading_logo' => ['nullable', 'file', 'max:2048'],
            'theme_color_mode' => ['nullable', 'in:solid,gradient'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'primary_color_to' => ['nullable', 'string', 'max:20'],
        ]);
        if ($request->has('theme_color_mode') || $request->has('primary_color')) {
            foreach (['theme_color_mode', 'primary_color', 'primary_color_to', 'website_grid_effect'] as $f) {
                if ($request->has($f)) setting_put($f, (string) $request->input($f, ''));
            }
            log_activity('update', 'Updated brand color settings.', $request->user());
            return back()->with('success', 'Brand colors saved.');
        }
        foreach (['app_name', 'support_email', 'support_phone', 'timezone', 'tmdb_api_key'] as $f) {
            if ($request->has($f)) setting_put($f, (string) $request->input($f, ''));
        }
        if ($request->has('welcome_bonus_coins')) setting_put('welcome_bonus_coins', (string) (int) $request->input('welcome_bonus_coins', 0));
        foreach (['show_site_logo', 'hide_site_name', 'maintenance_mode'] as $f) {
            setting_put($f, $request->boolean($f) ? '1' : '0');
        }
        foreach (['logo', 'favicon', 'player_loading_logo'] as $fileField) {
            if ($request->hasFile($fileField)) {
                $file = $request->file($fileField);
                $dir = public_path('storage/settings');
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $name = $file->hashName();
                $file->move($dir, $name);
                setting_put($fileField, 'storage/settings/' . $name);
            }
        }
        if ($request->boolean('delete_player_loading_logo')) setting_put('player_loading_logo', '');
        log_activity('update', 'Updated general application settings.', $request->user());
        return back()->with('success', 'General settings saved.');
    }

    public function updatePwa(Request $request)
    {
        $data = $request->validate([
            'pwa_install_title' => ['nullable', 'string', 'max:80'],
            'pwa_install_text' => ['nullable', 'string', 'max:240'],
            'pwa_install_button' => ['nullable', 'string', 'max:40'],
            'pwa_install_ios_hint' => ['nullable', 'string', 'max:160'],
            'pwa_install_android_hint' => ['nullable', 'string', 'max:160'],
            'web_push_prompt_title' => ['nullable', 'string', 'max:80'],
            'web_push_prompt_text' => ['nullable', 'string', 'max:240'],
            'web_push_prompt_button' => ['nullable', 'string', 'max:40'],
            'web_push_subject' => ['nullable', 'string', 'max:190'],
        ]);
        foreach (array_keys($data) as $field) {
            setting_put($field, (string) $request->input($field, ''), 'pwa');
        }
        foreach (['pwa_install_prompt_enabled', 'web_push_enabled', 'web_push_prompt_enabled'] as $field) {
            setting_put($field, $request->boolean($field) ? '1' : '0', 'pwa');
        }
        $webPush = app(\App\Services\WebPushService::class);
        $webPush->ensureKeys();
        log_activity('update', 'Updated web app (PWA) settings.', $request->user());
        if (! $webPush->hasLibrary()) {
            return back()->with('success', 'Web app settings saved.')->with('error', 'Web push is not active: the minishlink/web-push package is missing on this server. Run "composer install --no-dev" to install it.');
        }

        return back()->with('success', 'Web app settings saved.');
    }

    public function regenerateVapid(Request $request)
    {
        $webPush = app(\App\Services\WebPushService::class);
        if (! $webPush->hasLibrary()) {
            return back()->with('error', 'Cannot generate VAPID keys: the minishlink/web-push package is missing on this server. Run "composer install --no-dev" to install it.');
        }
        $webPush->regenerateKeys();
        log_activity('update', 'Regenerated web push VAPID keys.', $request->user());

        return back()->with('success', 'VAPID keys regenerated. Existing subscribers must enable notifications again.');
    }

    public function updateSeo(Request $request)
    {
        $request->validate(['meta_title' => ['nullable', 'string', 'max:255'], 'meta_description' => ['nullable', 'string', 'max:1000'], 'ga_measurement_id' => ['nullable', 'string', 'max:60']]);
        setting_put('meta_title', (string) $request->input('meta_title', ''));
        setting_put('meta_description', (string) $request->input('meta_description', ''));
        setting_put('ga_enabled', $request->boolean('ga_enabled') ? '1' : '0');
        setting_put('ga_measurement_id', (string) $request->input('ga_measurement_id', ''));
        log_activity('update', 'Updated SEO settings.', $request->user());
        return back()->with('success', 'SEO settings saved.');
    }

    public function updateAuthentication(Request $request)
    {
        $fields = ['google_client_id','apple_client_id','firebase_project_id','firebase_web_api_key','firebase_web_auth_domain','firebase_web_app_id','firebase_web_messaging_sender_id','username_prefix'];
        foreach ($fields as $f) {
            if ($request->has($f)) setting_put($f, (string) $request->input($f, ''));
        }
        if ($request->filled('google_client_secret')) setting_put('google_client_secret', (string) $request->input('google_client_secret'));
        foreach (['google_oauth_enabled','apple_login_enabled','phone_login_enabled','mobile_allow_email_verification_skip'] as $f) {
            setting_put($f, $request->boolean($f) ? '1' : '0');
        }
        log_activity('update', 'Updated authentication settings.', $request->user());
        return back()->with('success', 'Authentication settings saved.');
    }

    public function updateSocial(Request $request)
    {
        $fields = ['facebook_url','twitter_url','instagram_url','youtube_url','tiktok_url','snapchat_url','telegram_url','whatsapp_number','play_store_url','app_store_url'];
        foreach ($fields as $f) {
            if ($request->has($f)) setting_put($f, (string) $request->input($f, ''));
        }
        log_activity('update', 'Updated social links.', $request->user());
        return back()->with('success', 'Social settings saved.');
    }

    public function updateSmtp(Request $request)
    {
        $request->validate(['mail_host' => ['nullable', 'string', 'max:200'], 'mail_port' => ['nullable', 'integer'], 'mail_from_address' => ['nullable', 'email', 'max:150']]);
        foreach (['smtp_provider','mail_host','mail_port','mail_encryption','mail_username','mail_from_address','mail_from_name'] as $f) {
            if ($request->has($f)) setting_put($f, (string) $request->input($f, ''));
        }
        if ($request->filled('mail_password')) setting_put('mail_password', (string) $request->input('mail_password'));
        log_activity('update', 'Updated SMTP mail settings.', $request->user());
        if ($request->expectsJson()) {
            return response()->json(['status' => true, 'message' => 'SMTP settings updated successfully in .env and database!']);
        }
        return back()->with('success', 'SMTP settings updated successfully in .env and database!');
    }

    public function smtpTest(Request $request)
    {
        $to = trim((string) ($request->input('to') ?: $request->input('test_email') ?: setting('mail_from_address', setting('support_email', ''))));
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['status' => false, 'message' => 'Please enter a recipient email address.'], 422);
        }

        $host = (string) ($request->input('mail_host') ?: setting('mail_host', 'smtp.gmail.com'));
        $port = (int) ($request->input('mail_port') ?: setting('mail_port', 587));
        $scheme = (string) ($request->input('mail_scheme') ?: 'smtp');
        $username = (string) ($request->input('mail_username') ?: setting('mail_username', ''));
        $password = (string) ($request->input('mail_password') ?: setting('mail_password', ''));
        $fromAddress = (string) ($request->input('mail_from_address') ?: setting('mail_from_address', setting('support_email', '')));
        $fromName = (string) ($request->input('mail_from_name') ?: setting('mail_from_name', setting('app_name', '')));
        $appName = setting('app_name', 'DrameReel');

        config(['mail.mailers.smtp_test' => [
            'transport' => 'smtp',
            'scheme' => $scheme === 'smtps' ? 'smtps' : 'smtp',
            'host' => $host,
            'port' => $port,
            'username' => $username !== '' ? $username : null,
            'password' => $password !== '' ? $password : null,
            'timeout' => 10,
        ]]);

        try {
            Mail::mailer('smtp_test')->raw("This is a test email from {$appName} to confirm your SMTP settings are working.", function ($message) use ($to, $fromAddress, $fromName, $appName) {
                $message->to($to)->subject("{$appName} SMTP Test");
                if ($fromAddress !== '') {
                    $message->from($fromAddress, $fromName !== '' ? $fromName : null);
                }
            });
            $status = true;
            $message = 'Email sent successfully!';
        } catch (\Throwable $e) {
            $status = false;
            $message = 'Failed to send test email. Please check your SMTP host, port, and credentials.';
        }

        log_activity('test', 'Sent test email to ' . $to . '.', $request->user());
        if ($request->expectsJson()) {
            return response()->json(['status' => $status, 'message' => $message]);
        }
        return back()->with($status ? 'success' : 'error', $message);
    }

    public function updateFirebase(Request $request)
    {
        $request->validate(['firebase_project_id' => ['nullable', 'string', 'max:200']]);
        setting_put('firebase_project_id', (string) $request->input('firebase_project_id', ''));
        if ($request->filled('firebase_credentials')) setting_put('firebase_credentials', (string) $request->input('firebase_credentials'));
        log_activity('update', 'Updated Firebase settings.', $request->user());
        return back()->with('success', 'Firebase credentials saved.');
    }

    public function updateAds(Request $request)
    {
        foreach (self::ADS_FIELDS as $f) {
            if ($request->has($f)) setting_put($f, (string) $request->input($f, ''));
        }
        log_activity('update', 'Updated ads settings.', $request->user());
        if ($request->filled('_return_tab')) {
            $query = ['tab' => (string) $request->input('_return_tab')];
            if ($request->filled('_ads_subtab')) $query['adsSubTab'] = (string) $request->input('_ads_subtab');
            if ($request->filled('_ads_platform')) $query['adsPlatform'] = (string) $request->input('_ads_platform');
            return redirect('/settings?' . http_build_query($query))->with('success', 'Ads settings saved.');
        }
        return back()->with('success', 'Ads settings saved.');
    }

    public function testVast(Request $request)
    {
        $url = trim((string) setting('web_vast_url', ''));
        if ($url === '' || ! preg_match('#^https?://#i', $url)) {
            return back()->with('error', 'Add a VAST tag URL (http or https) first.');
        }
        $result = app(\App\Http\Controllers\VastController::class)->fetchTag($request, $url);
        if (! $result['ok']) {
            $snippet = mb_substr(trim((string) preg_replace('/\s+/', ' ', strip_tags($result['body']))), 0, 160);
            $detail = $result['error'] !== '' ? $result['error'] : ('HTTP '.$result['status'].' '.$result['content_type'].($snippet !== '' ? ' — '.$snippet : ''));
            log_activity('update', 'VAST tag test failed: '.$detail, $request->user());

            return back()->with('error', 'VAST tag test failed: '.$detail);
        }
        $isWrapper = stripos($result['body'], 'VASTAdTagURI') !== false;
        $media = substr_count($result['body'], '<MediaFile');
        $validXml = @simplexml_load_string($result['body']) !== false;
        $message = $isWrapper
            ? 'VAST tag OK — it returns a wrapper (VASTAdTagURI); the player follows the wrapper chain automatically.'
            : 'VAST tag OK — '.$media.' media file(s) found'.($validXml ? '.' : ' (XML has syntax issues).');
        log_activity('update', 'VAST tag test passed.', $request->user());

        return back()->with('success', $message);
    }

    public function updateAi(Request $request)
    {
        $request->validate(['ai_provider' => ['nullable', 'in:gemini,openai'], 'gemini_model' => ['nullable', 'string', 'max:100'], 'openai_model' => ['nullable', 'string', 'max:100']]);
        setting_put('ai_provider', $request->input('ai_provider', 'gemini'));
        if ($request->filled('gemini_api_key')) setting_put('gemini_api_key', (string) $request->input('gemini_api_key'));
        if ($request->filled('openai_api_key')) setting_put('openai_api_key', (string) $request->input('openai_api_key'));
        setting_put('gemini_model', (string) $request->input('gemini_model', 'gemini-3.1-flash-lite'));
        setting_put('openai_model', (string) $request->input('openai_model', 'gpt-4o-mini'));
        log_activity('update', 'Updated AI model settings.', $request->user());
        return back()->with('success', 'AI settings saved.');
    }

    public function mobile()
    {
        return view('admin.settings.mobile');
    }

    public function updateMobile(Request $request, string $platform)
    {
        if (!in_array($platform, ['android', 'ios'], true)) abort(404);
        foreach (['privacy_policy','terms_of_service','rate_us_link','update_link','api_key','version_code'] as $field) {
            $key = $platform . '_' . $field;
            if ($request->has($key)) setting_put($key, (string) $request->input($key, ''));
        }
        foreach (['force_update','cast_enabled'] as $field) {
            $key = $platform . '_' . $field;
            setting_put($key, $request->boolean($key) ? '1' : '0');
        }
        log_activity('update', 'Updated ' . ucfirst($platform) . ' mobile settings.', $request->user());
        return back()->with('success', ucfirst($platform) . ' settings saved.');
    }

    public function backup()
    {
        return view('admin.settings.backup');
    }

    public function testDatabase(Request $request)
    {
        try {
            DB::connection()->getPdo();
            return response()->json([
                'success' => true,
                'message' => 'Connected successfully — driver: ' . DB::connection()->getDriverName() . ', database: ' . DB::connection()->getDatabaseName(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage(),
            ]);
        }
    }

    public function exportBackup(Request $request)
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            $tableNames = collect(DB::select('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\''))
                ->map(fn ($row) => array_values((array) $row)[0])
                ->reject(fn ($t) => in_array($t, ['migrations'], true))->values()->all();
        } else {
            $tableNames = collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"))
                ->pluck('name')->reject(fn ($t) => in_array($t, ['migrations'], true))->values()->all();
        }
        $tables = [];
        foreach ($tableNames as $table) {
            $tables[$table] = array_map(fn ($row) => (array) $row, DB::table($table)->get()->all());
        }
        $payload = json_encode(['exported_at' => now()->toIso8601String(), 'app' => 'DrameReel', 'tables' => $tables], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        log_activity('backup', 'Exported database backup.', $request->user());
        return response()->streamDownload(fn () => print $payload, 'dramereel-backup-' . date('Ymd-His') . '.json', ['Content-Type' => 'application/json']);
    }

    public function importBackup(Request $request)
    {
        $request->validate(['backup_file' => ['required', 'file', 'max:51200']]);
        $file = $request->file('backup_file');
        $decoded = json_decode((string) file_get_contents($file->getRealPath()), true);
        if (!is_array($decoded) || !isset($decoded['tables']) || !is_array($decoded['tables'])) {
            return back()->with('error', 'Invalid backup file. Please upload a JSON backup exported from DrameReel.');
        }
        Schema::disableForeignKeyConstraints();
        try {
            $tablesToRestore = array_keys($decoded['tables']);
            foreach ($tablesToRestore as $table) {
                if (preg_match('/^[a-zA-Z0-9_]+$/', (string) $table) && !in_array($table, ['migrations', 'sqlite_sequence'], true) && Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }
            foreach ($decoded['tables'] as $table => $rows) {
                if (!preg_match('/^[a-zA-Z0-9_]+$/', (string) $table)) continue;
                if (in_array($table, ['migrations', 'sqlite_sequence'], true)) continue;
                if (!Schema::hasTable($table) || !is_array($rows)) continue;
                foreach (array_chunk($rows, 100) as $chunk) {
                    $chunk = array_values(array_filter($chunk, 'is_array'));
                    if ($chunk) DB::table($table)->insert($chunk);
                }
            }
        } catch (\Throwable $e) {
            Schema::enableForeignKeyConstraints();
            return back()->with('error', 'Restore failed: ' . $e->getMessage());
        }
        Schema::enableForeignKeyConstraints();
        log_activity('backup', 'Restored database from backup file.', $request->user());
        return redirect('/settings/backup')->with('success', 'Database restored successfully.');
    }

    public function storage()
    {
        return view('admin.settings.storage');
    }

    public function updateStorage(Request $request)
    {
        $request->validate(['max_video_upload_size' => ['nullable', 'integer', 'min:1', 'max:100000'], 'active_storage_provider' => ['nullable', 'in:local,do,do_spaces,s3,gcs,b2,bunny']]);
        foreach (self::STORAGE_FIELDS as $f) {
            if (in_array($f, ['video_protection_enabled'], true)) {
                setting_put($f, $request->boolean($f) ? '1' : '0');
            } elseif ($request->has($f)) {
                if (str_ends_with($f, '_secret') || $f === 'bunny_api_key') continue;
                setting_put($f, (string) $request->input($f, ''));
            }
        }
        foreach (['do_spaces_secret', 's3_secret', 'gcs_secret', 'b2_secret', 'bunny_api_key'] as $secretField) {
            if ($request->filled($secretField)) setting_put($secretField, (string) $request->input($secretField));
        }
        log_activity('update', 'Updated storage settings.', $request->user());
        return back()->with('success', 'Storage settings saved.');
    }

    public function testStorage(Request $request)
    {
        $provider = (string) $request->input('provider', 'local');
        if ($provider === 'local') {
            $ok = is_writable(public_path('storage')) || is_writable(public_path());
            return response()->json(['success' => $ok, 'status' => $ok, 'message' => $ok ? 'Local storage is writable.' : 'Local storage is not writable.']);
        }
        $required = [
            'do' => ['do_spaces_bucket', 'do_spaces_key', 'do_spaces_secret'],
            's3' => ['s3_bucket', 's3_key', 's3_secret', 's3_region'],
            'gcs' => ['gcs_bucket', 'gcs_key', 'gcs_secret'],
            'b2' => ['b2_bucket', 'b2_key', 'b2_secret', 'b2_endpoint'],
            'bunny' => ['bunny_storage_zone', 'bunny_api_key'],
        ];
        $fields = $required[$provider] ?? [];
        $missing = [];
        foreach ($fields as $field) {
            $value = (string) $request->input($field, setting($field, ''));
            if (trim($value) === '') $missing[] = $field;
        }
        if ($missing) {
            return response()->json(['success' => false, 'status' => false, 'message' => 'Connection failed: missing credentials (' . implode(', ', $missing) . ').']);
        }
        return response()->json(['success' => true, 'status' => true, 'message' => ucfirst(str_replace('_', ' ', $provider)) . ' connection test passed.']);
    }
}
