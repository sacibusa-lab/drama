<?php

namespace Tests\Feature;

use App\Models\CoinPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CoinPackagesPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Coin Admin';
        $admin->username = 'coin_admin_' . Str::lower(Str::random(5));
        $admin->email = 'coin_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function makePackage(array $overrides = []): CoinPackage
    {
        $pkg = new CoinPackage();
        $pkg->code = $overrides['code'] ?? 'coins_100';
        $pkg->name = $overrides['name'] ?? 'Pack 100 coins';
        $pkg->coins = $overrides['coins'] ?? 100;
        $pkg->price_amount = $overrides['price_amount'] ?? 3;
        $pkg->price_currency = $overrides['price_currency'] ?? 'USD';
        $pkg->bonus_coins = $overrides['bonus_coins'] ?? null;
        $pkg->bonus_starts_at = $overrides['bonus_starts_at'] ?? null;
        $pkg->bonus_ends_at = $overrides['bonus_ends_at'] ?? null;
        $pkg->is_active = $overrides['is_active'] ?? true;
        $pkg->sort_order = $overrides['sort_order'] ?? 0;
        $pkg->save();

        return $pkg;
    }

    public function test_page_renders_create_form_package_rows_and_currency_groups(): void
    {
        $plain = $this->makePackage(['sort_order' => 0]);
        $big = $this->makePackage([
            'code' => 'coins_50000',
            'name' => 'Pack 50000 coins',
            'coins' => 50000,
            'price_amount' => 350,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->makeAdmin())->get('/payments/coin-packages');

        $response->assertOk()
            ->assertSee('Coin Packages')
            ->assertSee('Prices are stored in minor units (e.g. cents). Keep the amount consistent with each provider rules.')
            ->assertSee('Limited-time offer: set', false)
            ->assertSee('<b>Bonus coins</b>', false)
            ->assertSee('The app shows a countdown on the package. Times use the app timezone. Leave Bonus coins empty to turn the offer off.', false)
            ->assertSee('Create Package')
            ->assertSee('Packages List')
            ->assertSee('placeholder="coins_100"', false)
            ->assertSee('placeholder="Starter Pack"', false)
            ->assertSee('placeholder="499"', false)
            ->assertSee('<optgroup label="Global Currencies">', false)
            ->assertSee('<optgroup label="Arab Currencies">', false)
            ->assertSee('<option value="USD" selected> USD ($) - US Dollar </option>', false)
            ->assertSee('<option value="MRU" > MRU (MRU) - Mauritanian Ouguiya </option>', false)
            ->assertSee('action="' . url('/payments/coin-packages') . '"', false)
            ->assertSee('action="' . url('/payments/coin-packages/' . $plain->id) . '"', false)
            ->assertSee('Pack 100 coins')
            ->assertSee('50,000')
            ->assertSee('350')
            ->assertSee('placeholder="Empty = no offer"', false)
            ->assertSee('Delete this package?')
            ->assertSee($big->id);
    }

    public function test_offer_cell_is_empty_when_package_has_no_bonus(): void
    {
        $this->makePackage(['bonus_coins' => null]);

        $this->actingAs($this->makeAdmin())
            ->get('/payments/coin-packages')
            ->assertOk()
            ->assertDontSee('Scheduled/Ended')
            ->assertDontSee('Active now')
            ->assertSee('text-slate-400 dark:text-zinc-600">—</span>', false);
    }

    public function test_offer_badges_reflect_bonus_window(): void
    {
        $this->makePackage([
            'code' => 'coins_live',
            'bonus_coins' => 40,
            'bonus_starts_at' => now()->subDay(),
            'bonus_ends_at' => now()->addDay(),
            'sort_order' => 0,
        ]);
        $this->makePackage([
            'code' => 'coins_ended',
            'coins' => 200,
            'bonus_coins' => 15,
            'bonus_starts_at' => '2026-01-01 00:00:00',
            'bonus_ends_at' => '2026-02-01 00:00:00',
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->makeAdmin())->get('/payments/coin-packages');

        $response->assertOk()
            ->assertSee('+40 coins')
            ->assertSee('Active now')
            ->assertSee('+15 coins')
            ->assertSee('Scheduled/Ended')
            ->assertSee('2026-01-01 00:00 → 2026-02-01 00:00', false);
    }

    public function test_inactive_package_shows_no_badge(): void
    {
        $this->makePackage(['is_active' => false]);

        $this->actingAs($this->makeAdmin())
            ->get('/payments/coin-packages')
            ->assertOk()
            ->assertSee('>No</span>', false)
            ->assertDontSee('>Yes</span>', false);
    }

    public function test_package_is_created_updated_and_deleted(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->post('/payments/coin-packages', [
                'code' => 'coins_777',
                'name' => 'Starter Pack',
                'coins' => 777,
                'price_amount' => 9,
                'price_currency' => 'EUR',
                'bonus_coins' => 33,
                'bonus_starts_at' => '2026-01-01T00:00',
                'bonus_ends_at' => '2026-02-01T00:00',
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Coin package created.');

        $pkg = CoinPackage::where('code', 'coins_777')->first();
        $this->assertNotNull($pkg);
        $this->assertSame(777, (int) $pkg->coins);
        $this->assertEquals(9, (float) $pkg->price_amount);
        $this->assertSame('EUR', $pkg->price_currency);
        $this->assertSame(33, (int) $pkg->bonus_coins);
        $this->assertTrue($pkg->is_active);

        $this->actingAs($admin)
            ->put('/payments/coin-packages/' . $pkg->id, [
                'code' => 'coins_777',
                'name' => 'Starter Pack Plus',
                'coins' => 800,
                'price_amount' => 10,
                'price_currency' => 'USD',
                'bonus_coins' => '',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Coin package updated.');

        $pkg->refresh();
        $this->assertSame('Starter Pack Plus', $pkg->name);
        $this->assertSame(800, (int) $pkg->coins);
        $this->assertSame('USD', $pkg->price_currency);
        $this->assertNull($pkg->bonus_coins);
        $this->assertFalse($pkg->is_active);

        $this->actingAs($admin)
            ->delete('/payments/coin-packages/' . $pkg->id)
            ->assertRedirect()
            ->assertSessionHas('success', 'Coin package deleted.');

        $this->assertNull(CoinPackage::find($pkg->id));
    }
}
