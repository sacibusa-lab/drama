<?php

namespace Tests\Feature;

use App\Models\CoinPackage;
use App\Models\MembershipPackage;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PaystackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaystackPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function configurePaystack(string $secret = 'sk_test_paystack_secret'): void
    {
        setting_put('payment_gateways', json_encode([
            'paystack' => [
                'enabled' => true,
                'platforms' => ['web'],
                'paystack_secret_key' => $secret,
                'paystack_public_key' => 'pk_test_paystack_public',
            ],
        ]));
    }

    private function makeUser(int $coins = 0): User
    {
        $user = new User();
        $user->name = 'Paystack Test User';
        $user->username = 'paystack_' . Str::lower(Str::random(6));
        $user->email = 'paystack_' . Str::lower(Str::random(8)) . '@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-' . strtoupper(Str::random(6));
        $user->role = 'user';
        $user->coins = $coins;
        $user->referral_code = $user->uid;
        $user->save();
        return $user;
    }

    private function makeTransaction(User $user, float $amount = 5, int $coins = 100): Transaction
    {
        return Transaction::create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->id,
            'type' => 'coins',
            'package_name' => 'Pack 100 coins',
            'coins' => $coins,
            'amount' => $amount,
            'currency' => 'USD',
            'gateway' => 'paystack',
            'status' => 'pending',
            'provider_ref' => (string) Str::ulid(),
            'payload' => ['checkout' => 'paystack'],
        ]);
    }

    public function test_paystack_webhook_with_valid_signature_marks_order_paid_and_credits_coins(): void
    {
        $this->configurePaystack();
        $user = $this->makeUser(10);
        $tx = $this->makeTransaction($user);

        $raw = json_encode([
            'event' => 'charge.success',
            'data' => [
                'id' => 987654321,
                'reference' => $tx->id,
                'status' => 'success',
                'amount' => 500,
                'currency' => 'USD',
                'channel' => 'card',
            ],
        ]);
        $signature = hash_hmac('sha512', $raw, 'sk_test_paystack_secret');

        $response = $this->call('POST', '/api/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
        ], $raw);

        $response->assertStatus(200)->assertJson(['received' => true]);
        $this->assertSame('paid', $tx->fresh()->status);
        $this->assertSame('987654321', $tx->fresh()->provider_payment_id);
        $this->assertSame(110, (int) $user->fresh()->coins);
    }

    public function test_paystack_webhook_rejects_invalid_signature(): void
    {
        $this->configurePaystack();
        $user = $this->makeUser(10);
        $tx = $this->makeTransaction($user);

        $raw = json_encode([
            'event' => 'charge.success',
            'data' => ['id' => 1, 'reference' => $tx->id, 'status' => 'success', 'amount' => 500, 'currency' => 'USD'],
        ]);

        $response = $this->call('POST', '/api/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => 'invalid-signature',
        ], $raw);

        $response->assertStatus(401);
        $this->assertSame('pending', $tx->fresh()->status);
        $this->assertSame(10, (int) $user->fresh()->coins);
    }

    public function test_checkout_redirects_to_paystack_authorization_url(): void
    {
        $this->configurePaystack();
        $user = $this->makeUser();
        $package = CoinPackage::create([
            'code' => 'coins_test_100',
            'name' => 'Pack 100 coins',
            'coins' => 100,
            'price_amount' => 5,
            'price_currency' => 'USD',
            'is_active' => true,
        ]);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'message' => 'Authorization URL created',
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/test123',
                    'access_code' => 'test123',
                    'reference' => 'ref123',
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->post('/wallet/checkout', [
                'item_type' => 'coins',
                'item_id' => $package->id,
                'gateway' => 'paystack',
            ])
            ->assertRedirect();

        $tx = Transaction::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('paystack', $tx->gateway);
        $this->assertSame('pending', $tx->status);

        $this->actingAs($user)
            ->get('/wallet/pay/' . $tx->id)
            ->assertRedirect('https://checkout.paystack.com/test123');

        Http::assertSent(function ($request) use ($tx, $user) {
            return str_ends_with($request->url(), '/transaction/initialize')
                && $request['email'] === $user->email
                && (int) $request['amount'] === 500
                && $request['reference'] === $tx->id
                && $request['callback_url'] === route('wallet.paystack.callback');
        });
    }

    public function test_callback_verifies_payment_and_credits_account(): void
    {
        $this->configurePaystack();
        $user = $this->makeUser(10);
        $tx = $this->makeTransaction($user);

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'message' => 'Verification successful',
                'data' => [
                    'id' => 555666777,
                    'status' => 'success',
                    'reference' => $tx->id,
                    'amount' => 500,
                    'currency' => 'USD',
                    'channel' => 'card',
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get('/wallet/paystack/callback?reference=' . $tx->id . '&trxref=' . $tx->id)
            ->assertRedirect('/wallet');

        $this->assertSame('paid', $tx->fresh()->status);
        $this->assertSame('555666777', $tx->fresh()->provider_payment_id);
        $this->assertSame(110, (int) $user->fresh()->coins);
    }

    public function test_callback_rejects_underpaid_order(): void
    {
        $this->configurePaystack();
        $user = $this->makeUser(10);
        $tx = $this->makeTransaction($user, 5, 100);

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 1,
                    'status' => 'success',
                    'reference' => $tx->id,
                    'amount' => 100,
                    'currency' => 'USD',
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get('/wallet/paystack/callback?reference=' . $tx->id)
            ->assertRedirect('/wallet');

        $this->assertSame('pending', $tx->fresh()->status);
        $this->assertSame(10, (int) $user->fresh()->coins);
    }

    public function test_manual_complete_endpoint_cannot_mark_paystack_order_paid(): void
    {
        $this->configurePaystack();
        $user = $this->makeUser(10);
        $tx = $this->makeTransaction($user);

        $this->actingAs($user)
            ->post('/wallet/pay/' . $tx->id . '/complete')
            ->assertRedirect('/wallet');

        $this->assertSame('pending', $tx->fresh()->status);
        $this->assertSame(10, (int) $user->fresh()->coins);
    }

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Payments Admin';
        $admin->username = 'payments_admin_' . Str::lower(Str::random(5));
        $admin->email = 'payments_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function fakePaystackBalance(array $currencies = ['NGN']): void
    {
        Http::fake([
            'api.paystack.co/balance' => Http::response([
                'status' => true,
                'message' => 'Balances retrieved',
                'data' => array_map(fn ($code) => ['currency' => $code, 'balance' => 0], $currencies),
            ], 200),
        ]);
    }

    public function test_detects_the_currency_a_paystack_merchant_can_charge_in(): void
    {
        $this->configurePaystack();
        $this->fakePaystackBalance(['NGN']);

        $result = PaystackService::detectMerchantCurrencies();

        $this->assertTrue($result['status']);
        $this->assertSame(['NGN'], $result['currencies']);
        $this->assertSame(['NGN'], PaystackService::merchantCurrencies());
        $this->assertNotNull(PaystackService::merchantCheckedAt());
    }

    public function test_initialize_explains_a_currency_rejection_using_the_merchant_currency(): void
    {
        $this->configurePaystack();
        $user = $this->makeUser();
        $tx = $this->makeTransaction($user);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => false,
                'message' => 'Currency not supported by merchant',
            ], 400),
            'api.paystack.co/balance' => Http::response([
                'status' => true,
                'data' => [['currency' => 'NGN', 'balance' => 0]],
            ], 200),
        ]);

        $result = PaystackService::initialize($tx, 'http://localhost/wallet/paystack/callback', $user->email);

        $this->assertFalse($result['status']);
        $this->assertStringContainsString('does not accept USD', $result['message']);
        $this->assertStringContainsString('NGN', $result['message']);
        $this->assertStringContainsString('Payment Gateways', $result['message']);
        $this->assertSame(['NGN'], PaystackService::merchantCurrencies());
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/transaction/initialize') && $request['currency'] === 'USD');
    }

    public function test_admin_can_check_paystack_currency_and_switch_the_store_to_it(): void
    {
        $this->configurePaystack();
        $admin = $this->makeAdmin();
        setting_put('currency', 'USD');
        setting_put('store_currency', 'USD');
        $coin = CoinPackage::create([
            'code' => 'coins_usd_100', 'name' => 'Pack 100 coins', 'coins' => 100,
            'price_amount' => 5, 'price_currency' => 'USD', 'is_active' => true,
        ]);
        $vip = MembershipPackage::create([
            'code' => 'vip_usd_30', 'name' => 'Vip 30 day', 'days' => 30,
            'amount' => 20, 'currency' => 'USD', 'is_active' => true,
        ]);
        $this->fakePaystackBalance(['NGN']);

        $this->actingAs($admin)
            ->post('/payments/gateways/paystack/currency-check')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(['USD'], PaystackService::currencyMismatches());

        $this->actingAs($admin)
            ->get('/payments/gateways')
            ->assertOk()
            ->assertSee('Check Paystack currency')
            ->assertSee('Switch to NGN')
            ->assertSee('/payments/gateways/paystack/currency-apply');

        $this->actingAs($admin)
            ->post('/payments/gateways/paystack/currency-apply', ['currency' => 'NGN'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('NGN', setting('currency'));
        $this->assertSame('NGN', setting('store_currency'));
        $this->assertSame('NGN', $coin->fresh()->price_currency);
        $this->assertSame('NGN', $vip->fresh()->currency);
        $this->assertEquals(5, (float) $coin->fresh()->price_amount);
        $this->assertSame([], PaystackService::currencyMismatches());
    }

    public function test_admin_cannot_switch_the_store_to_a_currency_paystack_rejects(): void
    {
        $this->configurePaystack();
        $admin = $this->makeAdmin();
        setting_put('currency', 'NGN');
        setting_put('store_currency', 'NGN');
        setting_put('paystack_merchant_currencies', json_encode(['NGN']));

        $this->actingAs($admin)
            ->post('/payments/gateways/paystack/currency-apply', ['currency' => 'USD'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('NGN', setting('currency'));
    }

    public function test_checkout_stops_before_paystack_when_the_merchant_cannot_charge_the_currency(): void
    {
        $this->configurePaystack();
        $user = $this->makeUser();
        $tx = $this->makeTransaction($user);
        setting_put('paystack_merchant_currencies', json_encode(['NGN']));
        Http::fake();

        $this->actingAs($user)
            ->get('/wallet/pay/' . $tx->id)
            ->assertRedirect('/wallet')
            ->assertSessionHas('error');

        $this->assertSame('pending', $tx->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_callback_does_not_credit_a_payment_made_in_another_currency(): void
    {
        $this->configurePaystack();
        $user = $this->makeUser(10);
        $tx = $this->makeTransaction($user);

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 555666777,
                    'status' => 'success',
                    'reference' => $tx->id,
                    'amount' => 500,
                    'currency' => 'NGN',
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get('/wallet/paystack/callback?reference=' . $tx->id)
            ->assertRedirect('/wallet')
            ->assertSessionHas('error');

        $this->assertSame('pending', $tx->fresh()->status);
        $this->assertSame(10, (int) $user->fresh()->coins);
    }

    public function test_webhook_ignores_a_charge_made_in_another_currency(): void
    {
        $this->configurePaystack();
        $user = $this->makeUser(10);
        $tx = $this->makeTransaction($user);

        $raw = json_encode([
            'event' => 'charge.success',
            'data' => [
                'id' => 987654321,
                'reference' => $tx->id,
                'status' => 'success',
                'amount' => 500,
                'currency' => 'NGN',
            ],
        ]);
        $signature = hash_hmac('sha512', $raw, 'sk_test_paystack_secret');

        $this->call('POST', '/api/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $signature,
        ], $raw)->assertStatus(200);

        $this->assertSame('pending', $tx->fresh()->status);
        $this->assertSame(10, (int) $user->fresh()->coins);
    }
}
