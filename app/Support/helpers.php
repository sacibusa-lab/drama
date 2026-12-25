<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

if (!function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return \App\Support\SettingStore::get($key, $default);
    }
}

if (!function_exists('setting_bool')) {
    function setting_bool(string $key, bool $default = false): bool
    {
        $v = setting($key, $default);
        if (is_string($v)) $v = strtolower($v);
        return in_array($v, [true, 1, '1', 'true', 'on', 'yes', 'enabled', 'active'], true);
    }
}

if (!function_exists('setting_enabled')) {
    /**
     * Reads a toggle-like setting that may be stored either as "1"/"0",
     * or as the "enabled"/"disabled" values used by the ads switches.
     */
    function setting_enabled(string $key, bool $default = false): bool
    {
        $v = setting($key, null);
        if ($v === null || $v === '') return $default;
        return setting_bool($key, $default);
    }
}

if (!function_exists('setting_put')) {
    function setting_put(string $key, $value, string $group = 'general'): void
    {
        if (is_bool($value)) $value = $value ? '1' : '0';
        if (is_array($value)) $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        \App\Support\SettingStore::set($key, $value);
    }
}

if (!function_exists('asset_url')) {
    function asset_url(?string $path, string $fallback = 'images/default-avatar.jpg'): string
    {
        if (!$path) return asset($fallback);
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
        return asset(ltrim($path, '/'));
    }
}

if (!function_exists('currency_symbol')) {
    function currency_symbol(?string $code = null): string
    {
        $code = $code ?: (setting('currency', 'NGN') ?: 'NGN');
        return match (strtoupper($code)) {
            'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'NGN' => '₦', 'TRY' => '₺', 'CAD' => 'C$', 'AUD' => 'A$',
            'CHF' => 'Fr', 'JPY' => '¥', 'CNY' => '¥', 'INR' => '₹', 'BRL' => 'R$', 'MYR' => 'RM',
            'IDR' => 'Rp', 'RUB' => '₽', 'KRW' => '₩', 'SAR' => '﷼', 'EGP' => 'E£', 'AED' => 'AED',
            'KWD' => 'KWD', 'QAR' => 'QAR', 'BHD' => 'BHD', 'OMR' => 'OMR', 'JOD' => 'JOD', 'IQD' => 'IQD',
            'MAD' => 'MAD', 'DZD' => 'DZD', 'TND' => 'TND', 'LYD' => 'LYD', 'LBP' => 'LBP', 'YER' => 'YER',
            'SDG' => 'SDG', 'MRU' => 'MRU', default => '$',
        };
    }
}

if (!function_exists('money')) {
    function money($amount, ?string $code = null): string
    {
        $code = strtoupper($code ?: (setting('currency', 'NGN') ?: 'NGN'));
        $symbol = currency_symbol($code);
        return in_array($code, ['USD','EUR','GBP','NGN','TRY','CAD','AUD','CHF','JPY','CNY','INR','BRL','MYR','IDR','RUB','KRW','SAR','EGP'], true)
            ? $symbol . number_format((float)$amount, 2)
            : $symbol . ' ' . number_format((float)$amount, 2);
    }
}

if (!function_exists('num')) {
    function num($n): string
    {
        return number_format((float)$n);
    }
}

if (!function_exists('mask_ip')) {
    function mask_ip(?string $ip): string
    {
        if (!$ip) return '—';
        if (str_contains($ip, ':')) {
            $parts = explode(':', $ip);
            return array_shift($parts) . ':••••';
        }
        $parts = explode('.', $ip);
        if (count($parts) === 4) {
            return $parts[0] . '.' . $parts[1] . '.•••.•••';
        }
        return $ip;
    }
}

if (!function_exists('mask_email')) {
    function mask_email(?string $email): string
    {
        if (!$email) return '';
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $parts = explode('.', $domain);
        $tld = count($parts) > 1 ? array_pop($parts) : '';
        return mb_substr($name, 0, 1) . '•••@' . '•••' . ($tld ? '.' . $tld : '');
    }
}

if (!function_exists('media_stream_url')) {
    // Signed, time-limited stream URL for media manager files.
    function media_stream_url(string $path, ?int $uid = null, int $ttl = 3600): string
    {
        $expires = time() + $ttl;
        $uid = $uid ?? (int) (auth()->id() ?? 0);
        $sig = hash_hmac('sha256', $path . '|' . $expires . '|' . $uid, config('app.key'));
        return url('/video-stream') . '?' . http_build_query([
            'expires' => $expires, 'path' => $path, 'uid' => $uid, 'signature' => $sig,
        ]);
    }
}

if (!function_exists('email_visible')) {
    // The demo accounts are published on the login screen, so their emails are never masked.
    function email_visible(?\App\Models\User $user): bool
    {
        return $user !== null && in_array(strtolower((string) $user->email), ['demo@smartappspro.online', 'user@smartappspro.online'], true);
    }
}

if (!function_exists('log_activity')) {
    function log_activity(string $event, string $description, ?\App\Models\User $user = null): void
    {
        try {
            \App\Models\ActivityLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'System / Guest',
                'event' => $event,
                'description' => $description,
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 250),
            ]);
        } catch (\Throwable $e) {}
    }
}

if (!function_exists('compact_num')) {
    function compact_num($n): string
    {
        $n = (float)$n;
        if ($n >= 1000000) return rtrim(rtrim(number_format($n / 1000000, 1, '.', ''), '0'), '.') . 'M';
        if ($n >= 1000) return rtrim(rtrim(number_format($n / 1000, 1, '.', ''), '0'), '.') . 'K';
        return (string)(int)$n;
    }
}

if (!function_exists('mask_phone')) {
    function mask_phone(?string $phone): string
    {
        if (!$phone) return 'No phone';
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) <= 5) return str_repeat('•', max(0, strlen($phone) - 2)) . substr($phone, -2);
        return preg_replace('/(?<=\d{2})\d+(?=\d{3})/', str_repeat('•', 5), $phone);
    }
}

if (!function_exists('user_status_label')) {
    function user_status_label($user): string
    {
        if ($user->is_banned || $user->status === 'banned') return 'Banned';
        return ucfirst($user->status ?: 'active');
    }
}

if (!function_exists('media_storage_path')) {
    function media_storage_path(?string $path = ''): string
    {
        $base = public_path('storage/media');
        if ($path === null || $path === '') return $base;
        $relative = preg_replace('#^media/?#', '', ltrim($path, '/'));
        return $base . ($relative !== '' ? '/' . $relative : '');
    }
}

if (!function_exists('mark_transaction_paid')) {
    function mark_transaction_paid(\App\Models\Transaction $transaction, array $attributes = []): void
    {
        if ($transaction->status === 'paid') return;
        \Illuminate\Support\Facades\DB::transaction(function () use ($transaction, $attributes) {
            $transaction->status = 'paid';
            $transaction->paid_at = $transaction->paid_at ?: now();
            foreach ($attributes as $key => $value) {
                if ($value !== null && $value !== '') $transaction->{$key} = $value;
            }
            $transaction->save();
            $user = $transaction->user;
            if ($user) {
                if ($transaction->type === 'coins') {
                    $user->increment('coins', max(0, (int) $transaction->coins));
                } else {
                    $package = $transaction->package_id ? \App\Models\MembershipPackage::find($transaction->package_id) : null;
                    $days = (int) ($package?->days ?? (is_array($transaction->payload) ? ($transaction->payload['days'] ?? 30) : 30));
                    $base = ($user->vip_expires_at && $user->vip_expires_at->isFuture()) ? $user->vip_expires_at->copy() : now();
                    $user->vip_expires_at = $base->addDays($days);
                    $user->save();
                }
                log_activity('payment', 'Payment completed for order ' . $transaction->id . '.', $user);
            }
        });
    }
}

if (!function_exists('payment_gateways_config')) {
    function payment_gateways_config(): array
    {
        $saved = json_decode((string) setting('payment_gateways', ''), true);
        $defaults = [
            'paystack' => ['enabled' => true, 'platforms' => ['web']],
            'stripe' => ['enabled' => true, 'platforms' => ['web', 'android']],
            'paypal' => ['enabled' => true, 'platforms' => ['web', 'android'], 'paypal_mode' => 'live'],
            'flutterwave' => ['enabled' => true, 'platforms' => ['web', 'android']],
            'razorpay' => ['enabled' => true, 'platforms' => ['web', 'android']],
            'google_play' => ['enabled' => false, 'platforms' => ['android']],
            'app_store' => ['enabled' => true, 'platforms' => ['ios']],
            'deep_link' => ['deep_link_scheme' => 'dramereel'],
        ];
        if (is_array($saved)) {
            foreach ($saved as $key => $value) {
                if (is_array($value) && isset($defaults[$key]) && $key !== 'deep_link') {
                    $defaults[$key] = array_merge($defaults[$key], $value);
                } else {
                    $defaults[$key] = $value;
                }
            }
        }
        return $defaults;
    }
}

if (!function_exists('episode_stream_url')) {
    function episode_stream_url(\App\Models\Episode $episode, $user = null): string
    {
        if (! $episode->video_path) return '';
        $expires = time() + 7200;
        $path = $episode->video_path;
        $uid = $user?->id ?? 0;
        $sig = hash_hmac('sha256', $path . '|' . $expires . '|' . $uid, config('app.key'));
        return url('/video-stream') . '?' . http_build_query([
            'expires' => $expires, 'path' => $path, 'uid' => $uid, 'signature' => $sig,
        ]);
    }
}

if (!function_exists('episode_is_locked')) {
    function episode_is_locked(\App\Models\Series $series, \App\Models\Episode $episode, $user, array $unlockIds): bool
    {
        if (! $series->is_premium) return false;
        if ($episode->number <= (int) $series->free_episodes) return false;
        if ($user && method_exists($user, 'isVip') && $user->isVip()) return false;
        if ($user && in_array($episode->id, $unlockIds, true)) return false;
        return true;
    }
}
