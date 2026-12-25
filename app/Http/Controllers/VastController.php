<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Same-origin proxy for the configured VAST tag and its wrapper VASTAdTagURI documents.
 * Browsers cannot fetch most ad-network VAST tags directly (no CORS headers), so the
 * player falls back to this endpoint. Only the configured VAST host and its sibling
 * subdomains may be proxied (no arbitrary URLs / SSRF).
 */
class VastController extends Controller
{
    private const MAX_BYTES = 524288;

    public function proxy(Request $request)
    {
        $configured = trim((string) setting('web_vast_url', ''));
        $target = $configured;
        $requested = trim((string) $request->query('url', ''));
        if ($requested !== '') {
            if (! $this->allowedVastUrl($requested, $configured)) {
                return response('', 204);
            }
            $target = $requested;
        }
        if ($target === '') {
            return response('', 204);
        }

        $result = $this->fetchTag($request, $target);
        if (! $result['ok']) {
            return response('', 204);
        }

        return response($result['body'], 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * @return array{ok: bool, status: int, content_type: string, body: string, error: string}
     */
    public function fetchTag(Request $request, string $url): array
    {
        $target = $this->fillMacros($url, $request);
        $headers = [
            'Accept' => 'application/xml, text/xml, */*',
            'User-Agent' => (string) ($request->userAgent() ?: 'Mozilla/5.0 (compatible; ViralStoriesVAST/1.0)'),
        ];
        $referer = (string) $request->headers->get('referer', '');
        if ($referer !== '' && preg_match('#^https?://#i', $referer)) {
            $headers['Referer'] = $referer;
        }

        try {
            $response = Http::withHeaders($headers)
                ->withOptions(['allow_redirects' => false])
                ->timeout(10)
                ->get($target);
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 0, 'content_type' => '', 'body' => '', 'error' => $e->getMessage()];
        }

        $body = (string) $response->body();
        $ok = $response->successful() && $body !== '' && strlen($body) <= self::MAX_BYTES && stripos($body, '<VAST') !== false;

        return [
            'ok' => $ok,
            'status' => $response->status(),
            'content_type' => (string) $response->header('Content-Type'),
            'body' => $body,
            'error' => '',
        ];
    }

    /**
     * Replace the macros networks put in their VAST tags ([TIMESTAMP], [CACHEBUSTING], [IP],
     * [UA], [DOMAIN], [PAGEURL], [REFERRER], [COUNTRY]) with real values.
     */
    private function fillMacros(string $url, Request $request): string
    {
        $referer = (string) $request->headers->get('referer', '');
        $pageUrl = $referer !== '' ? $referer : (string) (setting('app_url') ?: config('app.url'));
        $replacements = [
            '/\[TIMESTAMP\]|\[timestamp\]/' => (string) time(),
            '/\[CACHEBUSTING\]|\[cachebusting\]|\[CACHEBUSTER\]|\[cachebuster\]|\[RANDOM\]|\[random\]|\[RAND\]|\[rand\]/' => (string) random_int(10000000, 99999999),
            '/\[DOMAIN\]|\[domain\]/' => (string) (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost'),
            '/\[PAGEURL\]|\[pageurl\]/' => rawurlencode($pageUrl),
            '/\[REFERRER\]|\[referrer\]|\[REFERRER_URL\]/' => rawurlencode($referer),
            '/\[IP\]|\[ip\]/' => (string) $request->ip(),
            '/\[UA\]|\[ua\]|\[USER_AGENT\]/' => rawurlencode((string) $request->userAgent()),
            '/\[COUNTRY\]|\[country\]/' => strtoupper((string) $request->header('CF-IPCountry', '')),
        ];

        return (string) preg_replace(array_keys($replacements), array_values($replacements), $url);
    }

    private function allowedVastUrl(string $url, string $configured): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $configuredHost = strtolower((string) parse_url($configured, PHP_URL_HOST));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || $configuredHost === '') {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return false;
        }
        if ($host === $configuredHost) {
            return true;
        }

        $base = $this->baseDomain($configuredHost);

        return $base !== '' && $host !== $base && str_ends_with($host, '.'.$base);
    }

    private function baseDomain(string $host): string
    {
        $parts = explode('.', $host);
        if (count($parts) < 3) {
            return count($parts) === 2 ? $host : '';
        }
        $secondLevel = $parts[count($parts) - 2];
        $take = in_array($secondLevel, ['co', 'com', 'net', 'org', 'gov', 'edu', 'ac'], true) ? 3 : 2;

        return implode('.', array_slice($parts, -$take));
    }
}
