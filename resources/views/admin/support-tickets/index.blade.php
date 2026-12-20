@extends('layouts.admin')
@section('title', 'Support Tickets - ' . $appName)
@section('content')
<div class="space-y-6">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Support Tickets</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Support Tickets</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">User-to-support tickets with threaded replies.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @foreach(['open' => 'Open', 'closed' => 'Closed', 'all' => 'All'] as $key => $label)
        <a href="{{ url('/admin/support-tickets?status=' . $key) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $status === $key ? 'bg-indigo-600 text-white' : 'bg-slate-100 dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 hover:bg-slate-200 dark:hover:bg-zinc-800' }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="w-full overflow-x-auto border border-slate-200 dark:border-zinc-800 rounded-xl bg-white dark:bg-zinc-900">
        <div class="p-4 border-b border-slate-200 dark:border-zinc-800"><h2 class="text-sm font-bold">Tickets</h2><p class="text-xs text-slate-500 mt-0.5">{{ $tickets->total() }} total tickets</p></div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] uppercase font-semibold text-slate-400"><tr><th class="px-4 py-3">Ticket</th><th class="px-4 py-3">User</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Last Message</th><th class="px-4 py-3">Updated</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                @forelse($tickets as $ticket)
                @php $last = $ticket->messages->last(); @endphp
                <tr class="hover:bg-slate-50/70 dark:hover:bg-zinc-800/30">
                    <td class="px-4 py-3"><a href="{{ url('/admin/support-tickets/' . $ticket->id) }}" class="font-bold text-indigo-600 hover:underline">#{{ $ticket->id }}</a><div class="text-[11px] text-slate-500 truncate max-w-xs">{{ $ticket->subject }}</div></td>
                    <td class="px-4 py-3"><div class="flex items-center gap-2"><img src="{{ $ticket->user?->avatar_url }}" class="w-6 h-6 rounded-full object-cover" alt=""><span class="font-medium">{{ $ticket->user?->name ?? 'Deleted User' }}</span></div></td>
                    <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $ticket->status === 'open' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800' }}">{{ ucfirst($ticket->status) }}</span></td>
                    <td class="px-4 py-3 text-slate-500 max-w-xs"><div class="truncate">{{ $last?->body ?? '—' }}</div></td>
                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $ticket->updated_at?->format('M d, Y H:i') }}</td>
                    <td class="px-4 py-3 text-right"><a href="{{ url('/admin/support-tickets/' . $ticket->id) }}" class="px-2.5 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-[11px] font-semibold">View Ticket</a></td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">No support tickets found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($tickets->hasPages())<div>{{ $tickets->links() }}</div>@endif
</div>
@endsection
