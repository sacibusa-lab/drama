<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\Favorite;
use App\Models\Series;
use App\Models\WatchHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildData($request);
        return view('admin.analytics.series', $data);
    }

    public function export(Request $request)
    {
        $data = $this->buildData($request);
        $rows = $data['rows'];
        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Series', 'Episodes', 'Coins spent', 'Coin unlocks', 'Ad unlocks', 'Starts', 'Viewers', 'Paid %', 'Finished', 'My List']);
            foreach ($rows as $row) {
                fputcsv($out, [$row['title'], $row['episodes'], $row['coins'], $row['coin_unlocks'], $row['ad_unlocks'], $row['starts'], $row['viewers'], $row['paid_pct'], $row['finished'], $row['my_list']]);
            }
            fclose($out);
        }, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="series-analytics-' . $data['days'] . 'd-' . date('Y-m-d') . '.csv"']);
    }

    private function buildData(Request $request): array
    {
        $days = (int) $request->query('days', 30);
        if (!in_array($days, [7, 30, 90, 365], true)) $days = 30;
        $selectedSeries = $request->query('series');
        $sort = $request->query('sort', 'coins');
        $dir = $request->query('dir', 'desc') === 'asc' ? 'asc' : 'desc';

        $end = now()->endOfDay();
        $start = now()->subDays($days - 1)->startOfDay();

        $seriesList = Series::orderBy('title')->get();
        $episodeCounts = Episode::selectRaw('series_id, count(*) as c')->groupBy('series_id')->pluck('c', 'series_id');
        $favoriteCounts = Favorite::selectRaw('series_id, count(*) as c')->groupBy('series_id')->pluck('c', 'series_id');

        $unlockRows = DB::table('episode_unlocks')
            ->join('episodes', 'episodes.id', '=', 'episode_unlocks.episode_id')
            ->whereBetween('episode_unlocks.created_at', [$start, $end])
            ->select('episode_unlocks.id', 'episode_unlocks.user_id', 'episode_unlocks.method', 'episode_unlocks.coins_spent', 'episode_unlocks.created_at', 'episodes.series_id')
            ->get();

        $historyRows = WatchHistory::whereBetween('watched_at', [$start, $end])->get(['user_id', 'series_id', 'watched_at']);
        $startRows = DB::table('episode_starts')->whereBetween('started_at', [$start, $end])->get(['user_id', 'series_id', 'started_at']);

        $rows = [];
        $totalCoins = 0; $totalCoinUnlocks = 0; $totalAdUnlocks = 0; $totalVipUnlocks = 0; $totalStarts = 0;
        $allViewers = []; $allPayers = [];

        foreach ($seriesList as $s) {
            $su = $unlockRows->where('series_id', $s->id);
            $sh = $historyRows->where('series_id', $s->id);
            $coins = (int) $su->sum('coins_spent');
            $coinUnlocks = $su->where('method', 'coins')->count();
            $adUnlocks = $su->where('method', 'ad')->count();
            $vipUnlocks = $su->where('method', 'vip')->count();
            $payers = $su->where('method', 'coins')->pluck('user_id')->unique();
            $viewers = $sh->pluck('user_id')->unique();
            $starts = $startRows->where('series_id', $s->id)->count();
            $paidPct = $viewers->count() > 0 ? round(($payers->count() / $viewers->count()) * 100, 1) : 0;

            $row = [
                'id' => $s->id,
                'title' => $s->title,
                'episodes' => (int) ($episodeCounts[$s->id] ?? 0),
                'coins' => $coins,
                'coin_unlocks' => $coinUnlocks,
                'ad_unlocks' => $adUnlocks,
                'vip_unlocks' => $vipUnlocks,
                'starts' => $starts,
                'viewers' => $viewers->count(),
                'paid_pct' => $paidPct,
                'finished' => 0,
                'my_list' => (int) ($favoriteCounts[$s->id] ?? 0),
            ];
            $rows[] = $row;

            if (!$selectedSeries || (int) $selectedSeries === $s->id) {
                $totalCoins += $coins;
                $totalCoinUnlocks += $coinUnlocks;
                $totalAdUnlocks += $adUnlocks;
                $totalVipUnlocks += $vipUnlocks;
                $totalStarts += $starts;
                foreach ($viewers as $v) $allViewers[$v] = true;
                foreach ($payers as $p) $allPayers[$p] = true;
            }
        }

        usort($rows, function ($a, $b) use ($sort, $dir) {
            $av = $a[$sort] ?? 0; $bv = $b[$sort] ?? 0;
            if ($sort === 'title') return $dir === 'asc' ? strcmp($a['title'], $b['title']) : strcmp($b['title'], $a['title']);
            if ($av == $bv) return $a['id'] <=> $b['id'];
            return $dir === 'asc' ? $av <=> $bv : $bv <=> $av;
        });
        if ($selectedSeries) {
            $rows = array_values(array_filter($rows, fn ($r) => $r['id'] === (int) $selectedSeries));
        }

        $labels = []; $dailyCoins = []; $dailyCoinUnlocks = []; $dailyAdUnlocks = []; $dailyStarts = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $d = $cursor->format('Y-m-d');
            $labels[] = $cursor->format('M d');
            $dayUnlocks = $unlockRows->filter(fn ($r) => substr((string) $r->created_at, 0, 10) === $d && (!$selectedSeries || (int) $r->series_id === (int) $selectedSeries));
            $dayStarts = $startRows->filter(fn ($r) => substr((string) $r->started_at, 0, 10) === $d && (!$selectedSeries || (int) $r->series_id === (int) $selectedSeries));
            $dailyCoins[] = (int) $dayUnlocks->sum('coins_spent');
            $dailyCoinUnlocks[] = $dayUnlocks->where('method', 'coins')->count();
            $dailyAdUnlocks[] = $dayUnlocks->where('method', 'ad')->count();
            $dailyStarts[] = $dayStarts->count();
            $cursor->addDay();
        }

        $viewersCount = count($allViewers);
        $payersCount = count($allPayers);
        return [
            'seriesList' => $seriesList,
            'rows' => $rows,
            'selectedSeries' => $selectedSeries,
            'days' => $days,
            'sort' => $sort,
            'dir' => $dir,
            'startDate' => $start,
            'endDate' => $end,
            'totalCoins' => $totalCoins,
            'totalCoinUnlocks' => $totalCoinUnlocks,
            'payersCount' => $payersCount,
            'totalAdUnlocks' => $totalAdUnlocks,
            'totalVipUnlocks' => $totalVipUnlocks,
            'viewersCount' => $viewersCount,
            'totalStarts' => $totalStarts,
            'paidPct' => $viewersCount > 0 ? round(($payersCount / $viewersCount) * 100, 1) : 0,
            'chart' => ['labels' => $labels, 'coins' => $dailyCoins, 'coin_unlocks' => $dailyCoinUnlocks, 'ad_unlocks' => $dailyAdUnlocks, 'starts' => $dailyStarts],
        ];
    }
}
