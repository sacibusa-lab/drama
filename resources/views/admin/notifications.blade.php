@extends('layouts.admin')
@section('title', 'Notifications Center - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Notification…</span>
                <span class="hidden sm:inline">Notification Center</span>
            </span>
            </nav>
<div class="space-y-6 max-w-4xl">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Notifications Center</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">View system alerts, user registration events, and automated notifications.</p>
        </div>
        <div class="flex items-center gap-3">
            <form method="POST" action="{{ url('/notifications/read-all') }}">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    <span>Mark All as Read</span>
                </button>
            </form>
        </div>
    </div>
    <!-- Filter Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 dark:border-zinc-800">
        <a href="{{ url('/notifications?filter=all') }}" class="px-4 py-2.5 text-xs font-semibold {{ $filter === 'all' ? 'border-b-2 border-indigo-600 text-indigo-600 dark:text-indigo-400 font-bold' : 'border-b-2 border-transparent text-slate-500 dark:text-zinc-400 hover:text-slate-900' }}"> All Notifications ({{ $total }}) </a>
        <a href="{{ url('/notifications?filter=unread') }}" class="px-4 py-2.5 text-xs font-semibold {{ $filter === 'unread' ? 'border-b-2 border-indigo-600 text-indigo-600 dark:text-indigo-400 font-bold' : 'border-b-2 border-transparent text-slate-500 dark:text-zinc-400 hover:text-slate-900' }}"> Unread Only ({{ $unread }}) </a>
    </div>
    <!-- Notification List -->
    <div class="space-y-3">
        @forelse($notifications as $notif)
        @php
            $d = $notif->data;
            $isUnread = !$notif->read_at;
            $isPayment = ($d['kind'] ?? '') === 'payment' || str_contains((string) ($d['title'] ?? ''), 'Payment');
        @endphp
        <div class="linear-card p-4 flex items-start justify-between gap-4 {{ $isUnread ? 'border-l-4 border-l-indigo-500 font-medium' : 'opacity-75' }}">
            <div class="flex items-start gap-4">
                <div class="p-2.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 shrink-0">
                    <i data-lucide="{{ $isPayment ? 'credit-card' : 'user-plus' }}" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h4 class="text-sm font-bold text-slate-900 dark:text-zinc-100">{{ $d['title'] ?? 'Notification' }}</h4>
                        @if($isUnread)
                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600 dark:text-zinc-400 mt-1">{{ $d['body'] ?? '' }}</p>
                    <span class="text-[11px] text-slate-400 dark:text-zinc-500 mt-2 block">{{ $notif->created_at->diffForHumans() }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @if($isUnread)
                <form method="POST" action="{{ url('/notifications/' . $notif->id . '/read') }}">
                    @csrf
                    <button type="submit" class="p-1.5 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400" title="Mark as Read">
                        <i data-lucide="check" class="w-4 h-4"></i>
                    </button>
                </form>
                @endif
                <form method="POST" action="{{ url('/notifications/' . $notif->id) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-500" title="Delete">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </div>
        @empty
        <div class="linear-card p-8 text-center">
            <p class="text-sm text-slate-500 dark:text-zinc-400">No notifications found.</p>
        </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection
