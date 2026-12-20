@extends('layouts.admin')
@section('title', 'Notification Center - ' . $appName)
@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-xs text-slate-500 mb-1">Home / Notifications</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Notification Center</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">View system alerts, user registration events, and automated notifications.</p></div>
        <form method="POST" action="{{ url('/notifications/read-all') }}">@csrf<button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold px-3.5 py-2"><i data-lucide="check-check" class="w-4 h-4"></i>Mark All as Read</button></form>
    </div>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl overflow-hidden">
        <div class="flex items-center gap-2 border-b border-zinc-200 dark:border-zinc-800 px-4 py-3 text-xs font-semibold">
            <a href="{{ url('/notifications?filter=all') }}" class="px-3 py-1.5 rounded-lg {{ $filter === 'all' ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:bg-zinc-100 dark:hover:bg-zinc-900' }}">All Notifications ({{ $total }})</a>
            <a href="{{ url('/notifications?filter=unread') }}" class="px-3 py-1.5 rounded-lg {{ $filter === 'unread' ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:bg-zinc-100 dark:hover:bg-zinc-900' }}">Unread Only ({{ $unread }})</a>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-zinc-800/70">
            @forelse($notifications as $notif)
            @php $d = $notif->data; @endphp
            <div class="flex items-start gap-4 px-6 py-4 {{ $notif->read_at ? '' : 'bg-indigo-50/40 dark:bg-indigo-950/20' }}">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0"><i data-lucide="{{ ($d['kind'] ?? '') === 'payment' ? 'credit-card' : 'user-plus' }}" class="w-4 h-4"></i></div>
                <div class="min-w-0 flex-1"><div class="text-sm font-semibold text-slate-900 dark:text-zinc-100">{{ $d['title'] ?? 'Notification' }}</div><div class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">{{ $d['body'] ?? '' }}</div><div class="text-[10px] text-slate-400 mt-1">{{ $notif->created_at->diffForHumans() }}</div></div>
                <div class="flex items-center gap-2 shrink-0">
                    @if(!$notif->read_at)<form method="POST" action="{{ url('/notifications/' . $notif->id . '/read') }}">@csrf<button class="p-2 rounded-lg text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/30" title="Mark read"><i data-lucide="check" class="w-4 h-4"></i></button></form>@endif
                    <form method="POST" action="{{ url('/notifications/' . $notif->id) }}">@csrf @method('DELETE')<button class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30" title="Delete"><i data-lucide="trash-2" class="w-4 h-4"></i></button></form>
                </div>
            </div>
            @empty
            <div class="p-10 text-center text-sm text-slate-500">No notifications found.</div>
            @endforelse
        </div>
        @if($notifications->hasPages())<div class="px-6 py-4 border-t border-zinc-200 dark:border-zinc-800">{{ $notifications->links() }}</div>@endif
    </div>
</div>
@endsection
