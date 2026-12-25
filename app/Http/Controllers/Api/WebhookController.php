<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class WebhookController extends Controller
{
    private function gatewayConfig(string $gateway): array
    {
        return (array) (payment_gateways_config()[$gateway] ?? []);
    }

    private function reject(string $gateway): \Illuminate\Http\JsonResponse
    {
        log_activity('webhook', ucfirst($gateway).' webhook rejected (invalid or missing signature).');

        return response()->json(['status' => 'invalid signature'], 401);
    }

    public function stripe(Request $request)
    {
        $secret = trim((string) ($this->gatewayConfig('stripe')['stripe_webhook_secret'] ?? ''));
        if (! $this->verifyStripeSignature($request->getContent(), $request->header('Stripe-Signature'), $secret)) {
            return $this->reject('stripe');
        }

        $payload = $request->all();
        $object = $payload['data']['object'] ?? $payload;
        $txId = $object['metadata']['transaction_id'] ?? ($object['client_reference_id'] ?? ($payload['transaction_id'] ?? null));
        $type = (string) ($payload['type'] ?? '');
        if ($txId && ($type === '' || str_contains($type, 'succeeded') || str_contains($type, 'completed') || $type === 'checkout.session.completed')) {
            $tx = Transaction::find($txId);
            if ($tx) mark_transaction_paid($tx, ['provider_ref' => $object['id'] ?? null, 'provider_payment_id' => $object['payment_intent'] ?? null]);
        }
        log_activity('webhook', 'Stripe webhook received.');
        return response()->json(['received' => true]);
    }

    public function paypal(Request $request)
    {
        if (! $this->verifyPaypalSignature($request)) {
            return $this->reject('paypal');
        }

        $payload = $request->all();
        $resource = $payload['resource'] ?? [];
        $txId = $resource['custom_id'] ?? ($resource['purchase_units'][0]['custom_id'] ?? ($payload['transaction_id'] ?? $request->query('transaction_id')));
        if ($txId) {
            $tx = Transaction::find($txId);
            if ($tx) mark_transaction_paid($tx, ['provider_ref' => $resource['id'] ?? null]);
        }
        log_activity('webhook', 'PayPal webhook received.');
        return response()->json(['received' => true]);
    }

    public function flutterwave(Request $request)
    {
        $expected = trim((string) ($this->gatewayConfig('flutterwave')['flutterwave_webhook_hash'] ?? ($this->gatewayConfig('flutterwave')['webhook_hash'] ?? '')));
        $provided = (string) $request->header('verif-hash');
        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return $this->reject('flutterwave');
        }

        $payload = $request->all();
        $txId = $payload['data']['tx_ref'] ?? ($payload['tx_ref'] ?? ($payload['transaction_id'] ?? null));
        if ($txId) {
            $tx = Transaction::find($txId);
            if ($tx) mark_transaction_paid($tx, ['provider_ref' => $payload['data']['flw_ref'] ?? null, 'provider_payment_id' => isset($payload['data']['id']) ? (string) $payload['data']['id'] : null]);
        }
        log_activity('webhook', 'Flutterwave webhook received.');
        return response()->json(['received' => true]);
    }

    public function razorpay(Request $request)
    {
        $secret = trim((string) ($this->gatewayConfig('razorpay')['razorpay_webhook_secret'] ?? ''));
        $signature = (string) $request->header('X-Razorpay-Signature');
        if ($secret === '' || $signature === '' || ! hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature)) {
            return $this->reject('razorpay');
        }

        $payload = $request->all();
        $entity = $payload['payload']['payment']['entity'] ?? [];
        $txId = $entity['notes']['transaction_id'] ?? ($entity['order_id'] ?? ($payload['transaction_id'] ?? null));
        if ($txId) {
            $tx = Transaction::find($txId);
            if ($tx) mark_transaction_paid($tx, ['provider_ref' => $entity['id'] ?? null]);
        }
        log_activity('webhook', 'Razorpay webhook received.');
        return response()->json(['received' => true]);
    }

    public function googlePlay(Request $request)
    {
        if (! $this->verifyStoreToken($request)) {
            return $this->reject('google play');
        }

        $payload = $request->all();
        $messageData = $payload['message']['data'] ?? null;
        $data = $messageData ? json_decode(base64_decode($messageData), true) : $payload;
        $txId = $data['transaction_id'] ?? ($data['obfuscatedExternalAccountId'] ?? $request->query('transaction_id'));
        if ($txId) {
            $tx = Transaction::find($txId);
            if ($tx) mark_transaction_paid($tx, ['provider_ref' => $data['purchaseToken'] ?? null]);
        }
        log_activity('webhook', 'Google Play webhook received.');
        return response()->json(['received' => true]);
    }

    public function appStore(Request $request)
    {
        if (! $this->verifyStoreToken($request)) {
            return $this->reject('app store');
        }

        $payload = $request->all();
        $txId = $payload['transaction_id'] ?? ($payload['data']['transaction_id'] ?? $request->query('transaction_id'));
        if ($txId) {
            $tx = Transaction::find($txId);
            if ($tx) mark_transaction_paid($tx, ['provider_ref' => $payload['transactionId'] ?? null]);
        }
        log_activity('webhook', 'App Store webhook received.');
        return response()->json(['received' => true]);
    }

    public function paystack(Request $request)
    {
        $raw = $request->getContent();
        $signature = $request->header('x-paystack-signature');
        if (!PaystackService::verifySignature($raw, $signature)) {
            return response()->json(['status' => 'invalid signature'], 401);
        }
        $payload = json_decode($raw, true);
        if (!is_array($payload)) $payload = $request->all();
        $event = (string) ($payload['event'] ?? '');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        if ($event === 'charge.success' && !empty($data['reference'])) {
            $tx = Transaction::find((string) $data['reference']);
            $paidCurrency = strtoupper((string) ($data['currency'] ?? ''));
            $expectedCurrency = strtoupper((string) ($tx?->currency ?? ''));
            $currencyMismatch = $paidCurrency !== '' && $expectedCurrency !== '' && $paidCurrency !== $expectedCurrency;
            if ($currencyMismatch) {
                log_activity('webhook', 'Paystack currency mismatch for ' . $tx->id . ': order ' . $expectedCurrency . ', paid ' . $paidCurrency . '.');
            }
            if ($tx && $tx->status !== 'paid' && ! $currencyMismatch) {
                $paid = (int) ($data['amount'] ?? 0);
                $expected = (int) round((float) $tx->amount * 100);
                if ($paid === 0 || $paid >= $expected) {
                    $txPayload = is_array($tx->payload) ? $tx->payload : [];
                    $txPayload['paystack_webhook'] = [
                        'event' => $event,
                        'id' => $data['id'] ?? null,
                        'reference' => $data['reference'] ?? null,
                        'amount' => $data['amount'] ?? null,
                        'currency' => $data['currency'] ?? null,
                        'channel' => $data['channel'] ?? null,
                        'paid_at' => $data['paid_at'] ?? null,
                    ];
                    mark_transaction_paid($tx, [
                        'provider_ref' => $data['reference'] ?? null,
                        'provider_payment_id' => isset($data['id']) ? (string) $data['id'] : null,
                        'payload' => $txPayload,
                    ]);
                }
            }
        }
        log_activity('webhook', 'Paystack webhook received: ' . ($event ?: 'unknown'));
        return response()->json(['received' => true]);
    }

    /**
     * Stripe signs "timestamp.payload" with the endpoint's signing secret:
     * Stripe-Signature: t=1700000000,v1=hexhmac[,v1=...]
     */
    private function verifyStripeSignature(string $payload, ?string $header, string $secret): bool
    {
        if ($secret === '' || ! $header) {
            return false;
        }
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }
        if (! $timestamp || $signatures === []) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    private function verifyPaypalSignature(Request $request): bool
    {
        $config = $this->gatewayConfig('paypal');
        $clientId = trim((string) ($config['paypal_client_id'] ?? ''));
        $clientSecret = trim((string) ($config['paypal_client_secret'] ?? ''));
        $webhookId = trim((string) ($config['paypal_webhook_id'] ?? ''));
        if ($clientId === '' || $clientSecret === '' || $webhookId === '') {
            return false;
        }
        $headers = [
            'auth_algo' => (string) $request->header('PAYPAL-AUTH-ALGO'),
            'cert_url' => (string) $request->header('PAYPAL-CERT-URL'),
            'transmission_id' => (string) $request->header('PAYPAL-TRANSMISSION-ID'),
            'transmission_sig' => (string) $request->header('PAYPAL-TRANSMISSION-SIG'),
            'transmission_time' => (string) $request->header('PAYPAL-TRANSMISSION-TIME'),
        ];
        if (in_array('', $headers, true)) {
            return false;
        }
        $base = strtolower((string) ($config['paypal_mode'] ?? 'live')) === 'sandbox'
            ? 'https://api-m.sandbox.paypal.com'
            : 'https://api-m.paypal.com';
        try {
            $token = Http::asForm()->withBasicAuth($clientId, $clientSecret)->timeout(15)
                ->post($base.'/v1/oauth2/token', ['grant_type' => 'client_credentials'])
                ->json('access_token');
            if (! $token) {
                return false;
            }
            $verification = Http::withToken($token)->timeout(15)
                ->post($base.'/v1/notifications/verify-webhook-signature', $headers + [
                    'webhook_id' => $webhookId,
                    'webhook_event' => $request->all(),
                ])
                ->json('verification_status');

            return strtoupper((string) $verification) === 'SUCCESS';
        } catch (\Throwable) {
            return false;
        }
    }

    private function verifyStoreToken(Request $request): bool
    {
        $expected = trim((string) setting('store_webhook_token', ''));
        $provided = (string) ($request->query('token') ?? $request->header('X-Store-Token', ''));
        if ($expected === '' || $provided === '') {
            return false;
        }

        return hash_equals($expected, $provided);
    }
}
