@extends('layouts.admin')
@section('title', 'Payment Orders - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
        <span class="sm:hidden">Payment Orders</span>
        <span class="hidden sm:inline">Payment Orders</span>
    </span>
</nav>

<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Payment Orders</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Monitor payment lifecycle and coin credits.</p>
        </div>
        <form method="GET" class="flex flex-col sm:flex-row gap-2 sm:items-center">
            <input name="search" value="{{ request('search') }}" placeholder="Search order id / reference / user..." class="w-full sm:w-80 px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" />
            <select name="provider" class="px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none">
                <option value="">All Providers</option>
                @foreach(['stripe', 'paypal', 'flutterwave', 'razorpay', 'paystack', 'google_play'] as $provider)
                    <option value="{{ $provider }}" {{ request('provider') === $provider ? 'selected' : '' }}>{{ $provider }}</option>
                @endforeach
            </select>
            <select name="status" class="px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none">
                <option value="">All Status</option>
                @foreach(['pending', 'paid', 'failed', 'canceled'] as $status)
                    <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
            </select>
            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs text-xs">
                <span>Filter</span>
            </button>
        </form>
    </div>

    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Orders</h3>
            </div>
        </div>
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-zinc-500">
                        <tr>
                            <th class="py-3 px-3">Order</th>
                            <th class="py-3 px-3">User</th>
                            <th class="py-3 px-3">Package</th>
                            <th class="py-3 px-3">Provider</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3 text-right">Coins</th>
                            <th class="py-3 px-3 text-right">Amount</th>
                            <th class="py-3 px-3">Created</th>
                            <th class="py-3 px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-zinc-800">
                        @forelse($orders as $order)
                            @php
                                $packageCode = $order->package_id
                                    ? (($order->type === 'coins' ? ($coinCodes[$order->package_id] ?? null) : ($membershipCodes[$order->package_id] ?? null)) ?? '')
                                    : '';
                                $statusClass = $order->status === 'paid'
                                    ? 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/60'
                                    : (in_array($order->status, ['failed', 'canceled'], true)
                                        ? 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-800/60'
                                        : 'bg-slate-50 dark:bg-zinc-950 text-slate-600 dark:text-zinc-500 border-slate-200 dark:border-zinc-800');
                            @endphp
                            <tr>
                                <td class="py-3 px-3 font-mono text-slate-700 dark:text-zinc-300">{{ $order->id }}</td>
                                <td class="py-3 px-3">
                                    <div class="text-slate-900 dark:text-zinc-100 font-semibold">{{ $order->user?->name ?? 'Deleted User' }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-zinc-500 font-mono">{{ $order->user?->uid }}</div>
                                </td>
                                <td class="py-3 px-3 text-slate-700 dark:text-zinc-300">
                                    <div class="font-semibold">{{ $order->package_name }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-zinc-500 font-mono">{{ $packageCode }}</div>
                                </td>
                                <td class="py-3 px-3 text-slate-700 dark:text-zinc-300 font-mono">{{ $order->gateway }}</td>
                                <td class="py-3 px-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-lg border text-[11px] font-bold {{ $statusClass }}">{{ $order->status }}</span>
                                </td>
                                <td class="py-3 px-3 text-right font-bold text-slate-900 dark:text-zinc-100">{{ num($order->coins) }}</td>
                                <td class="py-3 px-3 text-right font-mono text-slate-700 dark:text-zinc-300">{{ number_format((float) $order->amount, 2) }} {{ $order->currency }}</td>
                                <td class="py-3 px-3 text-slate-500 dark:text-zinc-500"> {{ $order->created_at?->format('Y-m-d H:i') }}
                                    @if($order->status === 'paid')
                                        <div class="mt-1">
                                            <a href="{{ url('/wallet/transactions/' . $order->id . '/invoice') }}" target="_blank" class="inline-flex items-center gap-1 px-2 py-1 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 rounded text-[10px] font-bold transition-colors">
                                                <i data-lucide="download" class="w-3 h-3"></i> Invoice
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ url('/payments/orders/' . $order->id) }}" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-slate-200 dark:border-zinc-800 text-[10px] font-bold text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-900 transition-colors" title="View Order">
                                            <i data-lucide="eye" class="w-3 h-3"></i> View
                                        </a>
                                        <a href="{{ url('/payments/orders/' . $order->id) }}#status" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-amber-200 dark:border-amber-900/60 bg-amber-50 dark:bg-amber-950/30 text-[10px] font-bold text-amber-700 dark:text-amber-400 hover:bg-amber-100 dark:hover:bg-amber-950/50 transition-colors" title="Change Status">
                                            <i data-lucide="refresh-cw" class="w-3 h-3"></i> Status
                                        </a>
                                        <form method="POST" action="{{ url('/payments/orders/' . $order->id) }}" onsubmit="return confirm('Delete this order permanently? This cannot be undone.');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-rose-200 dark:border-rose-900/60 text-[10px] font-bold text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors" title="Delete Order">
                                                <i data-lucide="trash-2" class="w-3 h-3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-slate-500 dark:text-zinc-500">No orders found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $orders->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
