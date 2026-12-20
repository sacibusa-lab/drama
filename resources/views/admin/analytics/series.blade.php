@extends('layouts.admin')
@section('title', 'Series Analytics - ' . $appName)
@section('content')
@php
    $sortLink = function ($key) use ($days, $selectedSeries, $sort, $dir) {
        $next = ($sort === $key && $dir === 'desc') ? 'asc' : 'desc';
        return url('/analytics/series') . '?' . http_build_query(array_filter(['series' => $selectedSeries, 'days' => $days, 'sort' => $key, 'dir' => $next]));
    };
@endphp
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Series Analytics</div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Series Analytics</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Episode unlocks with coins and ads, coins spent, episode starts and viewers</p>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">· {{ $startDate->format('M d, Y') }} – {{ $endDate->format('M d, Y') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ url('/analytics/series') }}" class="flex items-center gap-2">
                <input type="hidden" name="days" value="{{ $days }}">
                <select name="series" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg">
                    <option value="">All series</option>
                    @foreach($seriesList as $s)<option value="{{ $s->id }}" @selected((string) $selectedSeries === (string) $s->id)>{{ $s->title }}</option>@endforeach
                </select>
            </form>
            <div class="inline-flex rounded-lg border border-slate-200 dark:border-zinc-800 overflow-hidden">
                @foreach([7 => '7D', 30 => '30D', 90 => '90D', 365 => '1Y'] as $d => $label)
                <a href="{{ url('/analytics/series') . '?' . http_build_query(array_filter(['series' => $selectedSeries, 'days' => $d])) }}" class="px-3 py-1.5 text-xs font-semibold {{ $days === $d ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-800' }}">{{ $label }}</a>
                @endforeach
            </div>
            <a href="{{ url('/analytics/series/export') . '?' . http_build_query(array_filter(['series' => $selectedSeries, 'days' => $days])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300">CSV</a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 p-4"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Coins spent</div><div class="text-2xl font-bold text-slate-900 dark:text-zinc-100 mt-1">{{ num($totalCoins) }}</div><div class="text-[11px] text-slate-500 mt-1">On episode unlocks</div></div>
        <div class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 p-4"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Coin unlocks</div><div class="text-2xl font-bold text-slate-900 dark:text-zinc-100 mt-1">{{ num($totalCoinUnlocks) }}</div><div class="text-[11px] text-slate-500 mt-1">{{ $payersCount }} paying viewers</div></div>
        <div class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 p-4"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Ad unlocks</div><div class="text-2xl font-bold text-slate-900 dark:text-zinc-100 mt-1">{{ num($totalAdUnlocks) }}</div><div class="text-[11px] text-slate-500 mt-1">{{ $totalVipUnlocks }} VIP unlocks</div></div>
        <div class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 p-4"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Viewers</div><div class="text-2xl font-bold text-slate-900 dark:text-zinc-100 mt-1">{{ num($viewersCount) }}</div><div class="text-[11px] text-slate-500 mt-1">{{ $totalStarts }} episode starts · {{ $paidPct }}% paid</div></div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 p-5">
        <div class="flex items-center justify-between gap-3 mb-3"><div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Daily activity</h2><p class="text-xs text-slate-500 mt-0.5">Bars: coins spent · Lines: coin unlocks and ad unlocks · click “Episode starts” in the legend to show plays</p></div></div>
        <div class="relative h-64"><canvas id="analyticsChart"></canvas></div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-zinc-800"><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Series</h2><p class="text-xs text-slate-500 mt-0.5">Click a series to see its episodes. Click a column to sort.</p></div>
        <div class="overflow-x-auto"><table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] uppercase font-semibold text-slate-400">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3"><a href="{{ $sortLink('title') }}" class="hover:text-indigo-600">Series</a></th>
                    <th class="px-4 py-3"><a href="{{ $sortLink('coins') }}" class="hover:text-indigo-600">Coins</a></th>
                    <th class="px-4 py-3"><a href="{{ $sortLink('coin_unlocks') }}" class="hover:text-indigo-600">Coin unlocks</a></th>
                    <th class="px-4 py-3"><a href="{{ $sortLink('ad_unlocks') }}" class="hover:text-indigo-600">Ad unlocks</a></th>
                    <th class="px-4 py-3"><a href="{{ $sortLink('starts') }}" class="hover:text-indigo-600">Starts</a></th>
                    <th class="px-4 py-3"><a href="{{ $sortLink('viewers') }}" class="hover:text-indigo-600">Viewers</a></th>
                    <th class="px-4 py-3"><a href="{{ $sortLink('paid_pct') }}" class="hover:text-indigo-600">Paid %</a></th>
                    <th class="px-4 py-3"><a href="{{ $sortLink('finished') }}" class="hover:text-indigo-600">Finished</a></th>
                    <th class="px-4 py-3"><a href="{{ $sortLink('my_list') }}" class="hover:text-indigo-600">My List</a></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                @forelse($rows as $i => $row)
                <tr class="hover:bg-slate-50/70 dark:hover:bg-zinc-800/30">
                    <td class="px-4 py-3 text-slate-400">{{ $i + 1 }}</td>
                    <td class="px-4 py-3"><a href="{{ url('/series/' . $row['id'] . '/episodes') }}" class="font-semibold text-slate-900 dark:text-zinc-100 hover:text-indigo-600">{{ $row['title'] }}</a><div class="text-[10px] text-slate-400">{{ $row['episodes'] }} episodes</div></td>
                    <td class="px-4 py-3 font-semibold">{{ $row['coins'] }}</td>
                    <td class="px-4 py-3">{{ $row['coin_unlocks'] }}</td>
                    <td class="px-4 py-3">{{ $row['ad_unlocks'] }}</td>
                    <td class="px-4 py-3">{{ $row['starts'] }}</td>
                    <td class="px-4 py-3">{{ $row['viewers'] }}</td>
                    <td class="px-4 py-3">{{ rtrim(rtrim(number_format($row['paid_pct'], 1, '.', ''), '0'), '.') }}%</td>
                    <td class="px-4 py-3">{{ $row['finished'] }}</td>
                    <td class="px-4 py-3">{{ $row['my_list'] }}</td>
                </tr>
                @empty
                <tr><td colspan="10" class="px-4 py-10 text-center text-slate-400">No analytics data for this period.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    (function () {
        const canvas = document.getElementById('analyticsChart');
        if (!canvas || !window.Chart) return;
        const data = @js($chart);
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    { type: 'bar', label: 'Coins spent', data: data.coins, backgroundColor: 'rgba(99,102,241,.75)', borderRadius: 4, yAxisID: 'y' },
                    { type: 'line', label: 'Coin unlocks', data: data.coin_unlocks, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.12)', tension: .35, yAxisID: 'y1' },
                    { type: 'line', label: 'Ad unlocks', data: data.ad_unlocks, borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,.12)', tension: .35, yAxisID: 'y1' },
                    { type: 'line', label: 'Episode starts', data: data.starts, borderColor: '#e11d48', backgroundColor: 'rgba(225,29,72,.12)', tension: .35, yAxisID: 'y1', hidden: false }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales: { y: { beginAtZero: true, position: 'left' }, y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } } } }
        });
    })();
</script>
@endsection
