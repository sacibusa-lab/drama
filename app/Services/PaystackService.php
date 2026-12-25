<?php

namespace App\Services;

use App\Models\CoinPackage;
use App\Models\MembershipPackage;
use App\Models\Transaction;
use Illuminate\Support\Facades\Http;

class PaystackService
{
    public const API_BASE = 'https://api.paystack.co';

    public const CURRENCY_LABELS = [
        'NGN' => 'Nigerian Naira',
        'GHS' => 'Ghanaian Cedi',
        'ZAR' => 'South African Rand',
        'KES' => 'Kenyan Shilling',
        'USD' => 'US Dollar',
        'XOF' => 'West African CFA franc',
    ];

    public static function config(): array
    {
        return payment_gateways_config()['paystack'] ?? [];
    }

    public static function secretKey(): string
    {
        return trim((string) (self::config()['paystack_secret_key'] ?? ''));
    }

    public static function publicKey(): string
    {
        return trim((string) (self::config()['paystack_public_key'] ?? ''));
    }

    public static function isConfigured(): bool
    {
        return self::secretKey() !== '';
    }

    /**
     * Currencies Paystack accepts for this merchant account (cached in settings).
     *
     * @return list<string>
     */
    public static function merchantCurrencies(): array
    {
        $saved = json_decode((string) setting('paystack_merchant_currencies', ''), true);
        if (! is_array($saved)) {
            return [];
        }
        $codes = array_map(fn ($code) => strtoupper(trim((string) $code)), $saved);

        return array_values(array_unique(array_filter($codes)));
    }

    public static function merchantCurrency(): ?string
    {
        return self::merchantCurrencies()[0] ?? null;
    }

    public static function merchantCheckedAt(): ?string
    {
        $value = trim((string) setting('paystack_merchant_checked_at', ''));

        return $value !== '' ? $value : null;
    }

    /**
     * Ask Paystack which currencies this merchant can charge in (GET /balance lists
     * one entry per currency the account holds).
     *
     * @return array{status: bool, currencies: list<string>, message: string}
     */
    public static function detectMerchantCurrencies(?string $secret = null): array
    {
        $secret = trim((string) ($secret ?? ''));
        if ($secret === '') {
            $secret = self::secretKey();
        }
        if ($secret === '') {
            return ['status' => false, 'currencies' => [], 'message' => 'Add your Paystack secret key first.'];
        }
        try {
            $response = Http::withToken($secret)
                ->acceptJson()
                ->timeout(20)
                ->get(self::API_BASE . '/balance');
            $json = $response->json() ?: [];
            if (! $response->successful() || ! ($json['status'] ?? false)) {
                return ['status' => false, 'currencies' => [], 'message' => (string) ($json['message'] ?? 'Paystack rejected the secret key.')];
            }
            $currencies = [];
            foreach ((array) ($json['data'] ?? []) as $row) {
                $code = strtoupper(trim((string) ($row['currency'] ?? '')));
                if ($code !== '' && ! in_array($code, $currencies, true)) {
                    $currencies[] = $code;
                }
            }
            if ($currencies === []) {
                return ['status' => false, 'currencies' => [], 'message' => 'Paystack did not report a currency for this account.'];
            }
            setting_put('paystack_merchant_currencies', json_encode($currencies));
            setting_put('paystack_merchant_checked_at', now()->toIso8601String());

            return ['status' => true, 'currencies' => $currencies, 'message' => 'Paystack accepts: '.implode(', ', $currencies).'.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'currencies' => [], 'message' => 'Unable to reach Paystack.'];
        }
    }

    /**
     * Every currency currently used by the store and its packages.
     *
     * @return list<string>
     */
    public static function storeCurrencies(): array
    {
        $currencies = [];
        $add = function ($code) use (&$currencies): void {
            $code = strtoupper(trim((string) $code));
            if ($code !== '') {
                $currencies[$code] = true;
            }
        };
        $add(setting('currency', 'NGN'));
        $add(setting('store_currency', setting('currency', 'NGN')));
        foreach (CoinPackage::query()->pluck('price_currency') as $code) {
            $add($code);
        }
        foreach (MembershipPackage::query()->pluck('currency') as $code) {
            $add($code);
        }

        return array_keys($currencies);
    }

    /**
     * Store currencies the merchant account cannot charge in.
     *
     * @return list<string>
     */
    public static function currencyMismatches(): array
    {
        $supported = self::merchantCurrencies();
        if ($supported === []) {
            return [];
        }

        return array_values(array_filter(self::storeCurrencies(), fn ($code) => ! in_array($code, $supported, true)));
    }

    /**
     * Point the store and every package at a currency the merchant can charge in.
     * Amounts are left untouched.
     */
    public static function applyStoreCurrency(string $currency): void
    {
        $currency = strtoupper(trim($currency));
        setting_put('currency', $currency);
        setting_put('store_currency', $currency);
        CoinPackage::query()->update(['price_currency' => $currency]);
        MembershipPackage::query()->update(['currency' => $currency]);
    }

    public static function isCurrencyError(string $message): bool
    {
        return stripos($message, 'currency') !== false;
    }

    public static function currencyErrorMessage(string $currency): string
    {
        $currency = strtoupper($currency ?: 'NGN');
        $allowed = self::merchantCurrencies();
        if ($allowed === []) {
            $allowed = self::detectMerchantCurrencies()['currencies'];
        }
        if ($allowed !== []) {
            if (in_array($currency, $allowed, true)) {
                return 'Paystack rejected the '.$currency.' charge. Check that '.$currency.' is enabled for your Paystack account.';
            }

            return 'Paystack does not accept '.$currency.' for this merchant account. Your Paystack account can charge in '
                .implode(', ', $allowed).'. Switch the store currency in Admin → Payment Gateways → Paystack.';
        }

        return 'Paystack does not accept '.$currency.' for this merchant account. Check the currency enabled on your Paystack account in Admin → Payment Gateways → Paystack.';
    }

    public static function initialize(Transaction $transaction, string $callbackUrl, ?string $email = null): array
    {
        $secret = self::secretKey();
        if ($secret === '') {
            return ['status' => false, 'message' => 'Paystack is not configured. Add your Paystack secret key in Admin → Payment Gateways.'];
        }
        $amount = (int) round((float) $transaction->amount * 100);
        if ($amount <= 0) {
            return ['status' => false, 'message' => 'Invalid payment amount.'];
        }
        $currency = strtoupper(trim((string) ($transaction->currency ?: '')));
        if ($currency === '') {
            $currency = self::merchantCurrency() ?: (string) setting('store_currency', setting('currency', 'NGN')) ?: 'NGN';
        }
        try {
            $response = Http::withToken($secret)
                ->acceptJson()
                ->timeout(20)
                ->post(self::API_BASE . '/transaction/initialize', [
                    'email' => $email ?: $transaction->user?->email,
                    'amount' => $amount,
                    'currency' => $currency,
                    'reference' => $transaction->id,
                    'callback_url' => $callbackUrl,
                    'metadata' => [
                        'transaction_id' => $transaction->id,
                        'user_id' => $transaction->user_id,
                        'package' => $transaction->package_name,
                    ],
                ]);
            $json = $response->json() ?: [];
            if (!$response->successful() || !($json['status'] ?? false) || empty($json['data']['authorization_url'])) {
                $message = (string) ($json['message'] ?? 'Unable to initialize Paystack payment.');
                if (self::isCurrencyError($message)) {
                    $message = self::currencyErrorMessage($currency);
                    log_activity('payment', 'Paystack currency rejected for '.$transaction->id.': '.$message);
                }

                return ['status' => false, 'message' => $message];
            }
            $payload = is_array($transaction->payload) ? $transaction->payload : [];
            $payload['checkout'] = 'paystack';
            $payload['paystack'] = [
                'reference' => $json['data']['reference'] ?? $transaction->id,
                'access_code' => $json['data']['access_code'] ?? null,
                'authorization_url' => $json['data']['authorization_url'] ?? null,
                'initialized_at' => now()->toIso8601String(),
            ];
            $transaction->payload = $payload;
            $transaction->provider_ref = $json['data']['reference'] ?? $transaction->id;
            $transaction->save();
            return [
                'status' => true,
                'authorization_url' => $json['data']['authorization_url'],
                'reference' => $json['data']['reference'] ?? $transaction->id,
            ];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => 'Unable to reach Paystack. Please try again.'];
        }
    }

    public static function verify(string $reference): array
    {
        $secret = self::secretKey();
        if ($secret === '') {
            return ['status' => false, 'message' => 'Paystack is not configured.'];
        }
        try {
            $response = Http::withToken($secret)
                ->acceptJson()
                ->timeout(20)
                ->get(self::API_BASE . '/transaction/verify/' . rawurlencode($reference));
            $json = $response->json() ?: [];
            if (!$response->successful() || !($json['status'] ?? false) || !is_array($json['data'] ?? null)) {
                return ['status' => false, 'message' => $json['message'] ?? 'Payment verification failed.'];
            }
            return ['status' => true, 'data' => $json['data']];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => 'Unable to reach Paystack for verification.'];
        }
    }

    public static function verifySignature(string $payload, ?string $signature): bool
    {
        $secret = self::secretKey();
        if ($secret === '' || !$signature) return false;
        return hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }
}
