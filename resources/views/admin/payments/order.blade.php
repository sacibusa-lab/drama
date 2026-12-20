@extends('layouts.admin')
@section('title', 'Order #' . $transaction->id . ' - ' . $appName)
@section('content')
@php
    $payload = is_array($transaction->payload) ? $transaction->payload : (json_decode((string) $transaction->payload, true) ?: []);
    $pkgCode = '';
    if ($transaction->type === 'coins') $pkgCode = \App\Models\CoinPackage::find($transaction->package_id)?->code ?? '';
    else $pkgCode = \App\Models\MembershipPackage::find($transaction->package_id)?->code ?? '';
    $statusClass = $transaction->status === 'paid' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : ($transaction->status === 'pending' ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400' : ($transaction->status === 'failed' ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-400' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800'));
@endphp
<div class="max-w-5xl mx-auto space-y-6 pb-16">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] text-slate-400 font-medium mb-1">Home / <a href="{{ url('/payments/orders') }}" class="hover:text-indigo-600">Payment Orders</a> / Order #{{ \Illuminate\Support\Str::limit($transaction->id, 6, '…') }}</div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Order #{{ $transaction->id }}</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Payment Order Details</p>
            <div class="flex items-center gap-2 mt-2"><span class="text-[11px] font-mono text-slate-400">ID: {{ $transaction->id }}</span><span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $statusClass }}">{{ $transaction->status }}</span></div>
        </div>
        <form method="POST" action="{{ url('/payments/orders/' . $transaction->id) }}" onsubmit="return confirm('Delete this order?')">@csrf @method('DELETE')<button type="submit" class="rounded-md bg-rose-600 hover:bg-rose-500 text-white text-sm font-medium h-9 px-4">Delete</button></form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold">Summary</h2>
                <div class="divide-y divide-slate-100 dark:divide-zinc-800 text-xs">
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Order ID</span><span class="font-mono font-semibold">{{ $transaction->id }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Provider Ref</span><span class="font-mono font-semibold break-all text-right">{{ $transaction->provider_ref ?: '—' }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Provider / Status</span><span class="font-semibold capitalize">{{ $transaction->gateway ?: '—' }} / {{ $transaction->status }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Provider Order ID</span><span class="font-mono font-semibold break-all text-right">{{ $transaction->provider_order_id ?: '—' }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Provider Payment ID</span><span class="font-mono font-semibold break-all text-right">{{ $transaction->provider_payment_id ?: '—' }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Amount</span><span class="font-semibold">{{ number_format((float) $transaction->amount, 2) }} {{ $transaction->currency }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Coins</span><span class="font-semibold">{{ num($transaction->coins) }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Status</span><span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $statusClass }}">{{ $transaction->status }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Created At</span><span class="font-semibold">{{ $transaction->created_at?->format('Y-m-d H:i') }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Paid At</span><span class="font-semibold">{{ $transaction->paid_at?->format('Y-m-d H:i') ?? '—' }}</span></div>
                </div>
            </div>

            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold">Package &amp; User</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-3.5">
                        <div class="text-[10px] uppercase font-semibold text-slate-400 mb-1">Package</div>
                        <div class="font-semibold">{{ $transaction->type === 'coins' ? '🪙 ' : '👑 ' }}{{ $transaction->package_name ?: ucfirst($transaction->type) }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $transaction->type === 'coins' ? 'Coins Package' : 'Membership Package' }}</div>
                        @if($pkgCode)<div class="text-[10px] font-mono text-slate-400 mt-1">{{ $pkgCode }}</div>@endif
                    </div>
                    <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-3.5">
                        <div class="text-[10px] uppercase font-semibold text-slate-400 mb-1">User</div>
                        <div class="font-semibold">{{ $transaction->user?->name ?? 'Deleted User' }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Code: {{ $transaction->user?->uid }}</div>
                        <div class="text-[11px] text-slate-500">Email: {{ $transaction->user?->maskedEmail() ?? '—' }}</div>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold">Raw Payloads (Debug)</h2>
                <div><div class="text-[10px] uppercase font-semibold text-slate-400 mb-1.5">Provider Payload</div><pre class="rounded-xl bg-slate-950 text-slate-100 p-4 text-[11px] font-mono overflow-x-auto max-h-72">{{ json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}' }}</pre></div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-4">
                <div><h2 class="text-sm font-bold">Update Status (Manual)</h2></div>
                <form method="POST" action="{{ url('/payments/orders/' . $transaction->id) }}" class="space-y-3">@csrf @method('PUT')
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">New Status</label><select name="status" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="pending" @selected($transaction->status === 'pending')>PENDING</option><option value="paid" @selected($transaction->status === 'paid')>PAID</option><option value="failed" @selected($transaction->status === 'failed')>FAILED</option><option value="canceled" @selected($transaction->status === 'canceled')>CANCELED</option></select></div>
                    <p class="text-[11px] text-amber-600 dark:text-amber-400">⚠️ Choosing PAID will automatically credit coins / activate VIP membership for this user (same behavior as successful payment webhook).</p>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Admin Note (optional)</label><input type="text" name="note" value="{{ $transaction->admin_note }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <button type="submit" class="w-full rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4">Update Order Status</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
