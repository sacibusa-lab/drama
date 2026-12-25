<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Language;
use App\Models\Translation;
use Illuminate\Http\Request;

class BootstrapController extends ApiController
{
    public function appConfig(Request $request)
    {
        $platform = $this->platform($request);
        $value = fn (string $key, $default = null) => setting($platform.'_'.$key, setting($key, $default));
        $flag = fn (string $key, bool $default = false): bool => (bool) filter_var($value($key, $default ? '1' : '0'), FILTER_VALIDATE_BOOLEAN);

        $placements = json_decode((string) setting('ad_placements', ''), true);

        return $this->ok([
            'platform' => $platform,
            'general' => [
                'privacy_policy_link' => (string) $value('privacy_policy', ''),
                'terms_of_service_link' => (string) $value('terms_of_service', ''),
                'rate_us_link' => (string) $value('rate_us_link', ''),
                'force_update' => $flag('force_update'),
                'update_link' => (string) $value('update_link', ''),
                'version_code' => (string) $value('version_code', '1'),
                'cast_enabled' => $flag('cast_enabled', true),
            ],
            'ads' => [
                'enabled' => setting_bool('app_ads_enabled', true),
                'status' => setting_bool('app_ads_enabled', true) ? 'enabled' : 'disabled',
                'app_ads_enabled' => setting_bool('app_ads_enabled', true),
                'admob' => [
                    'status' => setting('admob_status_'.$platform, 'disabled') ?: 'disabled',
                    'app_id' => setting('admob_app_id_'.$platform) ?: null,
                    'banner_id' => setting('admob_banner_id_'.$platform) ?: null,
                    'interstitial_id' => setting('admob_interstitial_id_'.$platform) ?: null,
                    'rewarded_id' => setting('admob_rewarded_id_'.$platform) ?: null,
                ],
                'applovin' => [
                    'status' => setting('applovin_status_'.$platform, 'disabled') ?: 'disabled',
                    'sdk_key' => setting('applovin_sdk_key_'.$platform) ?: null,
                    'banner_id' => setting('applovin_banner_id_'.$platform) ?: null,
                    'interstitial_id' => setting('applovin_interstitial_id_'.$platform) ?: null,
                    'rewarded_id' => setting('applovin_rewarded_id_'.$platform) ?: null,
                ],
                'unity' => [
                    'status' => setting('unity_status_'.$platform, 'disabled') ?: 'disabled',
                    'game_id' => setting('unity_game_id_'.$platform) ?: null,
                    'banner_id' => setting('unity_banner_id_'.$platform) ?: null,
                    'interstitial_id' => setting('unity_interstitial_id_'.$platform) ?: null,
                    'rewarded_id' => setting('unity_rewarded_id_'.$platform) ?: null,
                ],
                'ironsource' => [
                    'status' => setting('ironsource_status_'.$platform, 'disabled') ?: 'disabled',
                    'app_key' => setting('ironsource_app_key_'.$platform) ?: null,
                    'banner_id' => setting('ironsource_banner_id_'.$platform) ?: null,
                    'interstitial_id' => setting('ironsource_interstitial_id_'.$platform) ?: null,
                    'rewarded_id' => setting('ironsource_rewarded_id_'.$platform) ?: null,
                ],
                'mediation' => [
                    'mode' => setting('ad_mediation_mode', 'priority'),
                    'weights' => (string) setting('ad_mediation_weights', ''),
                ],
                'placements' => is_array($placements) ? $placements : (object) [],
                'vast' => [
                    'status' => setting_bool('app_vast_status', true) ? 'enabled' : 'disabled',
                    'enabled' => setting_bool('app_vast_status', true),
                    'url' => (string) setting('app_vast_url', ''),
                    'skip_seconds' => (int) setting('app_vast_skip_seconds', 5),
                    'frequency' => (int) setting('app_vast_frequency', 1),
                ],
            ],
            'monetization' => [
                'app_ads_enabled' => setting_bool('app_ads_enabled', true),
                'app_ad_provider' => setting('app_ad_provider', 'mediation'),
                'app_ad_type' => setting('app_ad_type', 'interstitial'),
                'web_ad_provider' => setting('web_ad_provider', 'adsense'),
                'web_ad_type' => setting('web_ad_type', 'rewarded'),
            ],
        ]);
    }

    public function settings()
    {
        $platforms = ['android', 'ios'];
        $perPlatformSettings = fn (string $key, $default = null) => setting($key.'_android', setting($key.'_ios', $default));

        $ads = [
            'enabled' => setting_bool('app_ads_enabled', true) || setting_bool('web_ads_mode', false),
            'app_ads_enabled' => setting_bool('app_ads_enabled', true),
            'app_ad_provider' => setting('app_ad_provider', 'mediation'),
            'adsense' => [
                'status' => setting('web_ads_mode', 'disabled') ?: 'disabled',
                'publisher_id' => setting('adsense_publisher_id') ?: null,
                'adsense_code' => (string) setting('adsense_code', ''),
                'banner_id' => null,
                'interstitial_id' => null,
            ],
            'custom_web' => [
                'status' => setting_bool('custom_web_ads_status', false),
                'header_script' => setting('custom_web_ads_header_script') ?: null,
                'banner_code' => setting('custom_web_ads_banner_code') ?: null,
            ],
        ];

        foreach (['admob', 'applovin', 'unity', 'ironsource'] as $network) {
            $fields = match ($network) {
                'admob' => ['app_id', 'banner_id', 'interstitial_id', 'rewarded_id'],
                'applovin' => ['sdk_key', 'banner_id', 'interstitial_id', 'rewarded_id'],
                'unity' => ['game_id', 'banner_id', 'interstitial_id', 'rewarded_id'],
                'ironsource' => ['app_key', 'banner_id', 'interstitial_id', 'rewarded_id'],
            };
            $ads[$network] = [];
            foreach ($platforms as $platform) {
                $ads[$network]['status_'.$platform] = setting($network.'_status_'.$platform, 'disabled') ?: 'disabled';
            }
            foreach ($fields as $field) {
                foreach ($platforms as $platform) {
                    $ads[$network][$field.'_'.$platform] = setting($network.'_'.$field.'_'.$platform) ?: null;
                }
            }
        }

        $ads['mediation'] = [
            'mode' => setting('ad_mediation_mode', 'priority'),
            'weights' => (string) setting('ad_mediation_weights', ''),
            'mode_android' => setting('ad_mediation_mode_android', setting('ad_mediation_mode', 'priority')),
            'weights_android' => (string) setting('ad_mediation_weights_android', setting('ad_mediation_weights', '')),
            'mode_ios' => setting('ad_mediation_mode_ios', setting('ad_mediation_mode', 'priority')),
            'weights_ios' => (string) setting('ad_mediation_weights_ios', setting('ad_mediation_weights', '')),
        ];

        $ads['vast'] = [
            'web_status' => setting_bool('web_vast_status', true) ? 'enabled' : 'disabled',
            'web_url' => (string) setting('web_vast_url', ''),
            'web_skip_seconds' => (int) setting('web_vast_skip_seconds', 5),
            'web_frequency' => (int) setting('web_vast_frequency', 1),
            'app_status' => setting_bool('app_vast_status', true) ? 'enabled' : 'disabled',
            'app_enabled' => setting_bool('app_vast_status', true),
            'app_url' => (string) setting('app_vast_url', ''),
            'app_skip_seconds' => (int) setting('app_vast_skip_seconds', 5),
            'app_frequency' => (int) setting('app_vast_frequency', 1),
        ];

        return $this->ok([
            'app_name' => (string) setting('app_name', config('app.name')),
            'primary_color' => (string) setting('primary_color', '#e11d48'),
            'primary_color_to' => (string) setting('primary_color_to', '#f97316'),
            'is_gradient' => setting('theme_color_mode', 'gradient') !== 'solid',
            'support_email' => (string) setting('support_email', ''),
            'support_phone' => (string) setting('support_phone', ''),
            'maintenance_mode' => setting_bool('maintenance_mode', false),
            'referral_enabled' => setting_bool('invite_enabled', true),
            'auth' => [
                'allow_email_verification_skip' => setting_bool('mobile_allow_email_verification_skip', true),
                'google_login_enabled' => setting_bool('google_oauth_enabled', true),
                'google_client_id' => (string) setting('google_client_id', ''),
                'apple_login_enabled' => setting_bool('apple_login_enabled', false),
                'apple_client_id' => (string) setting('apple_client_id', ''),
                'phone_login_enabled' => setting_bool('phone_login_enabled', false),
                'username_prefix' => (string) setting('username_prefix', 'Drama'),
            ],
            'monetization' => [
                'coin_system_enabled' => setting_bool('coin_system_enabled', true),
                'episode_unlock_cost' => (int) setting('episode_unlock_cost', 20),
                'store_currency' => (string) setting('store_currency', setting('currency', 'NGN')),
                'episode_unlock_method' => (string) setting('episode_unlock_method', 'coins_ads'),
                'episode_unlock_allow_vip' => setting_bool('episode_unlock_allow_vip', true),
                'daily_ad_unlock_limit' => (int) setting('daily_ad_unlock_limit', 3),
                'web_ad_provider' => setting('web_ad_provider', 'adsense'),
                'web_ad_type' => setting('web_ad_type', 'rewarded'),
                'app_ads_enabled' => setting_bool('app_ads_enabled', true),
                'app_ad_provider' => setting('app_ad_provider', 'mediation'),
                'app_ad_type' => setting('app_ad_type', 'interstitial'),
            ],
            'meta_title' => (string) setting('meta_title', ''),
            'social' => [
                'facebook' => (string) setting('facebook_url', ''),
                'twitter' => (string) setting('twitter_url', ''),
                'instagram' => (string) setting('instagram_url', ''),
                'youtube' => (string) setting('youtube_url', ''),
                'tiktok' => (string) setting('tiktok_url', ''),
                'snapchat' => (string) setting('snapchat_url', ''),
                'telegram' => (string) setting('telegram_url', ''),
                'whatsapp' => (string) setting('whatsapp_number', ''),
            ],
            'app_links' => [
                'google_play' => (string) setting('play_store_url', ''),
                'app_store' => (string) setting('app_store_url', ''),
            ],
            'legal' => [
                'privacy_policy' => (string) $perPlatformSettings('privacy_policy', ''),
                'terms_of_service' => (string) $perPlatformSettings('terms_of_service', ''),
                'cookie_policy' => (string) setting('cookie_policy', setting('web_terms_of_service', '')),
                'contact_us' => (string) setting('contact_us', setting('support_email', '')),
            ],
            'ads' => $ads,
        ]);
    }

    public function languages()
    {
        $languages = Language::where('is_active', true)->orderByDesc('is_default')->orderBy('id')->get();
        $default = $languages->firstWhere('is_default', true) ?? $languages->first();

        return $this->ok([
            'default' => $default?->code ?? 'en',
            'languages' => $languages->map(fn (Language $language) => [
                'name' => $language->name,
                'code' => $language->code,
                'flag' => self::flagEmoji($language->flag),
                'is_default' => (bool) $language->is_default,
            ])->values()->all(),
        ]);
    }

    public function translations(Request $request)
    {
        $code = trim((string) $request->query('lang', ''));
        $language = $code !== '' ? Language::where('code', $code)->first() : null;
        $language = $language ?: Language::where('is_default', true)->first() ?: Language::first();

        $translations = [];
        if ($language) {
            foreach (Translation::where('language_id', $language->id)->get(['key', 'value']) as $row) {
                $translations[$row->key] = ($row->value === null || $row->value === '') ? null : $row->value;
            }
        }

        return $this->ok([
            'lang' => $language?->code ?? 'en',
            'translations' => $translations,
        ]);
    }

    public static function flagEmoji(?string $flag): string
    {
        $flag = trim((string) $flag);
        if ($flag === '') {
            return '';
        }
        if (strlen($flag) === 2 && ctype_alpha($flag)) {
            $first = mb_chr(ord(strtoupper($flag[0])) - 65 + 0x1F1E6);
            $second = mb_chr(ord(strtoupper($flag[1])) - 65 + 0x1F1E6);
            return $first.$second;
        }
        return $flag;
    }
}
