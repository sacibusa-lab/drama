@extends('layouts.admin')
@section('title', 'Payment Orders - ' . $appName)
@section('content')
<div class="space-y-6">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Payment Orders</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Payment Orders</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Monitor payment lifecycle and coin credits.</p>
    </div>
    <form method="GET" action="{{ url('/payments/orders') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-xl p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Search</label><input type="text" name="search" value="{{ request('search') }}" placeholder="Order ID, user, email, package..." class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"></div>
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Provider</label><select name="provider" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"><option value="">All Providers</option>@foreach($providers as $provider)<option value="{{ $provider }}" @selected(request('provider') === $provider)>{{ $provider }}</option>@endforeach</select></div>
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Status</label><select name="status" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"><option value="">All Status</option>@foreach(['pending','paid','failed','canceled'] as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>@endforeach</select></div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold">Filter</button>
    </form>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-zinc-800 flex items-center justify-between"><h2 class="text-sm font-bold">Orders</h2><span class="text-xs text-slate-400">{{ $orders->total() }} orders</span></div>
        <div class="overflow-x-auto"><table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] uppercase font-semibold text-slate-400"><tr><th class="px-4 py-3">Order</th><th class="px-4 py-3">User</th><th class="px-4 py-3">Package</th><th class="px-4 py-3">Provider</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Coins</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Created</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                @forelse($orders as $order)
                @php
                    $statusClass = $order->status === 'paid' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : ($order->status === 'pending' ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400' : ($order->status === 'failed' ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-400' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800'));
                    $pkgCode = $order->type === 'coins' ? ($coinCodes[$order->package_id] ?? '') : ($membershipCodes[$order->package_id] ?? '');
                @endphp
                <tr class="hover:bg-slate-50/70 dark:hover:bg-zinc-800/30">
                    <td class="px-4 py-3 font-mono text-[11px]"><a href="{{ url('/payments/orders/' . $order->id) }}" class="text-indigo-600 hover:underline">{{ $order->id }}</a></td>
                    <td class="px-4 py-3"><div class="font-semibold">{{ $order->user?->name ?? 'Deleted User' }}</div><div class="text-[10px] font-mono text-slate-400">{{ $order->user?->uid }}</div></td>
                    <td class="px-4 py-3"><div class="font-semibold max-w-[160px] truncate">{{ $order->package_name ?: ucfirst($order->type) }}</div><div class="text-[10px] font-mono text-slate-400">{{ $pkgCode }}</div></td>
                    <td class="px-4 py-3 capitalize">{{ $order->gateway ?: '—' }}</td>
                    <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $statusClass }}">{{ $order->status }}</span></td>
                    <td class="px-4 py-3">{{ num($order->coins) }}</td>
                    <td class="px-4 py-3 font-semibold whitespace-nowrap">{{ number_format((float) $order->amount, 2) }} {{ $order->currency }}</td>
                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $order->created_at?->format('Y-m-d H:i') }}</td>
                    <td class="px-4 py-3 text-right"><div class="inline-flex items-center gap-1">
                        @if($order->status === 'paid')<a href="{{ url('/payments/orders/' . $order->id . '/invoice') }}" target="_blank" class="px-2 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-800 text-[11px] font-semibold">Invoice</a>@endif
                        <a href="{{ url('/payments/orders/' . $order->id) }}" class="px-2 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-800 text-[11px] font-semibold">View</a>
                        <form method="POST" action="{{ url('/payments/orders/' . $order->id) }}" class="inline" onsubmit="return confirm('Delete this order?')">@csrf @method('DELETE')<button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600" title="Delete"><i data-lucide="trash-2" class="w-4 h-4"></i></button></form>
                    </div></td>
                </tr>
                @empty
                <tr><td colspan="9" class="px-4 py-10 text-center text-slate-400">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if($orders->hasPages())<div class="p-4 border-t border-slate-200 dark:border-zinc-800">{{ $orders->links() }}</div>@endif
    </div>
</div>
@endsection
