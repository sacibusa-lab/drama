@extends('layouts.admin')
@section('title', 'Support Tickets - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
        <span class="sm:hidden">Support Tick…</span>
        <span class="hidden sm:inline">Support Tickets</span>
    </span>
</nav>
<div class="space-y-8">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Support Tickets</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">User-to-support tickets with threaded replies.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ url('/admin/support-tickets?status=open') }}" class="px-3 py-2 rounded-xl text-xs font-semibold border {{ $status === 'open' ? 'bg-indigo-50 text-indigo-600 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-900/40' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-400 border-slate-200 dark:border-zinc-800 hover:bg-slate-50 dark:hover:bg-zinc-800/50' }}"> Open </a>
            <a href="{{ url('/admin/support-tickets?status=closed') }}" class="px-3 py-2 rounded-xl text-xs font-semibold border {{ $status === 'closed' ? 'bg-indigo-50 text-indigo-600 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-900/40' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-400 border-slate-200 dark:border-zinc-800 hover:bg-slate-50 dark:hover:bg-zinc-800/50' }}"> Closed </a>
            <a href="{{ url('/admin/support-tickets') }}" class="px-3 py-2 rounded-xl text-xs font-semibold border {{ $status === 'all' || !in_array($status, ['open', 'closed'], true) ? 'bg-indigo-50 text-indigo-600 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-900/40' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-400 border-slate-200 dark:border-zinc-800 hover:bg-slate-50 dark:hover:bg-zinc-800/50' }}"> All </a>
        </div>
    </div>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Tickets</h3>
            </div>
        </div>
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 dark:border-zinc-800 text-[11px] font-semibold text-slate-450 uppercase tracking-wider">
                            <th class="py-3 px-4">Ticket</th>
                            <th class="py-3 px-4">User</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Last Message</th>
                            <th class="py-3 px-4">Updated</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-zinc-800 text-xs">
                        @forelse($tickets as $ticket)
                        @php
                            $lastMessage = $ticket->messages->last();
                            $lastBody = $lastMessage ? preg_replace('/\\\\n|\r?\n/', ' ', (string) $lastMessage->body) : '';
                        @endphp
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-zinc-900/20 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 dark:text-zinc-100">#{{ $ticket->id }}</div>
                                <div class="text-slate-500 dark:text-zinc-400 line-clamp-1 mt-0.5">{{ $ticket->subject }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap"> {{ $ticket->user?->name }} </td>
                            <td class="py-3.5 px-4">
                                @if($ticket->status === 'closed')
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 font-bold text-[10px] uppercase inline-flex items-center gap-1">
                                    <i data-lucide="check-circle" class="w-2.5 h-2.5"></i> Closed </span>
                                @else
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/20 text-emerald-600 dark:text-emerald-400 font-bold text-[10px] uppercase inline-flex items-center gap-1">
                                    <i data-lucide="message-circle" class="w-2.5 h-2.5"></i> Open </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 max-w-sm">
                                <div class="text-slate-500 dark:text-zinc-400 line-clamp-1">{{ $lastBody }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap"> {{ $ticket->updated_at?->format('M j, Y H:i') }} </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ url('/admin/support-tickets/' . $ticket->id) }}" class="text-slate-400 hover:text-indigo-600 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-zinc-800 transition-colors inline-flex items-center justify-center">
                                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500 dark:text-zinc-400"> No support tickets yet. </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $tickets->links() }}</div>
        </div>
    </div>
</div>
@endsection
