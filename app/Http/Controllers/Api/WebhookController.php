<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\PaystackService;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function stripe(Request $request)
    {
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
        $expected = setting('flutterwave_webhook_hash', '');
        $provided = $request->header('verif-hash');
        if ($expected && $provided && !hash_equals((string) $expected, (string) $provided)) {
            return response()->json(['status' => 'invalid signature'], 401);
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
}
