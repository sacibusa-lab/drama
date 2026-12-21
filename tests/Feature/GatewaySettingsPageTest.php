<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SettingStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GatewaySettingsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Gateway Admin';
        $admin->username = 'gateway_admin_' . Str::lower(Str::random(5));
        $admin->email = 'gateway_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function configure(array $gateways): void
    {
        setting_put('payment_gateways', json_encode($gateways));
        SettingStore::flush();
    }

    private function demoConfig(): array
    {
        return [
            'paystack' => ['enabled' => true, 'platforms' => ['web'], 'paystack_secret_key' => 'sk_test_x', 'paystack_public_key' => 'pk_test_x'],
            'stripe' => ['enabled' => true, 'platforms' => ['web', 'android'], 'stripe_secret_key' => 'sk_test_x', 'stripe_webhook_secret' => 'whsec_x'],
            'paypal' => ['enabled' => true, 'platforms' => ['web', 'android'], 'paypal_mode' => 'sandbox', 'paypal_webhook_id' => 'wh', 'paypal_client_id' => 'cid', 'paypal_client_secret' => 'csec'],
            'flutterwave' => ['enabled' => true, 'platforms' => ['web', 'android'], 'flutterwave_secret_key' => 'flw', 'flutterwave_webhook_hash' => 'hash'],
            'razorpay' => ['enabled' => true, 'platforms' => ['web', 'android'], 'razorpay_key_id' => 'rzp', 'razorpay_key_secret' => 'rzpsec', 'razorpay_webhook_secret' => 'rzpwh'],
            'google_play' => ['enabled' => true, 'platforms' => ['android']],
            'app_store' => ['enabled' => true, 'platforms' => ['ios'], 'app_store_shared_secret' => 'shh'],
            'deep_link' => ['deep_link_scheme' => 'dramereel'],
        ];
    }

    public function test_page_renders_gateway_layout_kpis_and_panels(): void
    {
        $this->configure($this->demoConfig());

        $response = $this->actingAs($this->makeAdmin())->get('/payments/gateways');

        $response->assertOk()
            ->assertSee('Payment Gateways')
            ->assertSee('Connect payment providers, choose where each one appears and keep your webhooks in sync.')
            ->assertSee('<span>Enabled</span>', false)
            ->assertSee('<b>7<em>/ 7</em></b>', false)
            ->assertSee('<b class="is-ok">6</b>', false)
            ->assertSee('<b class="is-warn">1</b>', false)
            ->assertSee('aria-label="Gateways"', false)
            ->assertSee('<div class="pg-nav-group">Web checkout</div>', false)
            ->assertSee('<div class="pg-nav-group">In-app stores</div>', false)
            ->assertSee(":class=\"tab === 'paystack' && 'is-active'\" @click=\"go('paystack')\"", false)
            ->assertSee('Cards, Apple Pay and Google Pay on the web checkout.')
            ->assertSee('PayPal balance and cards through PayPal Checkout.')
            ->assertSee('Cards, bank transfer, USSD and mobile money through Paystack Checkout.')
            ->assertSee('In-app purchases inside the Android app.')
            ->assertSee('In-app purchases inside the iOS app.')
            ->assertSee('Choose where customers can pay with Stripe.')
            ->assertSee('Saved to your server environment. Leave a secret empty to keep the current value.')
            ->assertSee('Add this URL in the provider dashboard so payments are confirmed automatically.')
            ->assertSee('Verification endpoint')
            ->assertSee('Step-by-step: where to find each value.')
            ->assertSee('Where to get these values')
            ->assertSee('Changes apply right after saving.')
            ->assertSee('Save Stripe')
            ->assertSee('Save PayPal')
            ->assertSee('Save Flutterwave')
            ->assertSee('Save Razorpay')
            ->assertSee('Save Paystack')
            ->assertSee('Save Google Play Billing')
            ->assertSee('Save Apple In-App Purchase')
            ->assertSee('App deep link scheme')
            ->assertSee('<code class="pg-tag">dramereel://</code>', false)
            ->assertSee('Web checkout return links open the app with this scheme.')
            ->assertSee('<option value="sandbox" selected>sandbox</option>', false)
            ->assertSee('pg-logo-dark', false)
            ->assertSee('payments_gateway_tab')
            ->assertSee('.pg-nav-item.is-active', false)
            ->assertSee('action="/payments/gateways/env"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="provider" value="paystack"', false)
            ->assertSee('name="provider" value="deep_link"', false)
            ->assertSee(url('/api/webhooks/paystack'))
            ->assertSee(url('/api/webhooks/stripe'))
            ->assertSee(url('/api/webhooks/paypal'))
            ->assertSee(url('/api/webhooks/flutterwave'))
            ->assertSee(url('/api/webhooks/razorpay'))
            ->assertSee(url('/api/v1/payments/google-play/verify'))
            ->assertSee(url('/api/v1/payments/app-store/verify'))
            ->assertSee(url('/api/webhooks/store/app-store'))
            ->assertSee('type="password" :type="show ? \'text\' : \'password\'" name="stripe_secret_key" value="sk_test_x"', false)
            ->assertSee('type="password" :type="show ? \'text\' : \'password\'" name="paystack_secret_key" value="sk_test_x"', false)
            ->assertSee('type="password" :type="show ? \'text\' : \'password\'" name="app_store_shared_secret" value="shh"', false)
            ->assertSee('data-lucide="eye"', false)
            ->assertSee('data-lucide="eye-off"', false)
            ->assertSee('placeholder="Configured (hidden)"', false)
            ->assertSee('name="google_play_package_name" value=""', false)
            ->assertSee('name="app_store_bundle_id" value=""', false)
            ->assertSee('name="google_play_service_account_json_base64"', false);
    }

    public function test_missing_required_keys_show_alert_and_needs_setup_state(): void
    {
        $this->configure($this->demoConfig());

        $response = $this->actingAs($this->makeAdmin())->get('/payments/gateways');

        $response->assertOk()
            ->assertSee('pg-state-pill is-setup', false)
            ->assertSee('Missing required keys')
            ->assertSee('GOOGLE_PLAY_PACKAGE_NAME, GOOGLE_PLAY_SERVICE_ACCOUNT_JSON_BASE64')
            ->assertSee('pg-state is-setup', false);
    }

    public function test_kpis_and_states_reflect_disabled_and_partially_configured_gateways(): void
    {
        $this->configure([
            'paystack' => ['enabled' => true, 'platforms' => ['web']],
            'stripe' => ['enabled' => true, 'platforms' => ['web'], 'stripe_secret_key' => 'sk_test_x'],
            'paypal' => ['enabled' => false, 'platforms' => ['web']],
            'flutterwave' => ['enabled' => false, 'platforms' => ['web']],
            'razorpay' => ['enabled' => false, 'platforms' => ['web']],
            'google_play' => ['enabled' => true, 'platforms' => ['android'], 'google_play_package_name' => 'com.example.app'],
            'app_store' => ['enabled' => true, 'platforms' => ['ios'], 'app_store_shared_secret' => 'shh'],
            'deep_link' => ['deep_link_scheme' => 'dramereel'],
        ]);

        $response = $this->actingAs($this->makeAdmin())->get('/payments/gateways');

        $response->assertOk()
            ->assertSee('<b>4<em>/ 7</em></b>', false)
            ->assertSee('<b class="is-ok">1</b>', false)
            ->assertSee('<b class="is-warn">3</b>', false)
            ->assertSee('PAYSTACK_SECRET_KEY, PAYSTACK_PUBLIC_KEY')
            ->assertSee('STRIPE_WEBHOOK_SECRET')
            ->assertSee('GOOGLE_PLAY_SERVICE_ACCOUNT_JSON_BASE64')
            ->assertDontSee('PAYPAL_CLIENT_SECRET')
            ->assertSee('<span class="pg-state pg-state-pill"><i></i>Disabled</span>', false)
            ->assertSee('placeholder="Not configured"', false)
            ->assertSee('name="enabled" value="1" >', false);
    }

    public function test_saving_paystack_credentials_persists_and_blank_secrets_are_kept(): void
    {
        $admin = $this->makeAdmin();
        $this->configure($this->demoConfig());

        $this->actingAs($admin)
            ->post('/payments/gateways/env', [
                'provider' => 'paystack',
                'enabled' => '1',
                'platforms' => ['web', 'android'],
                'paystack_secret_key' => 'sk_test_123',
                'paystack_public_key' => 'pk_test_456',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Paystack gateway settings saved.');

        SettingStore::flush();
        $cfg = payment_gateways_config()['paystack'];
        $this->assertTrue($cfg['enabled']);
        $this->assertSame(['web', 'android'], $cfg['platforms']);
        $this->assertSame('sk_test_123', $cfg['paystack_secret_key']);
        $this->assertSame('pk_test_456', $cfg['paystack_public_key']);

        $this->actingAs($admin)
            ->post('/payments/gateways/env', [
                'provider' => 'paystack',
                'platforms' => ['web'],
                'paystack_secret_key' => '',
                'paystack_public_key' => '',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Paystack gateway settings saved.');

        SettingStore::flush();
        $cfg = payment_gateways_config()['paystack'];
        $this->assertFalse($cfg['enabled']);
        $this->assertSame(['web'], $cfg['platforms']);
        $this->assertSame('sk_test_123', $cfg['paystack_secret_key']);
        $this->assertSame('pk_test_456', $cfg['paystack_public_key']);
    }

    public function test_secret_fields_are_prefilled_masked_inputs_with_reveal_toggle(): void
    {
        $this->configure([
            'stripe' => ['enabled' => true, 'platforms' => ['web'], 'stripe_secret_key' => 'sk_live_stored', 'stripe_webhook_secret' => 'whsec_stored'],
            'paystack' => ['enabled' => true, 'platforms' => ['web'], 'paystack_secret_key' => 'sk_test_pay', 'paystack_public_key' => 'pk_test_pay'],
            'paypal' => ['enabled' => false, 'platforms' => ['web']],
            'flutterwave' => ['enabled' => false, 'platforms' => ['web']],
            'razorpay' => ['enabled' => false, 'platforms' => ['web']],
            'google_play' => ['enabled' => false, 'platforms' => ['android']],
            'app_store' => ['enabled' => false, 'platforms' => ['ios']],
            'deep_link' => ['deep_link_scheme' => 'dramereel'],
        ]);

        $response = $this->actingAs($this->makeAdmin())->get('/payments/gateways');

        $response->assertOk()
            ->assertSee('type="password" :type="show ? \'text\' : \'password\'" name="stripe_secret_key" value="sk_live_stored"', false)
            ->assertSee('type="password" :type="show ? \'text\' : \'password\'" name="stripe_webhook_secret" value="whsec_stored"', false)
            ->assertSee('type="password" :type="show ? \'text\' : \'password\'" name="paystack_secret_key" value="sk_test_pay"', false)
            ->assertSee('type="password" :type="show ? \'text\' : \'password\'" name="paystack_public_key" value="pk_test_pay"', false)
            ->assertDontSee('name="paystack_secret_key" value=""', false)
            ->assertSee('class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value"', false)
            ->assertSee('x-data="{ show: false }"', false)
            ->assertSee('@click="show = !show"', false)
            ->assertSee('<i data-lucide="eye" x-show="!show"></i>', false)
            ->assertSee('<i data-lucide="eye-off" x-show="show" x-cloak></i>', false)
            ->assertSee('autocomplete="off"', false);
    }

    public function test_deep_link_scheme_and_unknown_provider_handling(): void
    {
        $admin = $this->makeAdmin();
        $this->configure($this->demoConfig());

        $this->actingAs($admin)
            ->post('/payments/gateways/env', [
                'provider' => 'deep_link',
                'deep_link_scheme' => 'my app!!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Deep link scheme saved.');

        SettingStore::flush();
        $this->assertSame('myapp', payment_gateways_config()['deep_link']['deep_link_scheme']);

        $this->actingAs($admin)
            ->post('/payments/gateways/env', ['provider' => 'bitcoin'])
            ->assertRedirect()
            ->assertSessionHas('error', 'Unknown payment provider.');
    }
}
