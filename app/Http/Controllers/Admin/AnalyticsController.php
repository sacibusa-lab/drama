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
    private const SORT_MAP = [
        'coins' => 'coins',
        'unlocks' => 'coin_unlocks',
        'ads' => 'ad_unlocks',
        'plays' => 'starts',
        'viewers' => 'viewers',
        'conversion' => 'paid_pct',
    ];

    public function index(Request $request)
    {
        $data = $this->buildData($request);

        if ($request->query('export') === 'csv') {
            return $this->csvResponse($data);
        }

        return view('admin.analytics.series', $data);
    }

    public function export(Request $request)
    {
        $data = $this->buildData($request);

        return $this->csvResponse($data);
    }

    private function csvResponse(array $data)
    {
        $rows = $data['rows'];
        $episodes = $data['episodes'];
        $filename = $data['selected'] ? 'series-' . $data['selected']->id . '-episodes.csv' : 'series-analytics.csv';

        return response()->stream(function () use ($rows, $episodes) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if ($episodes !== null) {
                fputcsv($out, ['Episode', 'Episode starts', 'Viewers reached', 'Coin unlocks', 'Coins spent', 'Ad unlocks', 'VIP unlocks']);
                foreach ($episodes as $ep) {
                    fputcsv($out, [$ep['number'], $ep['starts'], $ep['reached'], $ep['coin_unlocks'], $ep['coins'], $ep['ad_unlocks'], $ep['vip_unlocks']]);
                }
            } else {
                fputcsv($out, ['Series', 'Episodes', 'Episode starts', 'Viewers', 'Completed', 'Coin unlocks', 'Coins spent', 'Paying viewers', 'Ad unlocks', 'VIP unlocks', 'My List']);
                foreach ($rows as $row) {
                    fputcsv($out, [$row['title'], $row['episodes'], $row['starts'], $row['viewers'], $row['finished'], $row['coin_unlocks'], $row['coins'], $row['payers'], $row['ad_unlocks'], $row['vip_unlocks'], $row['my_list']]);
                }
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=' . $filename,
        ]);
    }

    private function buildData(Request $request): array
    {
        $days = (int) $request->query('days', 30);
        if (!in_array($days, [7, 30, 90, 365], true)) {
            $days = 30;
        }
        $sort = (string) $request->query('sort', 'coins');
        if (!isset(self::SORT_MAP[$sort])) {
            $sort = 'coins';
        }
        $sortField = self::SORT_MAP[$sort];

        $end = now()->endOfDay();
        $start = now()->subDays($days - 1)->startOfDay();

        $seriesList = Series::orderBy('title')->get();
        $selectedId = (int) $request->query('series');
        $selected = $selectedId > 0 ? $seriesList->firstWhere('id', $selectedId) : null;

        $unlocks = DB::table('episode_unlocks')
            ->join('episodes', 'episodes.id', '=', 'episode_unlocks.episode_id')
            ->whereBetween('episode_unlocks.created_at', [$start, $end])
            ->get(['episode_unlocks.user_id', 'episode_unlocks.method', 'episode_unlocks.coins_spent', 'episode_unlocks.created_at', 'episodes.series_id', 'episodes.number']);

        $starts = DB::table('episode_starts')
            ->whereBetween('started_at', [$start, $end])
            ->get(['user_id', 'series_id', 'episode_id', 'started_at']);

        $watches = WatchHistory::whereBetween('watched_at', [$start, $end])
            ->get(['user_id', 'series_id', 'episode_id', 'watched_at']);

        $episodeCounts = Episode::selectRaw('series_id, count(*) as c')->groupBy('series_id')->pluck('c', 'series_id');
        $lastEpisode = Episode::selectRaw('series_id, max(number) as m')->groupBy('series_id')->pluck('m', 'series_id');
        $favoriteCounts = Favorite::selectRaw('series_id, count(*) as c')->groupBy('series_id')->pluck('c', 'series_id');

        $episodeNumbers = Episode::pluck('number', 'id');

        $rows = [];
        foreach ($seriesList as $s) {
            $seriesUnlocks = $unlocks->where('series_id', $s->id);
            $coinUnlocks = $seriesUnlocks->where('method', 'coins');
            $seriesWatches = $watches->where('series_id', $s->id);
            $viewers = $seriesWatches->pluck('user_id')->unique()->count();
            $payers = $coinUnlocks->pluck('user_id')->unique()->count();
            $lastNumber = (int) ($lastEpisode[$s->id] ?? 0);
            $finished = $lastNumber > 0
                ? $seriesWatches->filter(fn ($w) => (int) ($episodeNumbers[$w->episode_id] ?? 0) === $lastNumber)->pluck('user_id')->unique()->count()
                : 0;

            $rows[] = [
                'id' => $s->id,
                'title' => $s->title,
                'poster_url' => $s->poster_url,
                'free_episodes' => (int) $s->free_episodes,
                'episodes' => (int) ($episodeCounts[$s->id] ?? 0),
                'coins' => (int) $coinUnlocks->sum('coins_spent'),
                'coin_unlocks' => $coinUnlocks->count(),
                'ad_unlocks' => $seriesUnlocks->where('method', 'ad')->count(),
                'vip_unlocks' => $seriesUnlocks->where('method', 'vip')->count(),
                'starts' => $starts->where('series_id', $s->id)->count(),
                'viewers' => $viewers,
                'payers' => $payers,
                'paid_pct' => $viewers > 0 ? round($payers / $viewers * 100, 1) : 0,
                'finished' => $finished,
                'my_list' => (int) ($favoriteCounts[$s->id] ?? 0),
            ];
        }

        usort($rows, function ($a, $b) use ($sortField) {
            $cmp = $b[$sortField] <=> $a[$sortField];

            return $cmp !== 0 ? $cmp : $a['id'] <=> $b['id'];
        });

        $filteredUnlocks = $selected ? $unlocks->where('series_id', $selected->id) : $unlocks;
        $filteredStarts = $selected ? $starts->where('series_id', $selected->id) : $starts;
        $filteredWatches = $selected ? $watches->where('series_id', $selected->id) : $watches;

        $filteredCoinUnlocks = $filteredUnlocks->where('method', 'coins');
        $viewersCount = $filteredWatches->pluck('user_id')->unique()->count();
        $payersCount = $filteredCoinUnlocks->pluck('user_id')->unique()->count();

        $labels = [];
        $chartCoins = [];
        $chartCoinUnlocks = [];
        $chartAdUnlocks = [];
        $chartPlays = [];
        $unlocksByDay = $filteredUnlocks->groupBy(fn ($r) => substr((string) $r->created_at, 0, 10));
        $startsByDay = $filteredStarts->groupBy(fn ($r) => substr((string) $r->started_at, 0, 10));
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $day = $cursor->format('Y-m-d');
            $labels[] = $cursor->format('M j');
            $dayUnlocks = $unlocksByDay->get($day, collect());
            $chartCoins[] = (int) $dayUnlocks->where('method', 'coins')->sum('coins_spent');
            $chartCoinUnlocks[] = $dayUnlocks->where('method', 'coins')->count();
            $chartAdUnlocks[] = $dayUnlocks->where('method', 'ad')->count();
            $chartPlays[] = count($startsByDay->get($day, []));
            $cursor->addDay();
        }

        $episodes = null;
        $finishedInPeriod = 0;
        if ($selected) {
            $seriesEpisodes = Episode::where('series_id', $selected->id)->orderBy('number')->get();
            $numberById = $seriesEpisodes->pluck('number', 'id');
            $maxByUser = [];
            foreach (WatchHistory::where('series_id', $selected->id)->get(['user_id', 'episode_id']) as $w) {
                $number = (int) ($numberById[$w->episode_id] ?? 0);
                if ($number > ($maxByUser[$w->user_id] ?? 0)) {
                    $maxByUser[$w->user_id] = $number;
                }
            }
            $totalReached = count(array_filter($maxByUser, fn ($max) => $max >= 1));
            $lastNumber = (int) ($lastEpisode[$selected->id] ?? 0);
            $finishedInPeriod = $lastNumber > 0
                ? $filteredWatches->filter(fn ($w) => (int) ($episodeNumbers[$w->episode_id] ?? 0) === $lastNumber)->pluck('user_id')->unique()->count()
                : 0;

            $episodes = [];
            foreach ($seriesEpisodes as $ep) {
                $reached = count(array_filter($maxByUser, fn ($max) => $max >= $ep->number));
                $coinUnlocks = $filteredCoinUnlocks->where('number', $ep->number);
                $episodes[] = [
                    'number' => (int) $ep->number,
                    'free' => $ep->number <= $selected->free_episodes,
                    'reached' => $reached,
                    'pct' => $totalReached > 0 ? round($reached / $totalReached * 100, 1) : 0,
                    'starts' => $filteredStarts->where('episode_id', $ep->id)->count(),
                    'coin_unlocks' => $coinUnlocks->count(),
                    'coins' => (int) $coinUnlocks->sum('coins_spent'),
                    'ad_unlocks' => $filteredUnlocks->where('method', 'ad')->where('number', $ep->number)->count(),
                    'vip_unlocks' => $filteredUnlocks->where('method', 'vip')->where('number', $ep->number)->count(),
                ];
            }
        }

        return [
            'days' => $days,
            'sort' => $sort,
            'selected' => $selected,
            'selectedId' => $selected?->id,
            'seriesList' => $seriesList,
            'rows' => $rows,
            'episodes' => $episodes,
            'finishedInPeriod' => $finishedInPeriod,
            'startDate' => $start,
            'endDate' => $end,
            'totalCoins' => (int) $filteredCoinUnlocks->sum('coins_spent'),
            'totalCoinUnlocks' => $filteredCoinUnlocks->count(),
            'totalAdUnlocks' => $filteredUnlocks->where('method', 'ad')->count(),
            'totalVipUnlocks' => $filteredUnlocks->where('method', 'vip')->count(),
            'totalPayingViewers' => $payersCount,
            'totalAdUnlockCount' => $filteredUnlocks->where('method', 'ad')->count(),
            'viewersCount' => $viewersCount,
            'totalStarts' => $filteredStarts->count(),
            'paidPct' => $viewersCount > 0 ? round($payersCount / $viewersCount * 100, 1) : 0,
            'chart' => [
                'labels' => $labels,
                'coins' => $chartCoins,
                'coin_unlocks' => $chartCoinUnlocks,
                'ad_unlocks' => $chartAdUnlocks,
                'plays' => $chartPlays,
            ],
        ];
    }
}
