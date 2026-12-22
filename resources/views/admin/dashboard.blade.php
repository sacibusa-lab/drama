@extends('layouts.admin')
@section('title', $appName . ' - Enterprise Control Panel')
@section('content')
<div class="space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Overview Dashboard</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Real-time statistics, mobile user growth, and content performance.</p></div>
    </div>
    <!-- Metric Stat Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @php
            $cards = [
                ['Total Users', 'users', num($totalUsers), null, 'Total mobile app accounts'],
                ['Active Users', 'user-check', num($activeUsers), null, 'Verified active accounts'],
                ['New Users Today', 'user-plus', num($newToday), 'Today', 'Registered past 24 hours'],
                ['Subscriptions Revenue (Month)', 'dollar-sign', 'USD ' . number_format($monthRevenue, 2), null, 'Today USD ' . number_format($todayRevenue, 2) . ' • This week: USD ' . number_format($weekRevenue, 2)],
                ['Drama Shorts', 'film', num($totalSeries), null, $publishedSeries . ' published • ' . $featuredSeries . ' featured'],
                ['Total Episodes', 'video', num($totalEpisodes), null, 'Total uploaded video episodes'],
                ['Active VIP Members', 'crown', num($vipMembers), null, 'Active VIP subscription packages'],
                ['Total Views', 'play-circle', num($totalViews), null, 'Total audience streaming views'],
            ];
        @endphp
        @foreach($cards as [$label, $icon, $value, $badge, $sub])
        <div class="linear-card linear-card-hover p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between"><span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</span><div class="text-zinc-400 dark:text-zinc-500"><i data-lucide="{{ $icon }}" class="w-4 h-4"></i></div></div>
            <div class="mt-4 flex items-baseline justify-between"><div class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50 tabular-nums">{{ $value }}</div>@if($badge)<div class="flex items-center gap-1 text-xs font-semibold text-slate-500"><i data-lucide="minus" class="w-3.5 h-3.5"></i><span>{{ $badge }}</span></div>@endif</div>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-2">{{ $sub }}</p>
        </div>
        @endforeach
    </div>

    <!-- Charts & Activity Split Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Registration Chart -->
        <div class="lg:col-span-2">
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                <div class="px-6 pt-6 flex items-start justify-between gap-4"><div class="space-y-1.5"><h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">User Registrations Trend</h3><p class="text-sm text-zinc-500 dark:text-zinc-400">Daily mobile user sign-ups over the last 7 days.</p></div></div>
                <div class="p-6"><div class="h-72 w-full pt-4"><canvas id="registrationChart"></canvas></div></div>
            </div>
        </div>
        <!-- System Activity Feed -->
        <div>
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                <div class="px-6 pt-6 flex items-start justify-between gap-4"><div class="space-y-1.5"><h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Recent Audit Logs</h3><p class="text-sm text-zinc-500 dark:text-zinc-400">Latest system and user operations.</p></div></div>
                <div class="p-6"><div class="space-y-4">
                    @foreach($logs as $log)
                    <div class="flex items-start gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800/60 last:border-0 last:pb-0">
                        <div class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 shrink-0"><i data-lucide="activity" class="w-4 h-4"></i></div>
                        <div class="min-w-0 flex-1"><div class="text-xs font-semibold text-slate-900 dark:text-zinc-100 truncate">{{ $log->description }}</div><div class="text-[11px] text-slate-400 dark:text-zinc-500 mt-0.5">{{ $log->user_name }} &bull; {{ $log->created_at->diffForHumans() }}</div></div>
                    </div>
                    @endforeach
                </div></div>
            </div>
        </div>
    </div>

    <!-- Recent Users & Shortcuts Table -->
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5"><h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Latest Registered Users</h3><p class="text-sm text-zinc-500 dark:text-zinc-400">Most recently created accounts in the platform.</p></div>
            <div class="shrink-0"><a href="{{ url('/users') }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300"><i data-lucide="arrow-right" class="w-4 h-4"></i><span>View All Users</span></a></div>
        </div>
        <div class="p-6"><div class="overflow-x-auto md:overflow-x-visible scrollbar-thin">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="border-b border-slate-200 dark:border-zinc-800 text-slate-400 uppercase text-[10px] font-semibold"><tr><th class="py-3 px-4 whitespace-nowrap">User</th><th class="py-3 px-4 whitespace-nowrap">Role</th><th class="py-3 px-4 whitespace-nowrap">Status</th><th class="py-3 px-4 whitespace-nowrap">Date Joined</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60">
                    @foreach($recentUsers as $u)
                    <tr>
                        <td class="py-3 px-4 whitespace-nowrap"><div class="flex items-center gap-3"><img src="{{ $u->avatar_url }}" class="w-7 h-7 rounded-full object-cover" /><div><div class="font-semibold text-slate-900 dark:text-zinc-100">{{ $u->name }}</div><div class="text-[10px] text-slate-400">{{ $u->maskedEmail() }}</div></div></div></td>
                        <td class="py-3 px-4 whitespace-nowrap"><span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800/50"> {{ $u->role === 'user' ? 'User' : ucfirst(str_replace('_',' ', $u->role)) }} </span></td>
                        <td class="py-3 px-4 whitespace-nowrap"><span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap {{ $u->is_banned ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border-rose-200 dark:border-rose-800/50' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50' }}"> {{ $u->is_banned ? 'Banned' : 'Active' }} </span></td>
                        <td class="py-3 px-4 text-slate-400 text-[11px] whitespace-nowrap">{{ $u->created_at?->format('M d, Y') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
</div>
    <!-- Script to render Chart.js chart -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('registrationChart');
            if (ctx && window.Chart) {
                const isDark = document.documentElement.classList.contains('dark');
                const line = isDark ? '#fafafa' : '#18181b';
                const grid = isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(9, 9, 11, 0.06)';
                new window.Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: @json($labels),
                        datasets: [{
                            label: 'New Registrations',
                            data: @json($trend),
                            borderColor: line,
                            backgroundColor: isDark ? 'rgba(250, 250, 250, 0.06)' : 'rgba(24, 24, 27, 0.06)',
                            pointBackgroundColor: line,
                            fill: true,
                            tension: 0.4,
                            borderWidth: 2.5,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            x: {
                                grid: { color: grid },
                                ticks: { color: '#a1a1aa', font: { size: 11 } }
                            },
                            y: {
                                beginAtZero: true,
                                grid: { color: grid },
                                ticks: { color: '#a1a1aa', font: { size: 11 }, precision: 0 }
                            }
                        }
                    }
                });
            }
        });
    </script>
@endsection
