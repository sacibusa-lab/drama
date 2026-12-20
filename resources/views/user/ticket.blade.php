@extends('layouts.public')
@section('title', 'Ticket #' . $ticket->id . ' - ' . setting('app_name', 'DrameReel'))
@section('content')
<div class="site-container pt-8 sm:pt-10 pb-16 space-y-6 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ url('/support-tickets') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-400 hover:text-white"><i data-lucide="chevron-left" class="w-4 h-4"></i>Back to All Tickets</a>
        @if($ticket->status === 'open')
        <form method="POST" action="{{ url('/support-tickets/' . $ticket->id . '/close') }}">@csrf<button type="submit" class="px-4 py-2 rounded-xl bg-zinc-900 border border-zinc-800 text-xs font-bold text-zinc-300 hover:text-white">Close Ticket</button></form>
        @endif
    </div>
    <div class="rounded-2xl p-6 space-y-2" style="background-color:#09090b;border:1px solid #18181b;">
        <div class="flex items-center gap-2"><span class="text-sm font-black text-zinc-500">#{{ $ticket->id }}</span><span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $ticket->status === 'open' ? 'bg-emerald-500/15 text-emerald-400' : 'bg-zinc-800 text-zinc-400' }}">{{ $ticket->status === 'open' ? 'Active / Open' : 'Closed' }}</span></div>
        <h1 class="text-xl font-bold text-white">{{ $ticket->subject }}</h1>
        <div class="flex flex-wrap gap-3 text-xs text-zinc-500"><span>Opened: {{ $ticket->created_at->format('M d, Y H:i') }}</span><span>Updated: {{ $ticket->updated_at->diffForHumans() }}</span></div>
    </div>
    <div class="rounded-2xl p-6 space-y-5" style="background-color:#09090b;border:1px solid #18181b;">
        <div class="text-center text-[11px] text-zinc-500">Ticket opened on {{ $ticket->created_at->format('M d, Y') }}</div>
        @foreach($ticket->messages as $msg)
        @php $isSupport = $msg->sender_type === 'support'; @endphp
        <div class="flex {{ $isSupport ? '' : 'flex-row-reverse' }} gap-3">
            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $isSupport ? 'bg-rose-500/15 text-rose-400' : 'bg-zinc-800 text-zinc-300' }}">{{ $isSupport ? 'S' : strtoupper(substr($ticket->user->name ?? 'U', 0, 1)) }}</span>
            <div class="max-w-[80%] rounded-2xl px-4 py-3 {{ $isSupport ? 'bg-zinc-900 border border-zinc-800' : 'bg-rose-500/10 border border-rose-500/20' }}">
                <div class="flex items-center gap-2 text-[11px] font-semibold text-zinc-400"><span>{{ $isSupport ? 'Customer Support' : ($ticket->user->name ?? 'You') }}</span>@if($isSupport)<span class="rounded bg-rose-500/15 px-1.5 py-0.5 text-[9px] uppercase text-rose-300">Staff</span>@endif<span class="text-zinc-600">• {{ $msg->created_at->format('H:i') }}</span></div>
                <p class="mt-1.5 text-sm text-zinc-200 whitespace-pre-line">{{ $msg->body }}</p>
            </div>
        </div>
        @endforeach
        @if($ticket->status === 'open')
        <form method="POST" action="{{ url('/support-tickets/' . $ticket->id . '/reply') }}" class="pt-4 border-t border-zinc-800 space-y-3">@csrf<textarea name="message" rows="3" required placeholder="Write your reply..." class="w-full px-4 py-3 bg-zinc-900 border border-zinc-800 rounded-xl text-sm text-white focus:outline-none focus:border-rose-500"></textarea><div class="flex items-center justify-between"><span class="text-xs text-zinc-500">Replies are delivered directly to our support agents.</span><button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white" style="background: var(--accent-primary);">Send Reply</button></div></form>
        @endif
    </div>
</div>
@endsection
