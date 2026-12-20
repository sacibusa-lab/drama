@extends('layouts.admin')
@section('title', 'Activity Logs - ' . $appName)
@section('content')
<div class="space-y-6">
    <div><div class="text-xs text-slate-500 mb-1">Home / Activity Logs</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Activity Logs</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Complete system event logs tracking IP addresses, user agents, logins, and data modifications.</p></div>
    <form method="GET" action="{{ url('/activity-logs') }}" class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Search</label><input type="text" name="search" value="{{ request('search') }}" placeholder="Search logs..." class="w-full px-3.5 py-2 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
        <div class="w-44"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Event</label><select name="event" class="w-full px-3.5 py-2 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="all">All Events</option>@foreach($events as $ev)<option value="{{ $ev }}" @selected(request('event') === $ev)>{{ ucfirst($ev) }}</option>@endforeach</select></div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold">Filter Logs</button>
    </form>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full text-left text-xs"><thead class="border-b border-zinc-200 dark:border-zinc-800 text-slate-400 uppercase text-[10px] font-semibold"><tr><th class="py-3 px-4">User</th><th class="py-3 px-4">Event</th><th class="py-3 px-4">Description</th><th class="py-3 px-4">IP Address</th><th class="py-3 px-4">User Agent</th><th class="py-3 px-4">Timestamp</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60">
            @forelse($logs as $log)
            <tr class="hover:bg-slate-50 dark:hover:bg-zinc-900/40">
                <td class="py-3 px-4 font-semibold text-slate-800 dark:text-zinc-200">{{ $log->user_name }}</td>
                <td class="py-3 px-4"><span class="inline-flex rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 px-2 py-0.5 text-[10px] font-semibold">{{ $log->event }}</span></td>
                <td class="py-3 px-4 text-slate-600 dark:text-zinc-300 max-w-[320px] truncate">{{ $log->description }}</td>
                <td class="py-3 px-4 font-mono text-[11px] text-slate-500">{{ $log->ip_address }}</td>
                <td class="py-3 px-4 text-slate-500 max-w-[200px] truncate" title="{{ $log->user_agent }}">{{ $log->user_agent }}</td>
                <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="py-10 text-center text-slate-500">No activity logs found.</td></tr>
            @endforelse
        </tbody></table></div>
        @if($logs->hasPages())<div class="px-4 py-4 border-t border-zinc-200 dark:border-zinc-800">{{ $logs->links() }}</div>@endif
    </div>
</div>
@endsection
