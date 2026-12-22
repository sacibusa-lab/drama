<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\EpisodeReport;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EpisodeReportsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Reports Admin';
        $admin->username = 'reports_admin';
        $admin->email = 'reports_admin@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-REPORT1';
        $admin->role = 'super_admin';
        $admin->referral_code = 'DR-REPORT1';
        $admin->save();

        return $admin;
    }

    private function makeReport(string $status = 'pending'): EpisodeReport
    {
        $reporter = User::firstOrCreate(
            ['email' => 'reporter_user@example.com'],
            [
                'name' => 'Reporter User',
                'username' => 'reporter_user',
                'password' => 'secret-password',
                'uid' => 'DR-REPORTER',
                'role' => 'user',
                'referral_code' => 'DR-REPORTER',
            ]
        );

        $series = Series::firstOrCreate(['slug' => 'wolf-story'], ['title' => 'Wolf Story', 'status' => 'active']);
        $episode = Episode::firstOrCreate(['series_id' => $series->id, 'number' => 7], ['title' => 'Ep 7']);

        $report = EpisodeReport::create([
            'user_id' => $reporter->id,
            'episode_id' => $episode->id,
            'series_id' => $series->id,
            'reason' => 'video_not_playing',
            'details' => 'Stream stops at 02:10',
            'status' => $status,
        ]);
        $report->forceFill(['created_at' => '2026-12-20 10:00:00', 'updated_at' => '2026-12-20 10:00:00'])->save();

        return $report;
    }

    public function test_default_view_shows_pending_tab_and_empty_state(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/settings/episode-reports')
            ->assertOk()
            ->assertSee('Episode Reports Manager')
            ->assertSee('Review and manage issue submissions reported by website and application users.')
            ->assertSee('border-indigo-600 text-indigo-600 dark:text-indigo-400 font-bold', false)
            ->assertSee('border-transparent text-slate-500 hover:text-slate-900 dark:hover:text-zinc-100', false)
            ->assertSee('Episode & Series', false)
            ->assertSee('No reports found matching this status filter.')
            ->assertSee('function reportsManager()', false)
            ->assertSee('Inspect Episode Report #', false);
    }

    public function test_status_filter_marks_requested_tab_active_and_lists_matching_reports(): void
    {
        $admin = $this->makeAdmin();
        $this->makeReport('investigating');
        $this->makeReport('pending');

        $this->actingAs($admin)
            ->get('/settings/episode-reports?status=investigating')
            ->assertOk()
            ->assertSee('Episode 7')
            ->assertSee('Wolf Story')
            ->assertSee('Reporter User')
            ->assertSee('video not playing')
            ->assertSee('Dec 20, 2026 10:00')
            ->assertSee('/settings/episode-reports?status=investigating" class="px-4 py-2.5 text-xs font-medium border-b-2 transition-all flex items-center gap-2 border-indigo-600 text-indigo-600 dark:text-indigo-400 font-bold"', false)
            ->assertDontSee('No reports found matching this status filter.');

        $this->actingAs($admin)
            ->get('/settings/episode-reports?status=pending')
            ->assertOk()
            ->assertSee('Dec 20, 2026 10:00');
    }

    public function test_admin_can_update_report_status_and_notes(): void
    {
        $admin = $this->makeAdmin();
        $report = $this->makeReport('pending');

        $this->actingAs($admin)
            ->from('/settings/episode-reports?status=all')
            ->put('/settings/episode-reports/' . $report->id, [
                'status' => 'resolved',
                'admin_notes' => 'Stream source fixed.',
            ])
            ->assertRedirect('/settings/episode-reports?status=all')
            ->assertSessionHas('success');

        $report->refresh();
        $this->assertSame('resolved', $report->status);
        $this->assertSame('Stream source fixed.', $report->admin_notes);
        $this->assertDatabaseHas('activity_logs', ['event' => 'update', 'description' => 'Updated episode report #' . $report->id . ' status to resolved.']);
    }

    public function test_update_rejects_an_unknown_status(): void
    {
        $admin = $this->makeAdmin();
        $report = $this->makeReport('pending');

        $this->actingAs($admin)
            ->put('/settings/episode-reports/' . $report->id, ['status' => 'bogus'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $report->fresh()->status);
    }
}
