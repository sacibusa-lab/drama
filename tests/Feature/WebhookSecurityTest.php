<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebhookSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function gatewayConfig(array $gateways): void
    {
        setting_put('payment_gateways', json_encode($gateways));
    }

    private function pendingTransaction(): Transaction
    {
        $user = new User();
        $user->name = 'Webhook User';
        $user->username = 'webhook_'.Str::lower(Str::random(5));
        $user->email = 'webhook_'.Str::lower(Str::random(6)).'@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-'.Str::upper(Str::random(6));
        $user->role = 'user';
        $user->coins = 0;
        $user->referral_code = $user->uid;
        $user->save();

        return Transaction::create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->id,
            'type' => 'coins',
            'package_name' => 'Pack 100 coins',
            'coins' => 100,
            'amount' => 5,
            'currency' => 'NGN',
            'gateway' => 'stripe',
            'status' => 'pending',
            'provider_ref' => (string) Str::ulid(),
            'payload' => [],
        ]);
    }

    public function test_stripe_webhook_requires_a_valid_signature(): void
    {
        $this->gatewayConfig(['stripe' => ['enabled' => true, 'stripe_webhook_secret' => 'whsec_test']]);
        $tx = $this->pendingTransaction();
        $body = json_encode(['type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'evt_1', 'metadata' => ['transaction_id' => $tx->id]]]]);

        $this->call('POST', '/api/webhooks/stripe', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(401);
        $this->assertSame('pending', $tx->fresh()->status);

        // Signature for a different secret must also be rejected.
        $timestamp = time();
        $wrong = hash_hmac('sha256', $timestamp.'.'.$body, 'whsec_other');
        $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$wrong,
        ], $body)->assertStatus(401);
        $this->assertSame('pending', $tx->fresh()->status);

        $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'whsec_test');
        $this->call('POST', '/api/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$signature,
        ], $body)->assertOk();
        $this->assertSame('paid', $tx->fresh()->status);
    }

    public function test_razorpay_webhook_requires_a_valid_signature(): void
    {
        $this->gatewayConfig(['razorpay' => ['enabled' => true, 'razorpay_webhook_secret' => 'rzp_secret']]);
        $tx = $this->pendingTransaction();
        $body = json_encode(['payload' => ['payment' => ['entity' => ['id' => 'pay_1', 'notes' => ['transaction_id' => $tx->id]]]]]);

        $this->call('POST', '/api/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(401);
        $this->assertSame('pending', $tx->fresh()->status);

        $signature = hash_hmac('sha256', $body, 'rzp_secret');
        $this->call('POST', '/api/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $body)->assertOk();
        $this->assertSame('paid', $tx->fresh()->status);
    }

    public function test_flutterwave_webhook_rejects_when_hash_is_missing_or_wrong(): void
    {
        $tx = $this->pendingTransaction();
        $body = json_encode(['data' => ['tx_ref' => $tx->id, 'status' => 'successful', 'id' => 99]]);

        // No hash configured → reject (fail closed).
        $this->gatewayConfig(['flutterwave' => ['enabled' => true]]);
        $this->call('POST', '/api/webhooks/flutterwave', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(401);

        $this->gatewayConfig(['flutterwave' => ['enabled' => true, 'flutterwave_webhook_hash' => 'flw-hash']]);
        $this->call('POST', '/api/webhooks/flutterwave', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_VERIF_HASH' => 'wrong',
        ], $body)->assertStatus(401);
        $this->assertSame('pending', $tx->fresh()->status);

        $this->call('POST', '/api/webhooks/flutterwave', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_VERIF_HASH' => 'flw-hash',
        ], $body)->assertOk();
        $this->assertSame('paid', $tx->fresh()->status);
    }

    public function test_paypal_webhook_is_verified_with_paypal(): void
    {
        $tx = $this->pendingTransaction();
        $payload = ['event_type' => 'PAYMENT.CAPTURE.COMPLETED', 'resource' => ['id' => 'CAP-1', 'custom_id' => $tx->id]];
        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYPAL_AUTH_ALGO' => 'SHA256withRSA',
            'HTTP_PAYPAL_CERT_URL' => 'https://api.paypal.com/cert.pem',
            'HTTP_PAYPAL_TRANSMISSION_ID' => 'trans-1',
            'HTTP_PAYPAL_TRANSMISSION_SIG' => 'sig',
            'HTTP_PAYPAL_TRANSMISSION_TIME' => '2026-12-25T00:00:00Z',
        ];

        // No PayPal credentials → reject.
        $this->gatewayConfig(['paypal' => ['enabled' => true]]);
        $this->call('POST', '/api/webhooks/paypal', [], [], [], $headers, json_encode($payload))->assertStatus(401);

        $this->gatewayConfig(['paypal' => [
            'enabled' => true, 'paypal_mode' => 'live', 'paypal_client_id' => 'cid',
            'paypal_client_secret' => 'csecret', 'paypal_webhook_id' => 'wh-1',
        ]]);
        Http::fake([
            'api-m.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'tok'], 200),
            'api-m.paypal.com/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
        ]);

        $this->call('POST', '/api/webhooks/paypal', [], [], [], $headers, json_encode($payload))->assertOk();
        $this->assertSame('paid', $tx->fresh()->status);
    }

    public function test_store_webhooks_require_the_token(): void
    {
        $tx = $this->pendingTransaction();
        setting_put('store_webhook_token', 'store-token-123');

        $this->postJson('/api/webhooks/store/google-play', ['transaction_id' => $tx->id])->assertStatus(401);
        $this->assertSame('pending', $tx->fresh()->status);

        $this->postJson('/api/webhooks/store/google-play?token=wrong', ['transaction_id' => $tx->id])->assertStatus(401);

        $this->postJson('/api/webhooks/store/google-play?token=store-token-123', ['transaction_id' => $tx->id])->assertOk();
        $this->assertSame('paid', $tx->fresh()->status);

        // An empty configured token rejects everything instead of allowing everything.
        setting_put('store_webhook_token', '');
        $this->postJson('/api/webhooks/store/app-store?token=', ['transaction_id' => $tx->id])->assertStatus(401);
    }

    public function test_store_purchase_verification_fails_closed_when_not_configured(): void
    {
        $user = new User();
        $user->name = 'Store User';
        $user->username = 'store_'.Str::lower(Str::random(5));
        $user->email = 'store_'.Str::lower(Str::random(6)).'@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-'.Str::upper(Str::random(6));
        $user->role = 'user';
        $user->coins = 0;
        $user->referral_code = $user->uid;
        $user->save();
        \App\Models\CoinPackage::create(['code' => 'coins_store_100', 'name' => 'Pack 100 coins', 'coins' => 100, 'price_amount' => 5, 'price_currency' => 'NGN', 'is_active' => true]);
        $token = $user->createToken('test')->plainTextToken;

        $this->postJson('/api/v1/payments/google-play/verify', [
            'package_code' => 'coins_store_100', 'product_id' => 'coins_store_100', 'purchase_token' => 'any-token',
        ], [
            'X-App-Key' => 'ViralStories_android_d24d914ee0526a1114a533ab1bbaa156',
            'X-App-Platform' => 'android',
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.$token,
        ])->assertStatus(422);

        $this->assertSame(0, (int) $user->fresh()->coins);
    }
}
