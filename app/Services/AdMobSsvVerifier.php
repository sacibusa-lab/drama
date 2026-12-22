<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AdMobSsvVerifier
{
    private const KEYS_URL = 'https://www.gstatic.com/admob/reward/verifier-keys.json';

    public function verify(Request $request): bool
    {
        if (! config('services.admob.ssv_verify', true)) {
            return true;
        }

        $keyId = (string) $request->query('key_id', '');
        $signature = (string) $request->query('signature', '');
        if ($keyId === '' || $signature === '') {
            return false;
        }

        $publicKey = $this->publicKey($keyId);
        if (! $publicKey) {
            return false;
        }

        $query = (string) ($request->server('QUERY_STRING') ?: $request->getQueryString());
        $message = $this->signedContent($query);
        if ($message === null) {
            return false;
        }

        $decoded = base64_decode(strtr($signature, '-_', '+/'), true);
        if ($decoded === false) {
            return false;
        }

        return openssl_verify($message, $decoded, $publicKey, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * AdMob signs everything that precedes "&signature=" in the query string.
     */
    private function signedContent(string $query): ?string
    {
        $position = strpos($query, '&signature=');
        if ($position === false) {
            return null;
        }

        return substr($query, 0, $position);
    }

    private function publicKey(string $keyId): ?string
    {
        $keys = Cache::get('admob_ssv_keys');
        if (! is_array($keys)) {
            $keys = $this->fetchKeys();
            if ($keys === []) {
                return null;
            }
            Cache::put('admob_ssv_keys', $keys, now()->addDay());
        }

        return $keys[$keyId] ?? null;
    }

    /** @return array<string, string> */
    protected function fetchKeys(): array
    {
        try {
            $response = Http::timeout(10)->get(self::KEYS_URL);
            if (! $response->successful()) {
                return [];
            }
            $keys = [];
            foreach ((array) $response->json('keys', []) as $key) {
                $id = (string) ($key['keyId'] ?? '');
                $pem = (string) ($key['pem'] ?? '');
                if ($id !== '' && $pem !== '') {
                    $keys[$id] = $pem;
                }
            }
            return $keys;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
