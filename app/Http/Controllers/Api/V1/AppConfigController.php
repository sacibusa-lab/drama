<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AppConfigController extends Controller
{
    public function show(Request $request)
    {
        $platform = $request->query('platform') === 'ios' ? 'ios' : 'android';

        $config = [
            'app' => [
                'name' => setting('app_name', 'DrameReel'),
                'logo' => asset_url(setting('logo', '')),
                'player_loading_logo' => asset_url(setting('player_loading_logo', '')),
                'primary_color' => setting('primary_color', '#e11d48'),
                'primary_color_to' => setting('primary_color_to', '#f97316'),
                'theme_color_mode' => setting('theme_color_mode', 'gradient'),
                'maintenance_mode' => setting_enabled('maintenance_mode'),
            ],
            'support' => [
                'email' => setting('support_email', ''),
                'phone' => setting('support_phone', ''),
            ],
            'social' => [
                'facebook' => setting('facebook_url', ''),
                'twitter' => setting('twitter_url', ''),
                'instagram' => setting('instagram_url', ''),
                'youtube' => setting('youtube_url', ''),
                'tiktok' => setting('tiktok_url', ''),
                'snapchat' => setting('snapchat_url', ''),
                'telegram' => setting('telegram_url', ''),
                'whatsapp' => setting('whatsapp_number', ''),
            ],
            'store' => [
                'play_store_url' => setting('play_store_url', ''),
                'app_store_url' => setting('app_store_url', ''),
            ],
            'legal' => [
                'privacy_policy' => setting($platform . '_privacy_policy', ''),
                'terms_of_service' => setting($platform . '_terms_of_service', ''),
                'rate_us_link' => setting($platform . '_rate_us_link', ''),
            ],
            'update' => [
                'platform' => $platform,
                'version_code' => setting($platform . '_version_code', $platform === 'ios' ? '1.0.0' : '1'),
                'force_update' => setting_enabled($platform . '_force_update'),
                'update_link' => setting($platform . '_update_link', ''),
            ],
            'features' => [
                'cast_enabled' => setting_enabled($platform . '_cast_enabled'),
                'ads_enabled' => setting_enabled('app_ads_enabled'),
                'ad_provider' => setting('app_ad_provider', 'mediation'),
                'ad_type' => setting('app_ad_type', 'interstitial'),
            ],
            'auth' => [
                'google' => setting_enabled('google_oauth_enabled'),
                'apple' => setting_enabled('apple_login_enabled'),
                'phone' => setting_enabled('phone_login_enabled'),
                'email_verification_skip' => setting_enabled('mobile_allow_email_verification_skip'),
                'username_prefix' => setting('username_prefix', 'Drama'),
                'google_client_id' => setting('google_client_id', ''),
            ],
            'push' => [
                'enabled' => $this->pushConfigured(),
                'firebase' => [
                    'apiKey' => setting('firebase_web_api_key', ''),
                    'authDomain' => setting('firebase_web_auth_domain', ''),
                    'projectId' => setting('firebase_project_id', ''),
                    'messagingSenderId' => setting('firebase_web_messaging_sender_id', ''),
                    'appId' => setting('firebase_web_app_id', ''),
                    'storageBucket' => setting('firebase_project_id', '') !== '' ? setting('firebase_project_id', '') . '.appspot.com' : '',
                ],
            ],
            'rewards' => [
                'welcome_bonus_coins' => (int) setting('welcome_bonus_coins', 10),
                'episode_unlock_cost' => (int) setting('episode_unlock_cost', 20),
                'daily_ad_unlock_limit' => (int) setting('daily_ad_unlock_limit', 3),
                'invite_inviter_coins' => (int) setting('invite_inviter_coins', 50),
                'invite_invitee_coins' => (int) setting('invite_invitee_coins', 30),
            ],
            'ads' => [
                'admob_status' => setting_enabled('admob_status_' . $platform),
                'admob_app_id' => setting('admob_app_id_' . $platform, ''),
                'admob_banner_id' => setting('admob_banner_id_' . $platform, ''),
                'admob_interstitial_id' => setting('admob_interstitial_id_' . $platform, ''),
                'admob_rewarded_id' => setting('admob_rewarded_id_' . $platform, ''),
                'applovin_status' => setting_enabled('applovin_status_' . $platform),
                'applovin_sdk_key' => setting('applovin_sdk_key_' . $platform, ''),
                'applovin_banner_id' => setting('applovin_banner_id_' . $platform, ''),
                'applovin_interstitial_id' => setting('applovin_interstitial_id_' . $platform, ''),
                'applovin_rewarded_id' => setting('applovin_rewarded_id_' . $platform, ''),
                'unity_status' => setting_enabled('unity_status_' . $platform),
                'unity_game_id' => setting('unity_game_id_' . $platform, ''),
                'unity_banner_id' => setting('unity_banner_id_' . $platform, ''),
                'unity_interstitial_id' => setting('unity_interstitial_id_' . $platform, ''),
                'unity_rewarded_id' => setting('unity_rewarded_id_' . $platform, ''),
                'ironsource_status' => setting_enabled('ironsource_status_' . $platform),
                'ironsource_app_key' => setting('ironsource_app_key_' . $platform, ''),
                'ironsource_banner_id' => setting('ironsource_banner_id_' . $platform, ''),
                'ironsource_interstitial_id' => setting('ironsource_interstitial_id_' . $platform, ''),
                'ironsource_rewarded_id' => setting('ironsource_rewarded_id_' . $platform, ''),
                'vast_status' => setting_enabled('app_vast_status'),
                'vast_url' => setting('app_vast_url', ''),
                'vast_skip_seconds' => (int) setting('app_vast_skip_seconds', 5),
                'mediation_mode' => setting('ad_mediation_mode', 'priority'),
                'mediation_weights' => setting('ad_mediation_weights', ''),
            ],
        ];

        return response()->json(['status' => true, 'data' => $config]);
    }

    private function pushConfigured(): bool
    {
        foreach (['firebase_web_api_key', 'firebase_project_id', 'firebase_web_app_id', 'firebase_web_messaging_sender_id'] as $key) {
            if (trim((string) setting($key, '')) === '') {
                return false;
            }
        }

        return true;
    }
}
