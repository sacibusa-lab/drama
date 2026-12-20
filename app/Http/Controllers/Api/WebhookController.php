<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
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
}
