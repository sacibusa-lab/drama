@extends('layouts.admin')
@section('title', 'Series Analytics - ' . $appName)
@section('content')
@php
    $fmtPct = fn ($value) => rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
    $seriesUrl = url('/analytics/series');
    $baseQuery = array_filter(['days' => $days, 'series' => $selectedId, 'sort' => $sort], fn ($v) => $v !== null && $v !== '');
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
            @if($selected)
                            <a href="{{ $seriesUrl }}?days={{ $days }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">Series Analytics</a>
                    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">{{ mb_strlen($selected->title) > 14 ? mb_substr($selected->title, 0, 12) . '…' : $selected->title }}</span>
                <span class="hidden sm:inline">{{ $selected->title }}</span>
            </span>
            @else
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Series Analy…</span>
                <span class="hidden sm:inline">Series Analytics</span>
            </span>
            @endif
            </nav>

    <style>
        .dr-num { font-variant-numeric: tabular-nums; }
        .dr-bar { height: 6px; border-radius: 999px; background: rgba(148,163,184,.18); overflow: hidden; }
        .dr-bar > span { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #D9143E, #FF5A3C); }
        .dr-sort { color: inherit; text-decoration: none; }
        .dr-sort.active { color: #D9143E; }
    </style>

    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">
                    {{ $selected ? $selected->title : 'Series Analytics' }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">
                    Episode unlocks with coins and ads, coins spent, episode starts and viewers
                    &middot; {{ $startDate->format('M j, Y') }} &ndash; {{ $endDate->format('M j, Y') }}
                </p>
            </div>

            <form method="GET" action="{{ $seriesUrl }}" class="flex flex-wrap items-center gap-2">
                <select name="series" onchange="this.form.submit()" aria-label="Series"
                        class="px-3 py-2 bg-white dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs text-slate-900 dark:text-zinc-100">
                    <option value="">All series</option>
                    @foreach($seriesList as $s)
                        <option value="{{ $s->id }}" @selected($selectedId === $s->id)>{{ $s->title }}</option>
                    @endforeach
                </select>
                <div class="flex items-center gap-1 p-1 bg-white dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl">
                    @foreach([7 => '7D', 30 => '30D', 90 => '90D', 365 => '1Y'] as $d => $label)
                        <a href="{{ $seriesUrl }}?{{ http_build_query(array_merge($baseQuery, ['days' => $d])) }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $days === $d ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-zinc-400' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
                <input type="hidden" name="days" value="{{ $days }}">
                <a href="{{ $seriesUrl }}?{{ http_build_query($baseQuery + ['export' => 'csv']) }}"
                   class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-800 text-xs font-semibold text-slate-700 dark:text-zinc-300">
                    <i data-lucide="download" class="w-4 h-4"></i> CSV
                </a>
            </form>
        </div>

        <!-- KPIs -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="linear-card linear-card-hover p-6 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Coins spent</span>
                    <div class="text-zinc-400 dark:text-zinc-500">
                        <i data-lucide="coins" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline justify-between">
                    <div class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50 tabular-nums">{{ num($totalCoins) }}</div>
                </div>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-2">On episode unlocks</p>
            </div>
            <div class="linear-card linear-card-hover p-6 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Coin unlocks</span>
                    <div class="text-zinc-400 dark:text-zinc-500">
                        <i data-lucide="lock-open" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline justify-between">
                    <div class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50 tabular-nums">{{ num($totalCoinUnlocks) }}</div>
                </div>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-2">{{ $totalPayingViewers }} paying viewers</p>
            </div>
            <div class="linear-card linear-card-hover p-6 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Ad unlocks</span>
                    <div class="text-zinc-400 dark:text-zinc-500">
                        <i data-lucide="clapperboard" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline justify-between">
                    <div class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50 tabular-nums">{{ num($totalAdUnlocks) }}</div>
                </div>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-2">{{ $totalVipUnlocks }} VIP unlocks</p>
            </div>
            <div class="linear-card linear-card-hover p-6 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Viewers</span>
                    <div class="text-zinc-400 dark:text-zinc-500">
                        <i data-lucide="users" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline justify-between">
                    <div class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50 tabular-nums">{{ num($viewersCount) }}</div>
                </div>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-2">{{ $totalStarts }} episode starts · {{ $fmtPct($paidPct) }}% paid</p>
            </div>
        </div>

        <!-- Daily chart -->
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Daily activity</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Bars: coins spent · Lines: coin unlocks and ad unlocks · click “Episode starts” in the legend to show plays</p>
                </div>
            </div>

            <div class="p-6">
                <div class="h-72"><canvas id="drAnalyticsChart" aria-label="Daily coins spent, unlocks and episode starts" role="img"></canvas></div>
            </div>
        </div>

        @if($selected && $episodes !== null)
            <!-- Per-episode funnel -->
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                <div class="px-6 pt-6 flex items-start justify-between gap-4">
                    <div class="space-y-1.5">
                        <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Episodes</h3>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Free episodes: 1–{{ $selected->free_episodes }} · Viewers reached = saved progress at this episode or later (all time) · {{ $finishedInPeriod }} viewers finished the series in this period</p>
                    </div>
                </div>

                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-zinc-500">
                                <tr>
                                    <th class="py-3 px-3">Episode</th>
                                    <th class="py-3 px-3">Viewers reached</th>
                                    <th class="py-3 px-3 text-right">Starts</th>
                                    <th class="py-3 px-3 text-right">Coin unlocks</th>
                                    <th class="py-3 px-3 text-right">Coins</th>
                                    <th class="py-3 px-3 text-right">Ad unlocks</th>
                                    <th class="py-3 px-3 text-right">VIP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($episodes as $ep)
                                    <tr class="border-t border-slate-200 dark:border-zinc-800">
                                        <td class="py-2.5 px-3 font-semibold text-slate-900 dark:text-zinc-100 whitespace-nowrap">
                                            EP {{ $ep['number'] }}
                                            @if($ep['free'])
                                                <span class="ml-1 text-[10px] font-bold text-emerald-500">FREE</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3" style="min-width:180px">
                                            <div class="flex items-center gap-3">
                                                <div class="dr-bar" style="flex:1"><span style="width: {{ $fmtPct($ep['pct']) }}%"></span></div>
                                                <span class="dr-num text-slate-600 dark:text-zinc-400 whitespace-nowrap" style="width:96px">{{ $ep['reached'] }} · {{ $fmtPct($ep['pct']) }}%</span>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ $ep['starts'] }}</td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ $ep['coin_unlocks'] }}</td>
                                        <td class="py-2.5 px-3 text-right dr-num font-bold text-amber-500">{{ $ep['coins'] }}</td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ $ep['ad_unlocks'] }}</td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ $ep['vip_unlocks'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @else
            <!-- Series ranking -->
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                <div class="px-6 pt-6 flex items-start justify-between gap-4">
                    <div class="space-y-1.5">
                        <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Series</h3>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Click a series to see its episodes. Click a column to sort.</p>
                    </div>
                </div>

                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-zinc-500">
                                <tr>
                                    <th class="py-3 px-3">#</th>
                                    <th class="py-3 px-3">Series</th>
                                    <th class="py-3 px-3 text-right"><a class="dr-sort{{ $sort === 'coins' ? ' active' : '' }}" href="{{ $seriesUrl }}?days={{ $days }}&amp;sort=coins">Coins</a></th>
                                    <th class="py-3 px-3 text-right"><a class="dr-sort{{ $sort === 'unlocks' ? ' active' : '' }}" href="{{ $seriesUrl }}?days={{ $days }}&amp;sort=unlocks">Coin unlocks</a></th>
                                    <th class="py-3 px-3 text-right"><a class="dr-sort{{ $sort === 'ads' ? ' active' : '' }}" href="{{ $seriesUrl }}?days={{ $days }}&amp;sort=ads">Ad unlocks</a></th>
                                    <th class="py-3 px-3 text-right"><a class="dr-sort{{ $sort === 'plays' ? ' active' : '' }}" href="{{ $seriesUrl }}?days={{ $days }}&amp;sort=plays">Starts</a></th>
                                    <th class="py-3 px-3 text-right"><a class="dr-sort{{ $sort === 'viewers' ? ' active' : '' }}" href="{{ $seriesUrl }}?days={{ $days }}&amp;sort=viewers">Viewers</a></th>
                                    <th class="py-3 px-3 text-right"><a class="dr-sort{{ $sort === 'conversion' ? ' active' : '' }}" href="{{ $seriesUrl }}?days={{ $days }}&amp;sort=conversion">Paid %</a></th>
                                    <th class="py-3 px-3 text-right">Finished</th>
                                    <th class="py-3 px-3 text-right">My List</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $i => $row)
                                    <tr class="border-t border-slate-200 dark:border-zinc-800">
                                        <td class="py-2.5 px-3 dr-num text-slate-400">{{ $i + 1 }}</td>
                                        <td class="py-2.5 px-3">
                                            <a href="{{ $seriesUrl }}?days={{ $days }}&amp;series={{ $row['id'] }}" class="flex items-center gap-3">
                                                <img src="{{ $row['poster_url'] }}" alt="" class="w-10 h-14 rounded-lg object-cover bg-slate-100 dark:bg-zinc-900" loading="lazy">
                                                <span>
                                                    <span class="block font-semibold text-slate-900 dark:text-zinc-100">{{ $row['title'] }}</span>
                                                    <span class="block text-[11px] text-slate-500 dark:text-zinc-500">{{ $row['episodes'] }} episodes</span>
                                                </span>
                                            </a>
                                        </td>
                                        <td class="py-2.5 px-3 text-right dr-num font-bold text-amber-500">{{ num($row['coins']) }}</td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ num($row['coin_unlocks']) }}</td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ num($row['ad_unlocks']) }}</td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ num($row['starts']) }}</td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ num($row['viewers']) }}</td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ $fmtPct($row['paid_pct']) }}%</td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ num($row['finished']) }}</td>
                                        <td class="py-2.5 px-3 text-right dr-num text-slate-700 dark:text-zinc-300">{{ num($row['my_list']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.getElementById('drAnalyticsChart');
            if (!el || !window.Chart) return;
            const c = {!! json_encode($chart) !!};
            const dark = document.documentElement.classList.contains('dark');
            const grid = dark ? 'rgba(255,255,255,0.06)' : 'rgba(15,23,42,0.06)';
            const tick = dark ? '#A6A6B3' : '#64748b';
            new window.Chart(el, {
                data: {
                    labels: c.labels,
                    datasets: [
                        { type: 'bar', label: 'Coins spent', data: c.coins, backgroundColor: 'rgba(245,185,66,0.75)', borderRadius: 4, yAxisID: 'coins', order: 3 },
                        { type: 'line', label: 'Coin unlocks', data: c.coin_unlocks, borderColor: '#D9143E', backgroundColor: '#D9143E', tension: 0.35, borderWidth: 2.5, pointRadius: 2, yAxisID: 'count', order: 1 },
                        { type: 'line', label: 'Ad unlocks', data: c.ad_unlocks, borderColor: '#2FD38A', backgroundColor: '#2FD38A', tension: 0.35, borderWidth: 2, pointRadius: 2, yAxisID: 'count', order: 2 },
                        { type: 'line', label: 'Episode starts', data: c.plays, borderColor: '#94a3b8', backgroundColor: '#94a3b8', borderDash: [5, 4], tension: 0.35, borderWidth: 1.5, pointRadius: 0, yAxisID: 'count', order: 4, hidden: true }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { labels: { color: tick, boxWidth: 12, font: { size: 11 } } } },
                    scales: {
                        x: { grid: { color: grid }, ticks: { color: tick, font: { size: 10 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 12 } },
                        coins: { position: 'left', beginAtZero: true, grid: { color: grid }, ticks: { color: tick, precision: 0 }, title: { display: true, text: 'Coins', color: tick } },
                        count: { position: 'right', beginAtZero: true, grid: { display: false }, ticks: { color: tick, precision: 0 }, title: { display: true, text: 'Count', color: tick } }
                    }
                }
            });
        });
    </script>
@endsection
