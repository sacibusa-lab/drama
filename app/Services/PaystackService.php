<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;

class PaystackService
{
    public const API_BASE = 'https://api.paystack.co';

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
        try {
            $response = Http::withToken($secret)
                ->acceptJson()
                ->timeout(20)
                ->post(self::API_BASE . '/transaction/initialize', [
                    'email' => $email ?: $transaction->user?->email,
                    'amount' => $amount,
                    'currency' => strtoupper($transaction->currency ?: 'USD'),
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
                return ['status' => false, 'message' => $json['message'] ?? 'Unable to initialize Paystack payment.'];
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
