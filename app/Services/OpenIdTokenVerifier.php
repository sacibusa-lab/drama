<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Verifies OpenID Connect ID tokens (Google sign-in, Firebase phone auth) against the provider's
 * published JWKS instead of trusting the unverified payload. Only RS256 tokens with a known key id,
 * a valid signature, an unexpired exp and the expected issuer/audience are accepted.
 */
class OpenIdTokenVerifier
{
    public const GOOGLE_JWKS = 'https://www.googleapis.com/oauth2/v3/certs';

    public const FIREBASE_JWKS = 'https://www.googleapis.com/service_accounts/v1/jwk/securetoken@system.gserviceaccount.com';

    private const LEEWAY_SECONDS = 60;

    public function google(string $idToken): array
    {
        $clientId = trim((string) setting('google_client_id', ''));
        $claims = $this->verify(
            $idToken,
            self::GOOGLE_JWKS,
            ['accounts.google.com', 'https://accounts.google.com'],
            $clientId !== '' ? $clientId : null
        );
        if ($claims === []) {
            return [];
        }
        if (array_key_exists('email_verified', $claims) && ! filter_var($claims['email_verified'], FILTER_VALIDATE_BOOLEAN)) {
            return [];
        }

        return $claims;
    }

    public function firebase(string $idToken): array
    {
        $projectId = trim((string) setting('firebase_project_id', ''));
        if ($projectId === '') {
            return [];
        }

        return $this->verify(
            $idToken,
            self::FIREBASE_JWKS,
            ['https://securetoken.google.com/'.$projectId],
            $projectId
        );
    }

    /**
     * @param  list<string>  $issuers
     * @return array<string, mixed> decoded claims, or [] when the token is invalid
     */
    public function verify(string $jwt, string $jwksUrl, array $issuers, ?string $audience): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return [];
        }
        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header = json_decode($this->base64urlDecode($encodedHeader), true);
        $claims = json_decode($this->base64urlDecode($encodedPayload), true);
        if (! is_array($header) || ! is_array($claims)) {
            return [];
        }
        if (($header['alg'] ?? '') !== 'RS256') {
            return [];
        }
        $kid = (string) ($header['kid'] ?? '');
        $signature = $this->base64urlDecode($encodedSignature);
        if ($kid === '' || $signature === '') {
            return [];
        }

        $pem = $this->publicKey($jwksUrl, $kid);
        if ($pem === null) {
            return [];
        }
        if (openssl_verify($encodedHeader.'.'.$encodedPayload, $signature, $pem, OPENSSL_ALGO_SHA256) !== 1) {
            return [];
        }

        $now = time();
        if (! isset($claims['exp']) || (int) $claims['exp'] < $now - self::LEEWAY_SECONDS) {
            return [];
        }
        if (isset($claims['nbf']) && (int) $claims['nbf'] > $now + self::LEEWAY_SECONDS) {
            return [];
        }
        if (isset($claims['iat']) && (int) $claims['iat'] > $now + self::LEEWAY_SECONDS) {
            return [];
        }
        if ($issuers !== [] && ! in_array((string) ($claims['iss'] ?? ''), $issuers, true)) {
            return [];
        }
        if ($audience !== null) {
            $aud = $claims['aud'] ?? '';
            $matches = is_array($aud) ? in_array($audience, $aud, true) : (string) $aud === $audience;
            if (! $matches) {
                return [];
            }
        }
        if (trim((string) ($claims['sub'] ?? '')) === '') {
            return [];
        }

        return $claims;
    }

    private function publicKey(string $jwksUrl, string $kid): ?string
    {
        $pem = $this->findKey($this->jwks($jwksUrl), $kid);
        if ($pem !== null) {
            return $pem;
        }
        if (! Cache::add('oidc:jwks-refresh:'.sha1($jwksUrl), 1, 300)) {
            return null;
        }
        Cache::forget($this->cacheKey($jwksUrl));

        return $this->findKey($this->jwks($jwksUrl), $kid);
    }

    /**
     * @param  array<int, array<string, mixed>>  $keys
     */
    private function findKey(array $keys, string $kid): ?string
    {
        foreach ($keys as $key) {
            if (($key['kid'] ?? '') === $kid && isset($key['n'], $key['e'])) {
                return $this->rsaPublicKeyPem((string) $key['n'], (string) $key['e']);
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function jwks(string $url): array
    {
        $cacheKey = $this->cacheKey($url);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }
        try {
            $json = Http::timeout(10)->acceptJson()->get($url)->json();
        } catch (\Throwable) {
            return [];
        }
        $keys = is_array($json) && is_array($json['keys'] ?? null) ? $json['keys'] : [];
        if ($keys !== []) {
            Cache::put($cacheKey, $keys, now()->addHours(6));
        }

        return $keys;
    }

    private function cacheKey(string $url): string
    {
        return 'oidc:jwks:'.sha1($url);
    }

    private function rsaPublicKeyPem(string $modulusB64, string $exponentB64): ?string
    {
        $modulus = ltrim($this->base64urlDecode($modulusB64), "\0");
        $exponent = ltrim($this->base64urlDecode($exponentB64), "\0");
        if ($modulus === '' || $exponent === '') {
            return null;
        }
        $rsaKey = $this->derTag(0x30, $this->derInteger($modulus).$this->derInteger($exponent));
        $algorithm = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $bitString = $this->derTag(0x03, "\x00".$rsaKey);
        $spki = $this->derTag(0x30, $algorithm.$bitString);

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki), 64, "\n").'-----END PUBLIC KEY-----'."\n";
    }

    private function derInteger(string $bytes): string
    {
        if ($bytes !== '' && ord($bytes[0]) > 0x7F) {
            $bytes = "\x00".$bytes;
        }

        return $this->derTag(0x02, $bytes);
    }

    private function derTag(int $tag, string $content): string
    {
        return chr($tag).$this->derLength(strlen($content)).$content;
    }

    private function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }
        $bytes = ltrim(pack('N', $length), "\0");

        return chr(0x80 | strlen($bytes)).$bytes;
    }

    private function base64urlDecode(string $value): string
    {
        $padded = strtr($value, '-_', '+/');
        $padded .= str_repeat('=', (4 - strlen($padded) % 4) % 4);
        $decoded = base64_decode($padded, true);

        return $decoded === false ? '' : $decoded;
    }
}
