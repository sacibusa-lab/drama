<?php

namespace Tests\Feature;

use App\Models\MembershipPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MembershipPackagesPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Membership Admin';
        $admin->username = 'membership_admin_' . Str::lower(Str::random(5));
        $admin->email = 'membership_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function makePackage(array $overrides = []): MembershipPackage
    {
        $pkg = new MembershipPackage();
        $pkg->code = $overrides['code'] ?? 'vip_7_days';
        $pkg->name = $overrides['name'] ?? 'Vip 7 day';
        $pkg->days = $overrides['days'] ?? 7;
        $pkg->description = $overrides['description'] ?? null;
        $pkg->amount = $overrides['amount'] ?? 5;
        $pkg->promo_amount = $overrides['promo_amount'] ?? null;
        $pkg->promo_starts_at = $overrides['promo_starts_at'] ?? null;
        $pkg->promo_ends_at = $overrides['promo_ends_at'] ?? null;
        $pkg->currency = $overrides['currency'] ?? 'USD';
        $pkg->is_active = $overrides['is_active'] ?? true;
        $pkg->sort_order = $overrides['sort_order'] ?? 0;
        $pkg->save();

        return $pkg;
    }

    public function test_page_renders_create_form_package_rows_and_currency_groups(): void
    {
        $ended = $this->makePackage([
            'code' => 'vip_7_days',
            'name' => 'Vip 7 day',
            'days' => 7,
            'amount' => 5,
            'promo_amount' => 4,
            'promo_starts_at' => '2026-08-04 06:17:00',
            'promo_ends_at' => '2026-10-16 06:18:00',
            'sort_order' => 0,
        ]);
        $live = $this->makePackage([
            'code' => 'vip_30_days',
            'name' => 'Vip 30 day',
            'days' => 30,
            'amount' => 20,
            'promo_amount' => 2,
            'promo_starts_at' => now()->subDay(),
            'promo_ends_at' => now()->addDay(),
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->makeAdmin())->get('/payments/membership-packages');

        $response->assertOk()
            ->assertSee('Membership Packages')
            ->assertSee('Duration is stored in days. Prices are stored in major units as configured in your app logic.')
            ->assertSee('is charged as-is on web payment gateways. Google Play and the App Store always charge the price set in the store, so for a VIP sale in the app also schedule the same discount for the same dates in Play Console / App Store Connect (see the documentation, "Limited-time offers").', false)
            ->assertSee('Create Package')
            ->assertSee('Packages List')
            ->assertSee('placeholder="vip_90_days"', false)
            ->assertSee('placeholder="VIP 3 Months"', false)
            ->assertSee('placeholder="No ads, VIP badge..."', false)
            ->assertSee('<optgroup label="Global Currencies">', false)
            ->assertSee('<optgroup label="Arab Currencies">', false)
            ->assertSee('<option value="USD" selected> USD ($) - US Dollar </option>', false)
            ->assertSee('<option value="MRU" > MRU (MRU) - Mauritanian Ouguiya </option>', false)
            ->assertSee('action="' . url('/payments/membership-packages') . '"', false)
            ->assertSee('action="' . url('/payments/membership-packages/' . $ended->id) . '"', false)
            ->assertSee('vip_7_days')
            ->assertSee('Vip 7 day')
            ->assertSee('4 USD')
            ->assertSee('2026-08-04 06:17 → 2026-10-16 06:18', false)
            ->assertSee('Scheduled/Ended')
            ->assertSee('2 USD')
            ->assertSee('Active now')
            ->assertSee('Delete this package?')
            ->assertSee($live->id);
    }

    public function test_promo_cell_is_empty_when_package_has_no_promo(): void
    {
        $this->makePackage(['promo_amount' => null]);

        $this->actingAs($this->makeAdmin())
            ->get('/payments/membership-packages')
            ->assertOk()
            ->assertDontSee('Scheduled/Ended')
            ->assertDontSee('Active now')
            ->assertSee('text-slate-400 dark:text-zinc-600">—</span>', false);
    }

    public function test_inactive_package_shows_no_badge(): void
    {
        $this->makePackage(['is_active' => false]);

        $this->actingAs($this->makeAdmin())
            ->get('/payments/membership-packages')
            ->assertOk()
            ->assertSee('>No</span>', false)
            ->assertDontSee('>Yes</span>', false);
    }

    public function test_package_is_created_updated_and_deleted(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/payments/membership-packages', [
                'code' => 'vip_90_days',
                'name' => 'Vip 90 day',
                'duration_days' => 90,
                'description' => 'No ads',
                'price_amount' => 50,
                'promo_price_amount' => 25,
                'price_currency' => 'EUR',
                'promo_starts_at' => '2026-08-03T10:05',
                'promo_ends_at' => '2026-10-18T10:06',
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Membership package created.');

        $pkg = MembershipPackage::where('code', 'vip_90_days')->first();
        $this->assertNotNull($pkg);
        $this->assertSame(90, (int) $pkg->days);
        $this->assertEquals(50, (float) $pkg->amount);
        $this->assertEquals(25, (float) $pkg->promo_amount);
        $this->assertSame('EUR', $pkg->currency);
        $this->assertTrue($pkg->is_active);

        $this->actingAs($admin)
            ->put('/payments/membership-packages/' . $pkg->id, [
                'code' => 'vip_90_days',
                'name' => 'Vip 90 day plus',
                'duration_days' => 90,
                'description' => 'No ads',
                'price_amount' => 55,
                'promo_price_amount' => 25,
                'price_currency' => 'USD',
                'promo_starts_at' => '2026-08-03T10:05',
                'promo_ends_at' => '2026-10-18T10:06',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Membership package updated.');

        $pkg->refresh();
        $this->assertSame('Vip 90 day plus', $pkg->name);
        $this->assertEquals(55, (float) $pkg->amount);
        $this->assertSame('USD', $pkg->currency);
        $this->assertFalse($pkg->is_active);

        $this->actingAs($admin)
            ->delete('/payments/membership-packages/' . $pkg->id)
            ->assertRedirect()
            ->assertSessionHas('success', 'Membership package deleted.');

        $this->assertNull(MembershipPackage::find($pkg->id));
    }
}
