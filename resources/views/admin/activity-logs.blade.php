@extends('layouts.admin')
@section('title', 'Activity Logs - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
        <span class="sm:hidden">Activity Logs</span>
        <span class="hidden sm:inline">Activity Logs</span>
    </span>
</nav>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Audit & Activity Logs</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Complete system event logs tracking IP addresses, user agents, logins, and data modifications.</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50 p-4">
        <div class="p-6">
            <form method="GET" action="{{ url('/activity-logs') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search logs description, IP, event..." class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100" />
                <select name="event" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100">
                    <option value="">All Events</option>
                    @foreach(['login' => 'Login', 'logout' => 'Logout', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete'] as $value => $label)
                        <option value="{{ $value }}" {{ request('event') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="py-2 px-3 text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg transition-colors flex items-center justify-center gap-1.5">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i> Filter Logs
                </button>
            </form>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="w-full overflow-x-auto border border-slate-200 dark:border-zinc-800 rounded-xl bg-white dark:bg-zinc-900 shadow-2xs">
        <table class="w-full text-left text-xs border-collapse">
            <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[11px] font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">
                <tr>
                    <th class="px-4 py-3.5">User</th>
                    <th class="px-4 py-3.5">Event</th>
                    <th class="px-4 py-3.5">Description</th>
                    <th class="px-4 py-3.5">IP Address</th>
                    <th class="px-4 py-3.5">User Agent</th>
                    <th class="px-4 py-3.5">Timestamp</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60 text-slate-700 dark:text-zinc-300">
                @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-zinc-800/40 transition-colors">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <img src="{{ asset('images/default-avatar.jpg') }}" class="w-6 h-6 rounded-full object-cover" />
                                <span class="font-semibold text-slate-900 dark:text-zinc-100">{{ $log->user_name ?: 'System' }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-mono">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $log->event === 'login' ? 'bg-emerald-950/60 text-emerald-400' : ($log->event === 'delete' ? 'bg-rose-950/60 text-rose-400' : 'bg-indigo-950/60 text-indigo-400') }}"> {{ $log->event }} </span>
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-900 dark:text-zinc-100">{{ $log->description }}</td>
                        <td class="px-4 py-3 font-mono text-slate-500">{{ mask_ip($log->ip_address) }}</td>
                        <td class="px-4 py-3 text-slate-400 truncate max-w-xs" title="{{ $log->user_agent }}">{{ $log->user_agent }}</td>
                        <td class="px-4 py-3 text-slate-500 text-[11px] whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">No activity logs found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>
</div>
@endsection
