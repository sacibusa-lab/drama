@extends('layouts.admin')
@section('title', 'Ticket #' . $ticket->id . ' - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <a href="{{ url('/admin/support-tickets') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">Support Tickets</a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
        <span class="sm:hidden">#{{ $ticket->id }}</span>
        <span class="hidden sm:inline">#{{ $ticket->id }}</span>
    </span>
</nav>
<div class="space-y-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">#{{ $ticket->id }}</h1>
                @if($ticket->status === 'closed')
                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 font-bold text-[10px] uppercase inline-flex items-center gap-1">
                    <i data-lucide="check-circle" class="w-2.5 h-2.5"></i> Closed </span>
                @else
                <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/20 text-emerald-600 dark:text-emerald-400 font-bold text-[10px] uppercase inline-flex items-center gap-1">
                    <i data-lucide="message-circle" class="w-2.5 h-2.5"></i> Open </span>
                @endif
            </div>
            <div class="text-slate-600 dark:text-zinc-300 font-semibold mt-1">{{ $ticket->subject }}</div>
            <div class="text-xs text-slate-500 dark:text-zinc-400 mt-1"> User: <span class="font-semibold text-slate-700 dark:text-zinc-200">{{ $ticket->user?->name }}</span>
                <span class="mx-2 text-slate-300 dark:text-zinc-700">•</span> Created: {{ $ticket->created_at?->format('M j, Y H:i') }} </div>
        </div>
        <div class="flex items-center gap-2">
            @if($ticket->status !== 'closed')
            <form method="POST" action="{{ url('/admin/support-tickets/' . $ticket->id . '/close') }}" onsubmit="return confirm('Close this ticket?');">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs px-4 py-2 bg-slate-900 dark:bg-zinc-950 text-white hover:bg-slate-800 dark:hover:bg-zinc-900">
                    <i data-lucide="lock" class="w-4 h-4"></i>
                    <span>Close</span>
                </button>
            </form>
            @endif
        </div>
    </div>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Conversation</h3>
            </div>
        </div>
        <div class="p-6">
            <div class="space-y-4">
                @foreach($ticket->messages as $message)
                @php
                    $isSupport = $message->sender_type !== 'user';
                    $body = preg_replace('/\\\\n|\r?\n/', ' ', (string) $message->body);
                @endphp
                <div class="flex {{ $isSupport ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[680px] w-full lg:w-2/3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="text-[11px] font-semibold text-slate-500 dark:text-zinc-400"> {{ $isSupport ? 'Support' : ($message->user?->name ?? $ticket->user?->name) }} </div>
                            <div class="text-[10px] text-slate-400 dark:text-zinc-500 whitespace-nowrap"> {{ $message->created_at?->format('M j, Y H:i') }} </div>
                        </div>
                        <div class="mt-1.5 px-4 py-3 rounded-2xl border {{ $isSupport ? 'bg-indigo-50 dark:bg-indigo-950/40 border-indigo-200 dark:border-indigo-900/40' : 'bg-slate-50 dark:bg-zinc-900/40 border-slate-200 dark:border-zinc-800' }} text-slate-900 dark:text-zinc-100">
                            <div class="text-sm leading-relaxed whitespace-pre-wrap">{{ $body }}</div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Reply</h3>
            </div>
        </div>
        <div class="p-6">
            <form method="POST" action="{{ url('/admin/support-tickets/' . $ticket->id . '/reply') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Message</label>
                    <textarea name="message" required rows="5" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500 disabled:opacity-60" ></textarea>
                </div>
                <div class="pt-1">
                    <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs px-5 py-3">
                        <i data-lucide="send" class="w-4 h-4"></i>
                        <span>Send Reply</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
