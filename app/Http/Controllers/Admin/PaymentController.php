<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdBooking;
use App\Models\CoinPackage;
use App\Models\MembershipPackage;
use App\Models\RewardTask;
use App\Models\Transaction;
use App\Services\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public const CURRENCIES = ['USD' => 'USD ($) - US Dollar','EUR' => 'EUR (€) - Euro','GBP' => 'GBP (£) - British Pound','TRY' => 'TRY (₺) - Turkish Lira','CAD' => 'CAD (C$) - Canadian Dollar','AUD' => 'AUD (A$) - Australian Dollar','CHF' => 'CHF (Fr) - Swiss Franc','JPY' => 'JPY (¥) - Japanese Yen','CNY' => 'CNY (¥) - Chinese Yuan','INR' => 'INR (₹) - Indian Rupee','NGN' => 'NGN (₦) - Nigerian Naira','BRL' => 'BRL (R$) - Brazilian Real','MYR' => 'MYR (RM) - Malaysian Ringgit','IDR' => 'IDR (Rp) - Indonesian Rupiah','RUB' => 'RUB (₽) - Russian Ruble','KRW' => 'KRW (₩) - South Korean Won','SAR' => 'SAR (﷼) - Saudi Riyal','EGP' => 'EGP (E£) - Egyptian Pound','AED' => 'AED (AED) - UAE Dirham','KWD' => 'KWD (KWD) - Kuwaiti Dinar','QAR' => 'QAR (QAR) - Qatari Riyal','BHD' => 'BHD (BHD) - Bahraini Dinar','OMR' => 'OMR (OMR) - Omani Rial','JOD' => 'JOD (JOD) - Jordanian Dinar','IQD' => 'IQD (IQD) - Iraqi Dinar','MAD' => 'MAD (MAD) - Moroccan Dirham','DZD' => 'DZD (DZD) - Algerian Dinar','TND' => 'TND (TND) - Tunisian Dinar','LYD' => 'LYD (LYD) - Libyan Dinar','LBP' => 'LBP (LBP) - Lebanese Pound','YER' => 'YER (YER) - Yemeni Rial','SDG' => 'SDG (SDG) - Sudanese Pound','MRU' => 'MRU (MRU) - Mauritanian Ouguiya'];

    // ==================== Monetization settings ====================

    public function settings()
    {
        return view('admin.payments.settings', ['currencies' => self::CURRENCIES]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'store_currency' => ['required', 'string', 'in:' . implode(',', array_keys(self::CURRENCIES))],
            'episode_unlock_cost' => ['nullable', 'integer', 'min:0'],
            'episode_unlock_method' => ['nullable', 'in:coins,coins_ads'],
            'daily_ad_unlock_limit' => ['nullable', 'integer', 'min:0'],
            'web_ad_provider' => ['nullable', 'in:adsense,custom,none'],
            'web_ad_type' => ['nullable', 'in:rewarded,interstitial'],
        ]);
        setting_put('store_currency', $data['store_currency']);
        setting_put('currency', $data['store_currency']);
        setting_put('coin_system_enabled', $request->boolean('coin_system_enabled') ? '1' : '0');
        setting_put('episode_unlock_cost', (string) ($data['episode_unlock_cost'] ?? 20));
        setting_put('episode_unlock_method', $data['episode_unlock_method'] ?? 'coins_ads');
        setting_put('episode_unlock_allow_vip', $request->boolean('episode_unlock_allow_vip') ? '1' : '0');
        setting_put('daily_ad_unlock_limit', (string) ($data['daily_ad_unlock_limit'] ?? 3));
        setting_put('ad_ssv_required', $request->boolean('ad_ssv_required') ? '1' : '0');
        setting_put('web_ad_provider', $data['web_ad_provider'] ?? 'adsense');
        setting_put('web_ad_type', $data['web_ad_type'] ?? 'rewarded');
        log_activity('update', 'Updated monetization settings.', $request->user());
        return back()->with('success', 'Monetization settings saved.');
    }

    // ==================== Ad placements ====================

    public function adPlacements()
    {
        $config = json_decode((string) setting('ad_placements', ''), true);
        if (!is_array($config)) $config = $this->defaultAdPlacements();
        foreach ($config['placements'] ?? [] as $key => $item) {
            $config['placements'][$key]['network'] = $this->normalizeAdNetwork($item['network'] ?? null);
        }
        return view('admin.payments.ad-placements', compact('config'));
    }

    public function updateAdPlacements(Request $request)
    {
        $existing = json_decode((string) setting('ad_placements', ''), true);
        if (!is_array($existing)) $existing = $this->defaultAdPlacements();
        $global = $request->input('global', []);
        $placementsInput = $request->input('placements', []);
        $open = ['home_banner','my_list_banner','search_banner','unlock_episode','rewards_task'];
        $full = ['watch_preroll','watch_between_episodes','watch_exit','reels_swipe'];
        $config = [
            'global' => [
                'cooldown_seconds' => (int) ($global['cooldown_seconds'] ?? ($existing['global']['cooldown_seconds'] ?? 60)),
                'max_per_day' => (int) ($global['max_per_day'] ?? ($existing['global']['max_per_day'] ?? 20)),
                'new_user_grace_minutes' => (int) ($global['new_user_grace_minutes'] ?? ($existing['global']['new_user_grace_minutes'] ?? 0)),
            ],
            'placements' => [],
        ];
        foreach (array_merge($open, $full) as $key) {
            $in = $placementsInput[$key] ?? [];
            $prev = $existing['placements'][$key] ?? [];
            $item = ['enabled' => !empty($in['enabled'])];
            if ($key !== 'unlock_episode' && $key !== 'rewards_task') {
                $item['hide_for_vip'] = !empty($in['hide_for_vip']);
            }
            $network = $this->normalizeAdNetwork($in['network'] ?? ($prev['network'] ?? 'auto'));
            if (in_array($key, $full, true)) {
                $item['format'] = $in['format'] ?? ($prev['format'] ?? ($key === 'watch_preroll' ? 'vast' : 'interstitial'));
                $item['network'] = $network;
                $item['every'] = (int) ($in['every'] ?? ($prev['every'] ?? 1));
                $item['start_after'] = (int) ($in['start_after'] ?? ($prev['start_after'] ?? 0));
            } else {
                $item['network'] = $network;
            }
            $config['placements'][$key] = $item;
        }
        setting_put('ad_placements', json_encode($config));
        log_activity('update', 'Updated ad placements.', $request->user());
        return back()->with('success', 'Ad placements saved.');
    }

    private function defaultAdPlacements(): array
    {
        return [
            'global' => ['cooldown_seconds' => 60, 'max_per_day' => 20, 'new_user_grace_minutes' => 0],
            'placements' => [
                'home_banner' => ['enabled' => true, 'hide_for_vip' => true, 'network' => 'auto'],
                'my_list_banner' => ['enabled' => false, 'hide_for_vip' => true, 'network' => 'auto'],
                'search_banner' => ['enabled' => false, 'hide_for_vip' => true, 'network' => 'auto'],
                'watch_preroll' => ['enabled' => true, 'hide_for_vip' => true, 'format' => 'vast', 'network' => 'auto', 'every' => 1, 'start_after' => 0],
                'watch_between_episodes' => ['enabled' => false, 'hide_for_vip' => true, 'format' => 'interstitial', 'network' => 'auto', 'every' => 3, 'start_after' => 2],
                'watch_exit' => ['enabled' => true, 'hide_for_vip' => true, 'format' => 'interstitial', 'network' => 'auto', 'every' => 2, 'start_after' => 0],
                'reels_swipe' => ['enabled' => true, 'hide_for_vip' => true, 'format' => 'interstitial', 'network' => 'auto', 'every' => 6, 'start_after' => 0],
                'unlock_episode' => ['enabled' => true, 'network' => 'auto'],
                'rewards_task' => ['enabled' => true, 'network' => 'auto'],
            ],
        ];
    }

    private function normalizeAdNetwork(?string $network): string
    {
        return match ($network) {
            'automatic', null, '' => 'auto',
            'ironsource' => 'levelplay',
            default => $network,
        };
    }

    // ==================== Rewards ====================

    public function rewards(Request $request)
    {
        $config = $this->rewardsConfig();
        $tasks = RewardTask::orderBy('sort_order')->orderBy('id')->get()->groupBy('platform');
        return view('admin.payments.rewards', compact('config', 'tasks'));
    }

    private function rewardsConfig(): array
    {
        $saved = json_decode((string) setting('rewards_platforms', ''), true);
        $days = [];
        for ($i = 1; $i <= 7; $i++) $days[$i] = (int) setting('reward_day_' . $i, $i * 10);
        $defaults = [
            'web' => ['enabled' => (bool) setting('rewards_enabled', '1'), 'days' => $days],
            'android' => ['enabled' => true, 'days' => $days],
            'ios' => ['enabled' => true, 'days' => $days],
        ];
        if (is_array($saved)) {
            foreach ($defaults as $p => $cfg) {
                if (isset($saved[$p]) && is_array($saved[$p])) {
                    $defaults[$p]['enabled'] = (bool) ($saved[$p]['enabled'] ?? $cfg['enabled']);
                    if (isset($saved[$p]['days']) && is_array($saved[$p]['days'])) {
                        for ($i = 1; $i <= 7; $i++) $defaults[$p]['days'][$i] = (int) ($saved[$p]['days'][$i] ?? $defaults[$p]['days'][$i]);
                    }
                }
            }
        }
        return $defaults;
    }

    public function updateRewards(Request $request)
    {
        $data = $request->validate([
            'platform' => ['required', 'in:web,android,ios'],
            'day_1' => ['required', 'integer', 'min:0'], 'day_2' => ['required', 'integer', 'min:0'],
            'day_3' => ['required', 'integer', 'min:0'], 'day_4' => ['required', 'integer', 'min:0'],
            'day_5' => ['required', 'integer', 'min:0'], 'day_6' => ['required', 'integer', 'min:0'],
            'day_7' => ['required', 'integer', 'min:0'],
        ]);
        $config = $this->rewardsConfig();
        $platform = $data['platform'];
        $days = [];
        for ($i = 1; $i <= 7; $i++) $days[$i] = (int) $data['day_' . $i];
        $config[$platform] = ['enabled' => $request->boolean('enabled'), 'days' => $days];
        setting_put('rewards_platforms', json_encode($config));
        if ($platform === 'web') {
            setting_put('rewards_enabled', $request->boolean('enabled') ? '1' : '0');
            for ($i = 1; $i <= 7; $i++) setting_put('reward_day_' . $i, (string) $days[$i]);
        }
        log_activity('update', 'Updated ' . $platform . ' reward settings.', $request->user());
        return back()->with('success', 'Reward schedule updated.');
    }

    public function storeTask(Request $request)
    {
        $data = $this->validateTask($request);
        $data['is_active'] = $request->boolean('is_active');
        $task = RewardTask::create($data);
        log_activity('create', 'Created reward task ' . $task->title . '.', $request->user());
        return back()->with('success', 'Reward task created.');
    }

    public function updateTask(Request $request, RewardTask $task)
    {
        $data = $this->validateTask($request);
        $data['is_active'] = $request->boolean('is_active');
        $task->update($data);
        log_activity('update', 'Updated reward task ' . $task->title . '.', $request->user());
        return back()->with('success', 'Reward task updated.');
    }

    public function destroyTask(Request $request, RewardTask $task)
    {
        $title = $task->title;
        $task->delete();
        log_activity('delete', 'Deleted reward task ' . $title . '.', $request->user());
        return back()->with('success', 'Reward task deleted.');
    }

    private function validateTask(Request $request): array
    {
        return $request->validate([
            'platform' => ['required', 'in:web,android,ios'],
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:ad,link'],
            'reward_coins' => ['required', 'integer', 'min:0'],
            'target_url' => ['nullable', 'url', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]) + ['sort_order' => (int) $request->input('sort_order', 0)];
    }

    // ==================== Referrals ====================

    public function referrals()
    {
        $referrals = \App\Models\Referral::with(['inviter', 'invitee'])->orderByDesc('created_at')->get();
        $stats = [
            'total' => $referrals->count(),
            'last30' => $referrals->where('created_at', '>=', now()->subDays(30))->count(),
            'coins30' => (int) $referrals->where('created_at', '>=', now()->subDays(30))->sum(fn ($r) => $r->inviter_coins + $r->invitee_coins),
            'active_inviters' => $referrals->where('created_at', '>=', now()->subDays(30))->pluck('inviter_id')->unique()->count(),
        ];
        $topInviters = $referrals->groupBy('inviter_id')->map(fn ($group) => ['user' => $group->first()->inviter, 'count' => $group->count()])->sortByDesc('count')->take(5)->values();
        $latest = $referrals->take(10);
        return view('admin.payments.referrals', compact('stats', 'topInviters', 'latest'));
    }

    public function updateReferrals(Request $request)
    {
        $data = $request->validate([
            'inviter_coins' => ['required', 'integer', 'min:0'],
            'invitee_coins' => ['required', 'integer', 'min:0'],
            'redeem_days' => ['required', 'integer', 'min:0'],
            'daily_cap' => ['required', 'integer', 'min:0'],
        ]);
        setting_put('invite_enabled', $request->boolean('enabled') ? '1' : '0');
        setting_put('invite_inviter_coins', (string) $data['inviter_coins']);
        setting_put('invite_invitee_coins', (string) $data['invitee_coins']);
        setting_put('invite_redeem_days', (string) $data['redeem_days']);
        setting_put('invite_daily_cap', (string) $data['daily_cap']);
        log_activity('update', 'Updated invite friends settings.', $request->user());
        return back()->with('success', 'Referral settings saved.');
    }

    // ==================== Gateways ====================

    /** Credential fields posted from the gateway forms that are masked on the UI. */
    public const GATEWAY_SECRET_FIELDS = [
        'stripe' => ['stripe_secret_key', 'stripe_webhook_secret'],
        'paypal' => ['paypal_webhook_id', 'paypal_client_id', 'paypal_client_secret'],
        'flutterwave' => ['flutterwave_secret_key', 'flutterwave_webhook_hash'],
        'razorpay' => ['razorpay_key_id', 'razorpay_key_secret', 'razorpay_webhook_secret'],
        'paystack' => ['paystack_secret_key', 'paystack_public_key'],
        'google_play' => ['google_play_service_account_json_base64'],
        'app_store' => ['app_store_shared_secret'],
    ];

    /** Credential fields that must be present for a gateway to count as Active. */
    public const GATEWAY_REQUIRED_FIELDS = [
        'stripe' => ['stripe_secret_key', 'stripe_webhook_secret'],
        'paypal' => ['paypal_webhook_id', 'paypal_client_id', 'paypal_client_secret'],
        'flutterwave' => ['flutterwave_secret_key', 'flutterwave_webhook_hash'],
        'razorpay' => ['razorpay_key_id', 'razorpay_key_secret', 'razorpay_webhook_secret'],
        'paystack' => ['paystack_secret_key', 'paystack_public_key'],
        'google_play' => ['google_play_package_name', 'google_play_service_account_json_base64'],
        'app_store' => ['app_store_shared_secret'],
    ];

    public function gateways()
    {
        return view('admin.payments.gateways', [
            'gateways' => $this->gatewaysConfig(),
            'required' => self::GATEWAY_REQUIRED_FIELDS,
            'paystackCurrency' => [
                'supported' => PaystackService::merchantCurrencies(),
                'checked_at' => PaystackService::merchantCheckedAt(),
                'store' => PaystackService::storeCurrencies(),
                'mismatches' => PaystackService::currencyMismatches(),
                'labels' => PaystackService::CURRENCY_LABELS,
            ],
        ]);
    }

    public function checkPaystackCurrency(Request $request)
    {
        $result = PaystackService::detectMerchantCurrencies($request->input('paystack_secret_key'));
        if (! $result['status']) {
            return back()->with('error', $result['message']);
        }
        $accepted = implode(', ', $result['currencies']);
        log_activity('update', 'Checked Paystack merchant currency: '.$accepted.'.', $request->user());
        $mismatches = PaystackService::currencyMismatches();
        if ($mismatches !== []) {
            return back()->with('error', 'Your Paystack account charges in '.$accepted.', but the store is set to '.implode(', ', $mismatches).'. Switch it below to fix "Currency not supported by merchant".');
        }

        return back()->with('success', 'Paystack account charges in '.$accepted.' — matches your store currency.');
    }

    public function applyPaystackCurrency(Request $request)
    {
        $data = $request->validate(['currency' => ['required', 'string', 'max:3']]);
        $currency = strtoupper(trim($data['currency']));
        $supported = PaystackService::merchantCurrencies();
        if ($supported === []) {
            $supported = PaystackService::detectMerchantCurrencies()['currencies'];
        }
        if ($supported !== [] && ! in_array($currency, $supported, true)) {
            return back()->with('error', $currency.' is not supported by your Paystack account ('.implode(', ', $supported).').');
        }
        PaystackService::applyStoreCurrency($currency);
        log_activity('update', 'Switched store currency to '.$currency.' to match Paystack.', $request->user());

        return back()->with('success', 'Store currency, coin packages and VIP packages switched to '.$currency.'. Amounts were left unchanged.');
    }

    private function gatewaysConfig(): array
    {
        return payment_gateways_config();
    }

    public function updateGatewayEnv(Request $request)
    {
        $provider = $request->input('provider');
        $allowed = ['paystack', 'stripe', 'paypal', 'flutterwave', 'razorpay', 'google_play', 'app_store', 'deep_link'];
        if (!in_array($provider, $allowed, true)) return back()->with('error', 'Unknown payment provider.');
        $config = $this->gatewaysConfig();
        if ($provider === 'deep_link') {
            $scheme = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $request->input('deep_link_scheme', 'dramereel')) ?: 'dramareel';
            $config['deep_link'] = ['deep_link_scheme' => $scheme];
            setting_put('payment_gateways', json_encode($config));
            log_activity('update', 'Updated app deep link scheme.', $request->user());
            return back()->with('success', 'Deep link scheme saved.');
        }
        $fields = array_diff(array_keys($request->except(['_token', '_method', 'provider', 'enabled', 'platforms'])), []);
        $entry = $config[$provider] ?? ['enabled' => false, 'platforms' => []];
        $entry['enabled'] = $request->boolean('enabled');
        $platforms = array_values(array_intersect((array) $request->input('platforms', []), ['web', 'android', 'ios']));
        $entry['platforms'] = $platforms;
        foreach ($fields as $field) {
            if (!preg_match('/^[a-z0-9_]+$/i', $field)) continue;
            $value = $request->input($field);
            if (in_array($field, self::GATEWAY_SECRET_FIELDS[$provider] ?? [], true) && trim((string) $value) === '') {
                continue;
            }
            $entry[$field] = $value;
        }
        $previousSecret = (string) ($config[$provider]['paystack_secret_key'] ?? '');
        $config[$provider] = $entry;
        setting_put('payment_gateways', json_encode($config));
        if ($provider === 'paystack' && $previousSecret !== (string) ($entry['paystack_secret_key'] ?? '')) {
            setting_put('paystack_merchant_currencies', '');
            setting_put('paystack_merchant_checked_at', '');
        }
        log_activity('update', 'Updated ' . $provider . ' payment gateway settings.', $request->user());
        return back()->with('success', ucfirst(str_replace('_', ' ', $provider)) . ' gateway settings saved.');
    }

    // ==================== Sponsorships ====================

    public function sponsorships()
    {
        return view('admin.payments.sponsorships', [
            'bookings' => AdBooking::orderByDesc('id')->take(100)->get(),
            'packages' => sponsor_packages(),
            'intro' => setting('sponsor_page_intro', 'Reach a young, binge-watching drama audience. Pick a placement, pay online and your ad goes live within 24 hours.'),
        ]);
    }

    public function updateSponsorshipSettings(Request $request)
    {
        $rows = (array) $request->input('packages', []);
        $packages = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $key = strtolower(preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($row['key'] ?? ''))) ?: Str::slug($name, '_'));
            if ($key === '') {
                $key = 'package_'.(count($packages) + 1);
            }
            $packages[] = [
                'key' => mb_substr($key, 0, 40),
                'name' => mb_substr($name, 0, 120),
                'placement' => mb_substr(trim((string) ($row['placement'] ?? '')), 0, 160),
                'price' => max(0, (float) ($row['price'] ?? 0)),
                'days' => max(1, (int) ($row['days'] ?? 30)),
                'note' => mb_substr(trim((string) ($row['note'] ?? '')), 0, 300),
            ];
        }
        if ($packages === []) {
            return back()->with('error', 'Add at least one sponsorship package.');
        }
        setting_put('sponsor_packages', json_encode(array_values($packages)));
        setting_put('sponsor_page_intro', mb_substr(trim((string) $request->input('sponsor_page_intro', '')), 0, 500));
        log_activity('update', 'Updated sponsorship packages.', $request->user());

        return back()->with('success', 'Sponsorship packages saved.');
    }

    public function updateSponsorship(Request $request, AdBooking $booking)
    {
        $data = $request->validate(['status' => ['required', 'in:pending,paid,canceled']]);
        $booking->status = $data['status'];
        if ($booking->status === 'paid' && ! $booking->starts_at) {
            $booking->starts_at = now();
            $booking->ends_at = now()->addDays(max(1, (int) $booking->days));
        }
        $booking->save();
        log_activity('update', 'Sponsorship booking #'.$booking->id.' marked '.$booking->status.'.', $request->user());

        return back()->with('success', 'Booking #'.$booking->id.' updated.');
    }

    // ==================== Coin packages ====================

    public function coinPackages()
    {
        $packages = CoinPackage::orderBy('sort_order')->orderBy('id')->get();
        return view('admin.payments.coin-packages', ['packages' => $packages, 'currencies' => self::CURRENCIES]);
    }

    public function storeCoinPackage(Request $request)
    {
        $data = $this->validateCoinPackage($request);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $request->input('sort_order', CoinPackage::max('sort_order') + 1);
        CoinPackage::create($data);
        log_activity('create', 'Created coin package ' . $data['name'] . '.', $request->user());
        return back()->with('success', 'Coin package created.');
    }

    public function updateCoinPackage(Request $request, CoinPackage $package)
    {
        $data = $this->validateCoinPackage($request, $package->id);
        $data['is_active'] = $request->boolean('is_active');
        $package->update($data);
        log_activity('update', 'Updated coin package ' . $package->name . '.', $request->user());
        return back()->with('success', 'Coin package updated.');
    }

    public function destroyCoinPackage(Request $request, CoinPackage $package)
    {
        $name = $package->name;
        $package->delete();
        log_activity('delete', 'Deleted coin package ' . $name . '.', $request->user());
        return back()->with('success', 'Coin package deleted.');
    }

    private function validateCoinPackage(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:coin_packages,code' . ($ignoreId ? ',' . $ignoreId : '')],
            'name' => ['required', 'string', 'max:120'],
            'coins' => ['required', 'integer', 'min:1'],
            'price_amount' => ['required', 'numeric', 'min:0'],
            'price_currency' => ['required', 'string', 'max:3'],
            'bonus_coins' => ['nullable', 'integer', 'min:0'],
            'bonus_starts_at' => ['nullable', 'date'],
            'bonus_ends_at' => ['nullable', 'date'],
        ]);
    }

    // ==================== Membership packages ====================

    public function membershipPackages()
    {
        $packages = MembershipPackage::orderBy('sort_order')->orderBy('id')->get();
        return view('admin.payments.membership-packages', ['packages' => $packages, 'currencies' => self::CURRENCIES]);
    }

    public function storeMembershipPackage(Request $request)
    {
        $data = $this->validateMembershipPackage($request);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $request->input('sort_order', MembershipPackage::max('sort_order') + 1);
        MembershipPackage::create($data);
        log_activity('create', 'Created membership package ' . $data['name'] . '.', $request->user());
        return back()->with('success', 'Membership package created.');
    }

    public function updateMembershipPackage(Request $request, MembershipPackage $package)
    {
        $data = $this->validateMembershipPackage($request, $package->id);
        $data['is_active'] = $request->boolean('is_active');
        $package->update($data);
        log_activity('update', 'Updated membership package ' . $package->name . '.', $request->user());
        return back()->with('success', 'Membership package updated.');
    }

    public function destroyMembershipPackage(Request $request, MembershipPackage $package)
    {
        $name = $package->name;
        $package->delete();
        log_activity('delete', 'Deleted membership package ' . $name . '.', $request->user());
        return back()->with('success', 'Membership package deleted.');
    }

    private function validateMembershipPackage(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:membership_packages,code' . ($ignoreId ? ',' . $ignoreId : '')],
            'name' => ['required', 'string', 'max:120'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_amount' => ['required', 'numeric', 'min:0'],
            'promo_price_amount' => ['nullable', 'numeric', 'min:0'],
            'price_currency' => ['required', 'string', 'max:3'],
            'promo_starts_at' => ['nullable', 'date'],
            'promo_ends_at' => ['nullable', 'date'],
        ]);
        $data['days'] = (int) $data['duration_days'];
        unset($data['duration_days']);
        $data['amount'] = $data['price_amount'];
        unset($data['price_amount']);
        $data['promo_amount'] = $data['promo_price_amount'] ?? null;
        unset($data['promo_price_amount']);
        $data['currency'] = $data['price_currency'];
        unset($data['price_currency']);
        return $data;
    }

    // ==================== Orders ====================

    public function orders(Request $request)
    {
        $query = Transaction::with('user');
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($w) use ($search) {
                $w->where('id', 'like', "%{$search}%")->orWhere('package_name', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('uid', 'like', "%{$search}%"));
            });
        }
        if ($provider = $request->query('provider')) $query->where('gateway', $provider);
        if ($status = $request->query('status')) $query->where('status', $status);
        $orders = $query->orderByDesc('created_at')->paginate(20)->withQueryString();
        $providers = Transaction::whereNotNull('gateway')->distinct()->orderBy('gateway')->pluck('gateway');
        $coinCodes = CoinPackage::pluck('code', 'id');
        $membershipCodes = MembershipPackage::pluck('code', 'id');
        return view('admin.payments.orders', compact('orders', 'providers', 'coinCodes', 'membershipCodes'));
    }

    public function showOrder(Transaction $transaction)
    {
        $transaction->load('user');
        return view('admin.payments.order', compact('transaction'));
    }

    public function updateOrder(Request $request, Transaction $transaction)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,paid,failed,canceled'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $oldStatus = $transaction->status;
        $transaction->status = $data['status'];
        if ($request->has('note')) $transaction->admin_note = $data['note'];
        if ($data['status'] === 'paid' && $oldStatus !== 'paid') {
            $transaction->paid_at = now();
            $user = $transaction->user;
            if ($user) {
                if ($transaction->type === 'coins') {
                    $user->coins = (int) $user->coins + (int) $transaction->coins;
                    $user->save();
                } elseif ($transaction->type === 'membership') {
                    $package = $transaction->package_id ? MembershipPackage::find($transaction->package_id) : null;
                    $days = (int) ($package?->days ?? (is_array($transaction->payload) ? ($transaction->payload['days'] ?? 30) : 30));
                    $base = ($user->vip_expires_at && $user->vip_expires_at->isFuture()) ? $user->vip_expires_at->copy() : now();
                    $user->vip_expires_at = $base->addDays($days);
                    $user->save();
                }
            }
        }
        $transaction->save();
        log_activity('update', 'Updated order ' . $transaction->id . ' status to ' . $data['status'] . '.', $request->user());
        return back()->with('success', 'Order updated successfully.');
    }

    public function destroyOrder(Request $request, Transaction $transaction)
    {
        $id = $transaction->id;
        $transaction->delete();
        log_activity('delete', 'Deleted order ' . $id . '.', $request->user());
        return redirect('/payments/orders')->with('success', 'Order deleted.');
    }

    public function orderInvoice(Transaction $transaction)
    {
        return view('user.invoice', compact('transaction'));
    }
}
