<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Favorite;
use App\Models\Series;
use App\Models\User;
use App\Models\WatchHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeriesAnalyticsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = new User();
        $admin->name = 'Analytics Admin';
        $admin->username = 'analytics_admin';
        $admin->email = 'analytics_admin@example.com';
        $admin->password = 'secret-password';
        $admin->uid = 'DR-ANALYT1';
        $admin->role = 'super_admin';
        $admin->referral_code = 'DR-ANALYT1';
        $admin->save();

        return $admin;
    }

    private function makeUser(int $id): User
    {
        $user = new User();
        $user->id = $id;
        $user->name = 'Viewer ' . $id;
        $user->username = 'viewer' . $id;
        $user->email = 'viewer' . $id . '@example.com';
        $user->password = 'secret-password';
        $user->uid = 'DR-VIEW' . $id;
        $user->role = 'user';
        $user->referral_code = 'DR-VIEW' . $id;
        $user->save();

        return $user;
    }

    private function makeSeries(string $title, int $episodes = 3, int $freeEpisodes = 1): array
    {
        $series = Series::create([
            'title' => $title,
            'slug' => strtolower(str_replace(' ', '-', $title)),
            'status' => 'active',
            'free_episodes' => $freeEpisodes,
        ]);
        $eps = [];
        for ($n = 1; $n <= $episodes; $n++) {
            $eps[$n] = Episode::create(['series_id' => $series->id, 'number' => $n, 'title' => 'EP ' . $n]);
        }

        return [$series, $eps];
    }

    private function unlock(int $userId, Episode $episode, string $method, int $coins, $when): void
    {
        DB::table('episode_unlocks')->insert([
            'user_id' => $userId,
            'episode_id' => $episode->id,
            'method' => $method,
            'coins_spent' => $coins,
            'created_at' => $when,
            'updated_at' => $when,
        ]);
    }

    private function start(int $userId, int $seriesId, Episode $episode, $when): void
    {
        DB::table('episode_starts')->insert([
            'user_id' => $userId,
            'series_id' => $seriesId,
            'episode_id' => $episode->id,
            'started_at' => $when,
            'created_at' => $when,
            'updated_at' => $when,
        ]);
    }

    private function history(int $userId, int $seriesId, Episode $episode, int $progressMs, $when): void
    {
        WatchHistory::create([
            'user_id' => $userId,
            'series_id' => $seriesId,
            'episode_id' => $episode->id,
            'progress_ms' => $progressMs,
            'duration_ms' => 180000,
            'watched_at' => $when,
        ]);
    }

    public function test_page_renders_demo_layout_with_ranked_series_table(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUser(54);
        $this->makeUser(172);
        [$alpha, $alphaEps] = $this->makeSeries('Alpha Show');
        [$beta, $betaEps] = $this->makeSeries('Beta Show', 3, 2);

        $this->unlock(54, $alphaEps[2], 'coins', 20, now()->subDays(2));
        $this->unlock(54, $alphaEps[3], 'coins', 20, now()->subDays(1));
        $this->unlock(172, $alphaEps[2], 'ad', 0, now()->subDays(1));
        $this->start(54, $alpha->id, $alphaEps[1], now()->subDays(1));
        $this->start(172, $alpha->id, $alphaEps[1], now()->subDays(1));
        $this->history(54, $alpha->id, $alphaEps[2], 30000, now()->subDays(1));
        $this->history(172, $alpha->id, $alphaEps[1], 30000, now()->subDays(2));
        $this->history(172, $beta->id, $betaEps[1], 30000, now()->subDays(2));
        Favorite::create(['user_id' => 54, 'series_id' => $alpha->id]);

        $html = $this->actingAs($admin)->get('/analytics/series')->assertOk()->getContent();

        $this->assertStringContainsString('Series Analytics', $html);
        $this->assertStringContainsString('Episode unlocks with coins and ads, coins spent, episode starts and viewers', $html);
        $this->assertStringContainsString('linear-card linear-card-hover p-6 flex flex-col justify-between', $html);
        $this->assertStringContainsString('Bars: coins spent · Lines: coin unlocks and ad unlocks · click “Episode starts” in the legend to show plays', $html);
        $this->assertStringContainsString('id="drAnalyticsChart"', $html);
        $this->assertStringContainsString('Click a series to see its episodes. Click a column to sort.', $html);
        $this->assertStringContainsString('class="dr-sort active" href="' . url('/analytics/series') . '?days=30&amp;sort=coins"', $html);
        $this->assertStringContainsString('class="dr-sort" href="' . url('/analytics/series') . '?days=30&amp;sort=plays"', $html);

        // KPI values: coins 40, coin unlocks 2, ad unlocks 1, viewers 2 (54 + 172), 2 starts, 1 of 2 viewers paying = 50%
        $this->assertMatchesRegularExpression('/tabular-nums">40<\/div>/', $html);
        $this->assertMatchesRegularExpression('/tabular-nums">2<\/div>\s*<\/div>\s*<p[^>]*>1 paying viewers<\/p>/', $html);
        $this->assertStringContainsString('1 paying viewers', $html);
        $this->assertStringContainsString('2 episode starts · 50% paid', $html);

        // Sorted by coins desc: Alpha Show first
        $this->assertLessThan(strpos($html, 'Beta Show</span>'), strpos($html, 'Alpha Show</span>'));
    }

    public function test_sort_param_orders_rows_and_marks_the_active_column(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUser(54);
        $this->makeUser(172);
        [$alpha, $alphaEps] = $this->makeSeries('Alpha Show');
        [$beta, $betaEps] = $this->makeSeries('Beta Show');

        $this->start(54, $alpha->id, $alphaEps[1], now()->subDays(1));
        $this->start(172, $beta->id, $betaEps[1], now()->subDays(1));
        $this->start(54, $beta->id, $betaEps[2], now()->subDays(1));

        $html = $this->actingAs($admin)->get('/analytics/series?days=30&sort=plays')->assertOk()->getContent();

        $this->assertStringContainsString('class="dr-sort active" href="' . url('/analytics/series') . '?days=30&amp;sort=plays"', $html);
        $this->assertLessThan(strpos($html, 'Alpha Show</span>'), strpos($html, 'Beta Show</span>'));
    }

    public function test_day_windows_include_only_events_inside_the_range(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUser(54);
        $this->makeUser(172);
        [$series, $eps] = $this->makeSeries('Alpha Show');

        $this->start(54, $series->id, $eps[1], now()->subDays(2));
        $this->start(54, $series->id, $eps[1], now()->subDays(15));
        $this->unlock(54, $eps[2], 'coins', 20, now()->subDays(15));

        $week = $this->actingAs($admin)->get('/analytics/series?days=7')->assertOk()->getContent();
        $this->assertStringContainsString('1 episode starts · 0% paid', $week);
        $this->assertMatchesRegularExpression('/tabular-nums">0<\/div>\s*<\/div>\s*<p[^>]*>On episode unlocks<\/p>/', $week);

        $month = $this->actingAs($admin)->get('/analytics/series?days=30')->assertOk()->getContent();
        $this->assertStringContainsString('2 episode starts · 0% paid', $month);
        $this->assertMatchesRegularExpression('/tabular-nums">20<\/div>\s*<\/div>\s*<p[^>]*>On episode unlocks<\/p>/', $month);
    }

    public function test_selecting_a_series_renders_the_episode_funnel(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUser(54);
        $this->makeUser(172);
        [$series, $eps] = $this->makeSeries('Alpha Show', 4, 2);

        $this->history(54, $series->id, $eps[3], 100000, now()->subDays(1));
        $this->history(172, $series->id, $eps[1], 100000, now()->subDays(2));
        $this->start(54, $series->id, $eps[1], now()->subDays(1));
        $this->start(54, $series->id, $eps[2], now()->subDays(1));
        $this->unlock(54, $eps[2], 'coins', 20, now()->subDays(1));
        $this->unlock(54, $eps[3], 'ad', 0, now()->subDays(1));

        $html = $this->actingAs($admin)->get('/analytics/series?days=30&series=' . $series->id)->assertOk()->getContent();

        $this->assertStringContainsString('Free episodes: 1–2 · Viewers reached = saved progress at this episode or later (all time) · 0 viewers finished the series in this period', $html);
        $this->assertStringContainsString('<h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">' . "\n" . '                    Alpha Show' . "\n" . '                </h1>', $html);
        $this->assertStringContainsString('href="' . url('/analytics/series') . '?days=30" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">Series Analytics</a>', $html);
        $this->assertStringContainsString('FREE', $html);
        // All-time reached: EP1 2 viewers (100%), EP2 1 (50%), EP3 1 (50%), EP4 0 (0%)
        $this->assertStringContainsString('2 · 100%', $html);
        $this->assertStringContainsString('style="width: 50%"', $html);
        $this->assertStringContainsString('0 · 0%', $html);
        // Starts / unlock columns for EP2
        $this->assertStringContainsString('style="width:96px">1 · 50%</span>', $html);
        $this->assertStringContainsString('>20</td>', $html);
        $this->assertStringNotContainsString('Series ranking', $html);

        $csv = $this->actingAs($admin)->get('/analytics/series?days=30&series=' . $series->id . '&export=csv')->assertOk();
        $csv->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv->assertHeader('Content-Disposition', 'attachment; filename=series-' . $series->id . '-episodes.csv');
        $content = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFEpisode,\"Episode starts\",\"Viewers reached\",\"Coin unlocks\",\"Coins spent\",\"Ad unlocks\",\"VIP unlocks\"", $content);
        $this->assertStringContainsString("2,1,1,1,20,0,0", $content);
        $this->assertStringContainsString("3,0,1,0,0,1,0", $content);
    }

    public function test_csv_export_lists_series_rows_with_demo_headers(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUser(54);
        $this->makeUser(172);
        [$series, $eps] = $this->makeSeries('Alpha Show');
        $this->start(54, $series->id, $eps[1], now()->subDays(1));
        $this->unlock(54, $eps[2], 'coins', 20, now()->subDays(1));
        $this->history(54, $series->id, $eps[2], 30000, now()->subDays(1));
        Favorite::create(['user_id' => 54, 'series_id' => $series->id]);

        $response = $this->actingAs($admin)->get('/analytics/series?days=30&export=csv')->assertOk();
        $response->assertHeader('Content-Disposition', 'attachment; filename=series-analytics.csv');
        $content = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBFSeries,Episodes,\"Episode starts\",Viewers,Completed,\"Coin unlocks\",\"Coins spent\",\"Paying viewers\",\"Ad unlocks\",\"VIP unlocks\",\"My List\"", $content);
        $this->assertStringContainsString('"Alpha Show",3,1,1,0,1,20,1,0,0,1', $content);
    }
}
