<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ActivityLogsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Logs Admin';
        $admin->username = 'logs_admin_' . Str::lower(Str::random(5));
        $admin->email = 'logs_admin_' . Str::lower(Str::random(6)) . '@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-' . Str::upper(Str::random(6));
        $admin->role = 'super_admin';
        $admin->referral_code = $admin->uid;
        $admin->save();

        return $admin;
    }

    private function makeLog(string $event, string $description, string $ip = '172.68.44.91', string $agent = 'curl/8.7.1', string $name = 'Demo Admin', ?\DateTimeInterface $at = null): ActivityLog
    {
        $log = new ActivityLog();
        $log->user_name = $name;
        $log->event = $event;
        $log->description = $description;
        $log->ip_address = $ip;
        $log->user_agent = $agent;
        $log->created_at = $at ?? now();
        $log->updated_at = $at ?? now();
        $log->save();

        return $log;
    }

    public function test_page_renders_header_filter_bar_table_and_columns(): void
    {
        $this->makeLog('login', 'User logged into admin dashboard.');

        $response = $this->actingAs($this->makeAdmin())->get('/activity-logs?search=nothing-matches-this');

        $response->assertOk()
            ->assertSee('Audit & Activity Logs', false)
            ->assertSee('Complete system event logs tracking IP addresses, user agents, logins, and data modifications.')
            ->assertSee('Search logs description, IP, event...')
            ->assertSee('All Events')
            ->assertSee('Login')
            ->assertSee('Logout')
            ->assertSee('Create')
            ->assertSee('Update')
            ->assertSee('Delete')
            ->assertSee('Filter Logs')
            ->assertSee('data-lucide="filter"', false)
            ->assertSee('User')
            ->assertSee('Event')
            ->assertSee('Description')
            ->assertSee('IP Address')
            ->assertSee('User Agent')
            ->assertSee('Timestamp')
            ->assertSee('action="' . url('/activity-logs') . '"', false)
            ->assertSee('images/default-avatar.jpg');
    }

    public function test_event_badges_and_masked_ip_are_rendered(): void
    {
        $this->makeLog('login', 'User logged into admin dashboard.', '172.68.44.91', 'curl/8.7.1', 'Demo Admin');
        $this->makeLog('delete', 'Deleted something important.', '10.20.30.40', 'Mozilla/5.0 Test', 'Demo User');
        $this->makeLog('update', 'Updated settings.', '192.168.1.50', 'Dart/3.12', 'Demo User');

        $response = $this->actingAs($this->makeAdmin())->get('/activity-logs');

        $response->assertOk()
            ->assertSee('bg-emerald-950/60 text-emerald-400"> login </span>', false)
            ->assertSee('bg-rose-950/60 text-rose-400"> delete </span>', false)
            ->assertSee('bg-indigo-950/60 text-indigo-400"> update </span>', false)
            ->assertSee('172.68.•••.•••')
            ->assertSee('10.20.•••.•••')
            ->assertSee('192.168.•••.•••')
            ->assertDontSee('172.68.44.91')
            ->assertDontSee('10.20.30.40')
            ->assertSee('title="curl/8.7.1"', false)
            ->assertSee('User logged into admin dashboard.')
            ->assertSee('Deleted something important.');
    }

    public function test_logs_can_be_filtered_by_event_and_search(): void
    {
        $this->makeLog('login', 'User logged into admin dashboard.');
        $this->makeLog('update', 'Updated paystack gateway settings.');

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get('/activity-logs?event=update')
            ->assertOk()
            ->assertSee('Updated paystack gateway settings.')
            ->assertDontSee('User logged into admin dashboard.');

        $this->actingAs($admin)
            ->get('/activity-logs?search=paystack')
            ->assertOk()
            ->assertSee('Updated paystack gateway settings.')
            ->assertDontSee('User logged into admin dashboard.');

        $this->actingAs($admin)
            ->get('/activity-logs?event=login')
            ->assertOk()
            ->assertSee('value="login" selected', false);
    }
}
