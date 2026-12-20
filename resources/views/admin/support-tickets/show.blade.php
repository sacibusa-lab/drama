@extends('layouts.admin')
@section('title', 'Ticket #' . $ticket->id . ' - ' . $appName)
@section('content')
<div class="max-w-4xl mx-auto space-y-6 pb-16">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] text-slate-400 font-medium mb-1">Home / <a href="{{ url('/admin/support-tickets') }}" class="hover:text-indigo-600">Support Tickets</a> / #{{ $ticket->id }}</div>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">#{{ $ticket->id }}</h1>
                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $ticket->status === 'open' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800' }}">{{ ucfirst($ticket->status) }}</span>
                <span class="text-sm font-semibold text-slate-700 dark:text-zinc-300">{{ $ticket->subject }}</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">User: {{ $ticket->user?->name ?? 'Deleted User' }} • Created: {{ $ticket->created_at?->format('M d, Y H:i') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ url('/admin/support-tickets') }}" class="inline-flex items-center gap-2 rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4"><i data-lucide="arrow-left" class="w-4 h-4"></i>Back</a>
            @if($ticket->status !== 'closed')
            <form method="POST" action="{{ url('/admin/support-tickets/' . $ticket->id . '/close') }}">@csrf<button type="submit" class="rounded-md bg-rose-600 hover:bg-rose-500 text-white text-sm font-medium h-9 px-4">Close</button></form>
            @endif
        </div>
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">
        <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Conversation</h2>
        <div class="space-y-4">
            @foreach($ticket->messages as $message)
            @php $isAdmin = $message->sender_type === 'admin'; @endphp
            <div class="flex gap-3 {{ $isAdmin ? 'flex-row-reverse' : '' }}">
                <img src="{{ $message->user?->avatar_url ?? asset('images/default-avatar.jpg') }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-zinc-700 shrink-0" alt="">
                <div class="max-w-[80%]">
                    <div class="flex items-center gap-2 text-[11px] text-slate-500 {{ $isAdmin ? 'justify-end' : '' }}"><span class="font-semibold text-slate-700 dark:text-zinc-300">{{ $isAdmin ? 'Support' : ($message->user?->name ?? 'User') }}</span><span>{{ $message->created_at?->format('M d, Y H:i') }}</span></div>
                    <div class="mt-1 rounded-2xl px-4 py-3 text-sm whitespace-pre-line {{ $isAdmin ? 'bg-indigo-600 text-white' : 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200' }}">{{ $message->body }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
        <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Reply</h2>
        <form method="POST" action="{{ url('/admin/support-tickets/' . $ticket->id . '/reply') }}" class="space-y-3">@csrf
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Message</label><textarea name="message" rows="4" required placeholder="Write a reply..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></textarea></div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Send Reply</button></div>
        </form>
    </div>
</div>
@endsection
