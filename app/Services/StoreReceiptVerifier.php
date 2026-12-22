<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class StoreReceiptVerifier
{
    /**
     * Verify a Google Play purchase token with the Play Developer API.
     *
     * @return bool|null true = valid, false = invalid, null = verification not configured
     */
    public function googlePlay(string $purchaseToken, string $productId): ?bool
    {
        $account = json_decode((string) setting('google_play_service_account_json', ''), true);
        $package = trim((string) setting('android_package_name', ''));
        if (! is_array($account) || empty($account['client_email']) || empty($account['private_key'])
            || $purchaseToken === '' || $productId === '' || $package === '') {
            return null;
        }

        $accessToken = $this->googleAccessToken($account);
        if ($accessToken === null) {
            return null;
        }

        $url = 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/'
            . rawurlencode($package) . '/purchases/products/' . rawurlencode($productId)
            . '/tokens/' . rawurlencode($purchaseToken);
        $response = Http::withToken($accessToken)->timeout(15)->get($url);

        if (! $response->successful()) {
            return in_array($response->status(), [400, 404, 410], true) ? false : null;
        }

        // purchaseState: 0 = purchased, 1 = cancelled, 2 = pending.
        return (int) $response->json('purchaseState', 1) === 0;
    }

    /**
     * Verify an App Store receipt.
     *
     * @return bool|null true = valid, false = invalid, null = verification not configured
     */
    public function appStore(string $receipt): ?bool
    {
        $secret = trim((string) setting('app_store_shared_secret', ''));
        if ($secret === '' || $receipt === '') {
            return null;
        }

        $payload = ['receipt-data' => $receipt, 'password' => $secret, 'exclude-old-transactions' => true];
        $response = Http::timeout(15)->post('https://buy.itunes.apple.com/verifyReceipt', $payload);
        if (! $response->successful()) {
            return null;
        }
        $status = (int) $response->json('status', -1);
        if ($status === 21007) {
            // Sandbox receipt sent to the production endpoint.
            $response = Http::timeout(15)->post('https://sandbox.itunes.apple.com/verifyReceipt', $payload);
            if (! $response->successful()) {
                return null;
            }
            $status = (int) $response->json('status', -1);
        }

        return $status === 0;
    }

    private function googleAccessToken(array $account): ?string
    {
        $now = time();
        $header = $this->base64url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64url((string) json_encode([
            'iss' => $account['client_email'],
            'scope' => 'https://www.googleapis.com/auth/androidpublisher',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));
        $unsigned = $header . '.' . $claims;
        if (! openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
            return null;
        }

        $response = Http::timeout(15)->asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $unsigned . '.' . $this->base64url($signature),
        ]);

        return $response->successful() ? ($response->json('access_token') ?: null) : null;
    }

    private function base64url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
