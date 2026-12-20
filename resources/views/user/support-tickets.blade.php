@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="site-container pt-8 sm:pt-10 pb-16 space-y-6 max-w-5xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3"><a href="{{ url('/my-account') }}" class="p-2 rounded-xl bg-zinc-900 border border-zinc-800 text-zinc-400 hover:text-white"><i data-lucide="chevron-left" class="w-4 h-4"></i></a><div><h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">Help &amp; Support</h1><p class="text-xs text-zinc-500 mt-0.5">Get assistance, report issues, or track your customer support tickets.</p></div></div>
        <a href="#new-ticket" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-bold text-white" style="background: var(--accent-primary);"><i data-lucide="plus" class="w-4 h-4"></i>Open New Ticket</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        <div class="rounded-2xl p-5" style="background-color:#09090b;border:1px solid #18181b;"><div class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">TOTAL TICKETS</div><div class="mt-2 text-3xl font-black text-white">{{ $total }}</div><div class="mt-1 text-xs text-zinc-400">All-time customer requests</div></div>
        <div class="rounded-2xl p-5" style="background-color:#09090b;border:1px solid #18181b;"><div class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">ACTIVE / OPEN</div><div class="mt-2 text-3xl font-black text-emerald-400">{{ $open }}</div><div class="mt-1 text-xs text-zinc-400">Awaiting reply or under review</div></div>
        <div class="rounded-2xl p-5" style="background-color:#09090b;border:1px solid #18181b;"><div class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">RESOLVED / CLOSED</div><div class="mt-2 text-3xl font-black text-zinc-300">{{ $closed }}</div><div class="mt-1 text-xs text-zinc-400">Completed inquiries</div></div>
    </div>
    <div class="flex items-center gap-2 border-b border-zinc-800 pb-3 text-xs font-semibold">
        <a href="{{ url('/support-tickets') }}" class="px-4 py-2 rounded-full {{ $status === 'all' ? 'bg-white text-zinc-950' : 'text-zinc-400 hover:text-white' }}">All Tickets</a>
        <a href="{{ url('/support-tickets?status=open') }}" class="px-4 py-2 rounded-full {{ $status === 'open' ? 'bg-white text-zinc-950' : 'text-zinc-400 hover:text-white' }}">Open</a>
        <a href="{{ url('/support-tickets?status=closed') }}" class="px-4 py-2 rounded-full {{ $status === 'closed' ? 'bg-white text-zinc-950' : 'text-zinc-400 hover:text-white' }}">Closed</a>
    </div>
    <div class="space-y-3">
        @forelse($tickets as $ticket)
        @php $last = $ticket->messages->first(); @endphp
        <a href="{{ url('/support-tickets/' . $ticket->id) }}" class="block rounded-2xl p-5 transition hover:border-zinc-700" style="background-color:#09090b;border:1px solid #18181b;">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $ticket->status === 'open' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-zinc-800 text-zinc-400' }}"><i data-lucide="ticket" class="w-4 h-4"></i></span>
                    <div><div class="flex items-center gap-2"><span class="text-xs font-bold text-zinc-500">#{{ $ticket->id }}</span><span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $ticket->status === 'open' ? 'bg-emerald-500/15 text-emerald-400' : 'bg-zinc-800 text-zinc-400' }}">{{ ucfirst($ticket->status) }}</span></div><h2 class="mt-1 text-sm font-bold text-white">{{ $ticket->subject }}</h2><p class="mt-1 text-xs text-zinc-400 line-clamp-2">{{ $last?->body ?? '' }}</p></div>
                </div>
                <div class="text-end"><div class="text-[11px] text-zinc-500">{{ $ticket->updated_at->diffForHumans() }}</div><div class="mt-2 text-xs font-bold" style="color: var(--accent-primary);">View Thread →</div></div>
            </div>
        </a>
        @empty
        <div class="rounded-2xl border border-zinc-800 p-10 text-center text-sm text-zinc-500">No support tickets found.</div>
        @endforelse
    </div>
    <div id="new-ticket" class="rounded-2xl p-6" style="background-color:#09090b;border:1px solid #18181b;">
        <h2 class="text-base sm:text-lg font-bold text-white tracking-tight">Open a Support Ticket</h2>
        <form method="POST" action="{{ url('/support-tickets') }}" class="mt-4 space-y-4">
            @csrf
            <div><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1.5">SUBJECT / INQUIRY TOPIC *</label><input type="text" name="subject" value="{{ old('subject') }}" required class="w-full px-4 py-3 bg-zinc-900 border border-zinc-800 rounded-xl text-sm text-white focus:outline-none focus:border-rose-500"></div>
            <div><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1.5">MESSAGE DESCRIPTION *</label><textarea name="message" rows="4" required class="w-full px-4 py-3 bg-zinc-900 border border-zinc-800 rounded-xl text-sm text-white focus:outline-none focus:border-rose-500">{{ old('message') }}</textarea></div>
            <div class="flex flex-wrap items-center justify-between gap-3"><p class="text-xs text-zinc-500">Our support team typically replies within 24 hours.</p><button type="submit" class="px-6 py-3 rounded-xl text-sm font-bold text-white" style="background: var(--accent-primary);">Submit Ticket</button></div>
        </form>
    </div>
</div>
@endsection
