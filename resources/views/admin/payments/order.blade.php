@extends('layouts.admin')
@section('title', 'Order #' . $transaction->id . ' - ' . $appName)
@section('content')
@php
    $statusClass = $transaction->status === 'paid'
        ? 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/60'
        : (in_array($transaction->status, ['failed', 'canceled'], true)
            ? 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-800/60'
            : 'bg-slate-50 dark:bg-zinc-950 text-slate-600 dark:text-zinc-500 border-slate-200 dark:border-zinc-800');
    $user = $transaction->user;
    $isMembership = $transaction->type === 'membership';
    $packageDays = (int) ($transaction->payload['days'] ?? 0);
    if ($isMembership && !$packageDays) {
        $packageDays = (int) (\App\Models\MembershipPackage::where('id', $transaction->package_id)->value('days') ?? 0);
    }
    $isVip = $user && $user->vip_expires_at && $user->vip_expires_at->isFuture();
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <a href="{{ url('/payments/orders') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">Payment Orders</a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
        <span class="sm:hidden">{{ \Illuminate\Support\Str::limit('Order #' . $transaction->id, 12, '…') }}</span>
        <span class="hidden sm:inline">Order #{{ $transaction->id }}</span>
    </span>
</nav>

<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="px-3 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50 shrink-0">
                <svg class="w-6 h-6 fill-none stroke-current stroke-2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1 2-1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                    <path d="M8 7h8M8 11h8M8 15h5"/>
                </svg>
            </div>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Payment Order Details</h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 font-mono">ID: {{ $transaction->id }}</p>
            </div>
        </div>
        <div class="flex gap-2 items-center">
            <span class="inline-flex items-center px-3 py-1.5 rounded-xl border text-xs font-bold uppercase tracking-wider {{ $statusClass }}">{{ $transaction->status }}</span>
            <form method="POST" action="{{ url('/payments/orders/' . $transaction->id) }}" onsubmit="return confirm('Delete this order permanently? This cannot be undone." class="inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold transition-colors" title="Delete Order">
                    <i data-lucide="trash-2" class="w-4 h-4"></i> Delete
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50 lg:col-span-2">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Summary</h3>
                </div>
            </div>
            <div class="p-6">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Order ID</dt>
                        <dd class="font-mono text-slate-900 dark:text-zinc-100">{{ $transaction->id }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Provider Ref</dt>
                        <dd class="font-mono text-slate-900 dark:text-zinc-100">{{ $transaction->provider_ref ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Provider / Status</dt>
                        <dd class="text-slate-900 dark:text-zinc-100 font-mono">{{ $transaction->gateway }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Provider Order ID</dt>
                        <dd class="font-mono text-slate-900 dark:text-zinc-100">{{ $transaction->provider_order_id ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Provider Payment ID</dt>
                        <dd class="font-mono text-slate-900 dark:text-zinc-100">{{ $transaction->provider_payment_id ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Amount</dt>
                        <dd class="font-bold text-slate-900 dark:text-zinc-100">{{ number_format((float) $transaction->amount, 2) }} {{ $transaction->currency }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Coins</dt>
                        <dd class="text-slate-900 dark:text-zinc-100 font-bold">{{ num($transaction->coins) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Status</dt>
                        <dd>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg border text-[11px] font-bold {{ $statusClass }}">{{ $transaction->status }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Created At</dt>
                        <dd class="text-slate-900 dark:text-zinc-100">{{ $transaction->created_at?->format('Y-m-d H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Paid At</dt>
                        <dd class="text-slate-900 dark:text-zinc-100">{{ $transaction->paid_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Package &amp; User</h3>
                </div>
            </div>
            <div class="p-6">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Package</dt>
                        <dd class="mt-1">
                            <div class="font-bold text-slate-900 dark:text-zinc-100">{{ $isMembership ? '👑' : '🪙' }} {{ $transaction->package_name }}</div>
                            <div class="text-[11px] font-mono text-slate-500 dark:text-zinc-500">{{ $isMembership ? 'Membership · ' . $packageDays . ' days' : 'Coins Package' }}</div>
                        </dd>
                    </div>
                    <div class="pt-3 border-t border-slate-200 dark:border-zinc-800">
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">User</dt>
                        <dd class="mt-1">
                            @if($user)
                                <a href="{{ url('/users/' . $user->id . '/edit') }}" class="font-semibold text-slate-900 dark:text-zinc-100 hover:underline">{{ $user->name }}</a>
                                <div class="text-[11px] font-mono text-slate-500 dark:text-zinc-500">Code: {{ $user->uid }}</div>
                                <div class="text-[11px] font-mono text-slate-500 dark:text-zinc-500">Email: {{ mask_email($user->email) }}</div>
                                @if($isVip)
                                    <div class="mt-1 inline-flex items-center px-2 py-0.5 rounded-lg bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/60 text-[10px] font-bold"> 👑 VIP until {{ $user->vip_expires_at->format('Y-m-d') }} </div>
                                @endif
                            @else
                                <span class="text-slate-500 dark:text-zinc-400">Deleted user</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Update Status (Manual)</h3>
            </div>
        </div>
        <div class="p-6">
            <form method="POST" action="{{ url('/payments/orders/' . $transaction->id) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-2">New Status</label>
                        <select name="status" required class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none">
                            @foreach(['pending', 'paid', 'failed', 'canceled'] as $status)
                                <option value="{{ $status }}" {{ $transaction->status === $status ? 'selected' : '' }}>{{ strtoupper($status) }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-zinc-500"> ⚠️ Choosing <b>PAID</b> will automatically credit coins / activate VIP membership for this user (same behavior as successful payment webhook). </p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-2">Admin Note (optional)</label>
                        <input type="text" name="note" maxlength="1000" placeholder="e.g. Fixed missing webhook from provider..." class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none" />
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Update Order Status</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Raw Payloads (Debug)</h3>
            </div>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 gap-5 text-[11px]">
                <div>
                    <h4 class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-500 mb-1.5">Provider Payload</h4>
                    <pre class="w-full p-4 rounded-xl bg-zinc-950 text-zinc-300 overflow-auto max-h-[420px] leading-relaxed">{{ json_encode($transaction->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
