<?php

namespace Tests\Feature;

use App\Models\CoinPackage;
use App\Models\MembershipPackage;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrdersPagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Orders Admin';
        $admin->username = 'orders_admin_' . Str::lower(Str::random(5));
        $admin->email = 'orders_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function makeCustomer(string $name, string $email): User
    {
        $user = new User();
        $user->name = $name;
        $user->username = Str::lower(Str::random(8));
        $user->email = $email;
        $user->password = 'secret-password';
        $user->uid = 'DR-' . Str::upper(Str::random(6));
        $user->role = 'user';
        $user->coins = 0;
        $user->referral_code = $user->uid;
        $user->save();

        return $user;
    }

    private function makeCoinPackage(): CoinPackage
    {
        $pkg = new CoinPackage();
        $pkg->code = 'coins_350';
        $pkg->name = 'Pack 300 coins';
        $pkg->coins = 350;
        $pkg->price_amount = 6;
        $pkg->price_currency = 'USD';
        $pkg->is_active = true;
        $pkg->sort_order = 0;
        $pkg->save();

        return $pkg;
    }

    private function makeMembershipPackage(): MembershipPackage
    {
        $pkg = new MembershipPackage();
        $pkg->code = 'vip_7_days';
        $pkg->name = 'Vip 7 day';
        $pkg->days = 7;
        $pkg->amount = 5;
        $pkg->currency = 'USD';
        $pkg->is_active = true;
        $pkg->sort_order = 0;
        $pkg->save();

        return $pkg;
    }

    private function makeTransaction(User $user, array $overrides = []): Transaction
    {
        return Transaction::create(array_merge([
            'id' => (string) Str::ulid(),
            'user_id' => $user->id,
            'type' => 'coins',
            'package_name' => 'Pack 300 coins',
            'coins' => 350,
            'amount' => 6,
            'currency' => 'USD',
            'gateway' => 'flutterwave',
            'status' => 'pending',
            'provider_ref' => 'FLUTTERWAVE-' . Str::upper(Str::random(10)),
            'payload' => ['checkout' => 'local-demo'],
        ], $overrides));
    }

    public function test_orders_list_renders_filters_columns_and_rows(): void
    {
        $pkg = $this->makeCoinPackage();
        $customer = $this->makeCustomer('sbhshs snhsh', 'rahul@example.com');
        $pending = $this->makeTransaction($customer, ['package_id' => $pkg->id, 'gateway' => 'flutterwave', 'status' => 'pending']);
        $paid = $this->makeTransaction($customer, ['package_id' => $pkg->id, 'gateway' => 'stripe', 'status' => 'paid', 'amount' => 350, 'coins' => 50000, 'package_name' => 'Pack 50000 coins', 'provider_ref' => 'STRIPE-XYZ']);
        $this->makeTransaction($customer, ['package_id' => $pkg->id, 'gateway' => 'paystack', 'status' => 'failed']);

        $response = $this->actingAs($this->makeAdmin())->get('/payments/orders');

        $response->assertOk()
            ->assertSee('Payment Orders')
            ->assertSee('Monitor payment lifecycle and coin credits.')
            ->assertSee('Search order id / reference / user...')
            ->assertSee('All Providers')
            ->assertSee('<option value="stripe" >stripe</option>', false)
            ->assertSee('<option value="paystack" >paystack</option>', false)
            ->assertSee('<option value="google_play" >google_play</option>', false)
            ->assertSee('All Status')
            ->assertSee('<option value="pending" >pending</option>', false)
            ->assertSee('Filter')
            ->assertSee('Order')
            ->assertSee('User')
            ->assertSee('Package')
            ->assertSee('Provider')
            ->assertSee('Status')
            ->assertSee('Coins')
            ->assertSee('Amount')
            ->assertSee('Created')
            ->assertSee('Actions')
            ->assertSee($pending->id)
            ->assertSee($paid->id)
            ->assertSee('sbhshs snhsh')
            ->assertSee('coins_350')
            ->assertSee('50,000')
            ->assertSee('350.00 USD')
            ->assertSee('6.00 USD')
            ->assertSee('bg-slate-50 dark:bg-zinc-950 text-slate-600 dark:text-zinc-500 border-slate-200 dark:border-zinc-800">pending', false)
            ->assertSee('bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/60">paid', false)
            ->assertSee('bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-800/60">failed', false)
            ->assertSee(url('/payments/orders/' . $pending->id) . '#status')
            ->assertSee(url('/wallet/transactions/' . $paid->id . '/invoice'))
            ->assertSee("onsubmit=\"return confirm('Delete this order permanently? This cannot be undone.');\"", false)
            ->assertSee('title="View Order"', false)
            ->assertSee('title="Change Status"', false)
            ->assertSee('title="Delete Order"', false);
    }

    public function test_orders_can_be_filtered_and_searched(): void
    {
        $pkg = $this->makeCoinPackage();
        $customer = $this->makeCustomer('Filter User', 'filter@example.com');
        $stripePaid = $this->makeTransaction($customer, ['package_id' => $pkg->id, 'gateway' => 'stripe', 'status' => 'paid']);
        $paystackPending = $this->makeTransaction($customer, ['package_id' => $pkg->id, 'gateway' => 'paystack', 'status' => 'pending']);

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get('/payments/orders?provider=stripe')
            ->assertOk()
            ->assertSee($stripePaid->id)
            ->assertDontSee($paystackPending->id);

        $this->actingAs($admin)
            ->get('/payments/orders?status=pending')
            ->assertOk()
            ->assertSee($paystackPending->id)
            ->assertDontSee($stripePaid->id);

        $this->actingAs($admin)
            ->get('/payments/orders?search=filter@example.com')
            ->assertOk()
            ->assertSee($stripePaid->id)
            ->assertSee($paystackPending->id);
    }

    public function test_order_detail_page_renders_summary_package_user_and_payload(): void
    {
        $coinPkg = $this->makeCoinPackage();
        $customer = $this->makeCustomer('sbhshs snhsh', 'rahul@example.com');
        $tx = $this->makeTransaction($customer, [
            'package_id' => $coinPkg->id,
            'gateway' => 'flutterwave',
            'status' => 'pending',
            'provider_ref' => 'FLUTTERWAVE-ABC',
            'payload' => ['status' => 'success', 'data' => ['link' => 'https://checkout.example/abc']],
        ]);

        $response = $this->actingAs($this->makeAdmin())->get('/payments/orders/' . $tx->id);

        $response->assertOk()
            ->assertSee('Payment Order Details')
            ->assertSee('ID: ' . $tx->id)
            ->assertSee('Order #' . $tx->id)
            ->assertSee('Summary')
            ->assertSee('Order ID')
            ->assertSee('Provider Ref')
            ->assertSee('FLUTTERWAVE-ABC')
            ->assertSee('Provider / Status')
            ->assertSee('Provider Order ID')
            ->assertSee('Provider Payment ID')
            ->assertSee('6.00 USD')
            ->assertSee('350')
            ->assertSee('Created At')
            ->assertSee('Paid At')
            ->assertSee('Package &amp; User', false)
            ->assertSee('🪙 Pack 300 coins')
            ->assertSee('Coins Package')
            ->assertSee('Code: ' . $customer->uid)
            ->assertSee('Email: r•••@•••.com')
            ->assertSee(url('/users/' . $customer->id . '/edit'))
            ->assertSee('Update Status (Manual)')
            ->assertSee('New Status')
            ->assertSee('<option value="pending" selected>PENDING</option>', false)
            ->assertSee('<option value="paid" >PAID</option>', false)
            ->assertSee('Admin Note (optional)')
            ->assertSee('Update Order Status')
            ->assertSee('Raw Payloads (Debug)')
            ->assertSee('Provider Payload')
            ->assertSee('https://checkout.example/abc')
            ->assertSee('title="Delete Order"', false);
    }

    public function test_membership_order_detail_shows_membership_package_and_vip_badge(): void
    {
        $memberPkg = $this->makeMembershipPackage();
        $customer = $this->makeCustomer('Demo User', 'user@example.com');
        $customer->vip_expires_at = now()->addDays(30);
        $customer->save();
        $tx = $this->makeTransaction($customer, [
            'type' => 'membership',
            'package_id' => $memberPkg->id,
            'package_name' => 'Vip 7 day',
            'coins' => 0,
            'amount' => 5,
            'gateway' => 'paystack',
            'status' => 'pending',
        ]);

        $this->actingAs($this->makeAdmin())
            ->get('/payments/orders/' . $tx->id)
            ->assertOk()
            ->assertSee('👑 Vip 7 day')
            ->assertSee('Membership · 7 days')
            ->assertSee('👑 VIP until ' . $customer->vip_expires_at->format('Y-m-d'), false);
    }

    public function test_order_status_can_be_updated_and_order_deleted(): void
    {
        $coinPkg = $this->makeCoinPackage();
        $customer = $this->makeCustomer('Buyer', 'buyer@example.com');
        $tx = $this->makeTransaction($customer, ['package_id' => $coinPkg->id, 'status' => 'pending', 'coins' => 350]);

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->put('/payments/orders/' . $tx->id, ['status' => 'paid', 'note' => 'manual fix'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Order updated successfully.');

        $tx->refresh();
        $this->assertSame('paid', $tx->status);
        $this->assertSame('manual fix', $tx->admin_note);
        $this->assertNotNull($tx->paid_at);
        $this->assertSame(350, (int) $customer->fresh()->coins);

        $this->actingAs($admin)
            ->delete('/payments/orders/' . $tx->id)
            ->assertRedirect('/payments/orders')
            ->assertSessionHas('success', 'Order deleted.');

        $this->assertNull(Transaction::find($tx->id));
    }
}
