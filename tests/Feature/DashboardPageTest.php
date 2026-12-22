<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Dash Admin';
        $admin->username = 'dash_admin_' . Str::lower(Str::random(4));
        $admin->email = 'dash_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    public function test_dashboard_renders_stat_cards_chart_table_and_script(): void
    {
        $admin = $this->makeAdmin();
        $customer = new User();
        $customer->name = 'World History';
        $customer->username = 'Drama_16928';
        $customer->email = 'world@example.com';
        $customer->password = 'secret-password';
        $customer->uid = 'DR-S1Z004';
        $customer->role = 'user';
        $customer->referral_code = 'DR-S1Z004';
        $customer->save();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk()
            ->assertSee('<!-- Page Header -->', false)
            ->assertSee('<!-- Metric Stat Cards Grid -->', false)
            ->assertSee('<!-- Charts & Activity Split Grid -->', false)
            ->assertSee('<!-- Registration Chart -->', false)
            ->assertSee('<!-- System Activity Feed -->', false)
            ->assertSee('<!-- Recent Users & Shortcuts Table -->', false)
            ->assertSee('<!-- Script to render Chart.js chart -->', false)
            ->assertSee('Overview Dashboard')
            ->assertSee('Total Users')
            ->assertSee('Total audience streaming views')
            ->assertSee('User Registrations Trend')
            ->assertSee('Daily mobile user sign-ups over the last 7 days.')
            ->assertSee('Recent Audit Logs')
            ->assertSee('Latest system and user operations.')
            ->assertSee('Latest Registered Users')
            ->assertSee('Most recently created accounts in the platform.')
            ->assertSee('View All Users')
            ->assertSee('<div class="px-6 pt-6 flex items-start justify-between gap-4"><div class="space-y-1.5"><h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">User Registrations Trend</h3>', false)
            // recent users row markup: masked email, indigo role chip, emerald status chip, muted joined date
            ->assertSee('<img src="' . asset('images/default-avatar.jpg') . '" class="w-7 h-7 rounded-full object-cover" /><div><div class="font-semibold text-slate-900 dark:text-zinc-100">World History</div><div class="text-[10px] text-slate-400">w•••@•••.com</div>', false)
            ->assertSee('bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800/50"> User </span>', false)
            ->assertSee('bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50"> Active </span>', false)
            ->assertSee('<td class="py-3 px-4 text-slate-400 text-[11px] whitespace-nowrap">', false)
            // chart script mirrors the demo
            ->assertSee("document.addEventListener('DOMContentLoaded', function() {", false)
            ->assertSee("label: 'New Registrations'", false)
            ->assertSee('pointHoverRadius: 6,', false)
            ->assertSee('maintainAspectRatio: false,', false)
            ->assertSee('ticks: { color: \'#a1a1aa\', font: { size: 11 }, precision: 0 }', false);
    }
}
