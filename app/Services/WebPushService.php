<?php

namespace App\Services;

use App\Models\WebPushSubscription;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;

/**
 * Sends Web Push notifications to the installable web app using VAPID
 * (RFC 8292) + aes128gcm payload encryption via minishlink/web-push.
 */
class WebPushService
{
    /**
     * The minishlink/web-push package is a Composer dependency; without it VAPID keys cannot be
     * generated and nothing can be sent.
     */
    public static function libraryInstalled(): bool
    {
        return class_exists(VAPID::class) && class_exists(WebPush::class) && class_exists(Subscription::class);
    }

    public function hasLibrary(): bool
    {
        return self::libraryInstalled();
    }

    public function enabled(): bool
    {
        return setting_bool('web_push_enabled', false);
    }

    public function publicKey(): string
    {
        return trim((string) setting('web_push_vapid_public', ''));
    }

    public function privateKey(): string
    {
        return trim((string) setting('web_push_vapid_private', ''));
    }

    public function hasKeys(): bool
    {
        return $this->publicKey() !== '' && $this->privateKey() !== '';
    }

    public function ready(): bool
    {
        return $this->enabled() && $this->hasKeys() && $this->hasLibrary();
    }

    public function subject(): string
    {
        $value = trim((string) setting('web_push_subject', '')) ?: trim((string) setting('support_email', ''));
        if ($value === '') {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
            $value = 'support@'.$host;
        }
        if (str_starts_with($value, 'mailto:') || str_starts_with($value, 'https://')) {
            return $value;
        }
        return 'mailto:'.$value;
    }

    /**
     * Generate and store a VAPID key pair when none exists yet.
     */
    public function ensureKeys(): array
    {
        if (! $this->hasLibrary()) {
            return ['publicKey' => $this->publicKey(), 'privateKey' => $this->privateKey()];
        }
        if (! $this->hasKeys()) {
            $keys = VAPID::createVapidKeys();
            setting_put('web_push_vapid_public', $keys['publicKey'], 'pwa');
            setting_put('web_push_vapid_private', $keys['privateKey'], 'pwa');
        }

        return ['publicKey' => $this->publicKey(), 'privateKey' => $this->privateKey()];
    }

    /**
     * Replace the VAPID key pair (existing browser subscriptions stop working).
     */
    public function regenerateKeys(): array
    {
        if (! $this->hasLibrary()) {
            return $this->ensureKeys();
        }
        setting_put('web_push_vapid_public', '', 'pwa');
        setting_put('web_push_vapid_private', '', 'pwa');

        return $this->ensureKeys();
    }

    /**
     * @param  array{title: string, body: string, url?: string, icon?: string}  $payload
     * @return array{sent: int, removed: int, failed: int, reason?: string}
     */
    public function sendToAll(array $payload): array
    {
        $result = ['sent' => 0, 'removed' => 0, 'failed' => 0];
        if (! $this->hasLibrary()) {
            log_activity('webhook', 'Web push skipped: minishlink/web-push is not installed (run composer install).');

            return $result;
        }
        $keys = $this->ensureKeys();

        $subscriptions = WebPushSubscription::query()->get();
        if ($subscriptions->isEmpty()) {
            return $result;
        }

        $webPush = new WebPush(
            ['VAPID' => [
                'subject' => $this->subject(),
                'publicKey' => $keys['publicKey'],
                'privateKey' => $keys['privateKey'],
            ]],
            ['TTL' => 86400, 'urgency' => 'normal']
        );

        $body = json_encode([
            'title' => (string) ($payload['title'] ?? ''),
            'body' => (string) ($payload['body'] ?? ''),
            'url' => (string) ($payload['url'] ?? '/'),
            'icon' => (string) ($payload['icon'] ?? ''),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(
                new Subscription(
                    $subscription->endpoint,
                    $subscription->p256dh,
                    $subscription->auth,
                    $subscription->content_encoding ?: 'aes128gcm'
                ),
                $body
            );
        }

        try {
            foreach ($webPush->flush() as $report) {
                $this->handleReport($report, $result);
            }
        } catch (\Throwable $exception) {
            log_activity('webhook', 'Web push dispatch failed: '.$exception->getMessage());
            $result['failed'] = max(1, $result['failed']);
            $result['reason'] ??= $exception->getMessage();
        }

        return $result;
    }

    /**
     * @param  array{sent: int, removed: int, failed: int, reason?: string}  $result
     */
    public function handleReport(MessageSentReport $report, array &$result): void
    {
        if ($report->isSuccess()) {
            $result['sent']++;

            return;
        }
        $status = $report->getResponse()?->getStatusCode();
        $body = '';
        try {
            $body = (string) $report->getResponse()?->getBody();
        } catch (\Throwable) {
        }
        $detail = trim(($status ? $status.' ' : '').$report->getReason().($body !== '' ? ' '.mb_substr($body, 0, 190) : ''));

        // Gone endpoints (404/410) and subscriptions pinned to an old VAPID key can never succeed again.
        if ($report->isSubscriptionExpired() || str_contains($body, 'VapidPkHashMismatch')) {
            WebPushSubscription::where('endpoint_hash', WebPushSubscription::hashEndpoint($report->getEndpoint()))->delete();
            $result['removed']++;

            return;
        }

        $result['failed']++;
        $result['reason'] ??= $detail;
        log_activity('webhook', 'Web push failed: '.mb_substr($detail, 0, 190));
    }
}
