@extends('layouts.admin')
@section('title', 'Membership Packages - ' . $appName)
@section('content')
@php
    $currencyGroups = [
        'Global Currencies' => array_slice(\App\Http\Controllers\Admin\PaymentController::CURRENCIES, 0, 16, true),
        'Arab Currencies' => array_slice(\App\Http\Controllers\Admin\PaymentController::CURRENCIES, 16, null, true),
    ];
    $plain = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $now = now();
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
        <span class="sm:hidden">Membership P…</span>
        <span class="hidden sm:inline">Membership Packages</span>
    </span>
</nav>

<div class="space-y-6 max-w-6xl">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Membership Packages</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Duration is stored in days. Prices are stored in major units as configured in your app logic.</p>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1"><b>Promo price</b> is charged as-is on web payment gateways. Google Play and the App Store always charge the price set in the store, so for a VIP sale in the app also schedule the same discount for the same dates in Play Console / App Store Connect (see the documentation, "Limited-time offers").</p>
        </div>
    </div>

    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Create Package</h3>
            </div>
        </div>
        <div class="p-6">
            <form method="POST" action="{{ url('/payments/membership-packages') }}" class="grid grid-cols-1 md:grid-cols-8 gap-4 items-end">
                @csrf
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Code</label>
                    <input name="code" type="text" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="vip_90_days" required>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Name</label>
                    <input name="name" type="text" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="VIP 3 Months" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Days</label>
                    <input name="duration_days" type="number" min="1" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="90" required>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Description</label>
                    <input name="description" type="text" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="No ads, VIP badge...">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Amount</label>
                    <input name="price_amount" type="number" min="1" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="59" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Promo Amount</label>
                    <input name="promo_price_amount" type="number" min="1" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="5">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Currency</label>
                    <select name="price_currency" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                        @foreach($currencyGroups as $group => $currencies)
                            <optgroup label="{{ $group }}">
                                @foreach($currencies as $curCode => $curLabel)
                                    <option value="{{ $curCode }}" {{ $curCode === setting('store_currency', 'NGN') ? 'selected' : '' }}> {{ $curLabel }} </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Promo Starts</label>
                    <input name="promo_starts_at" type="datetime-local" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Promo Ends</label>
                    <input name="promo_ends_at" type="datetime-local" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50">
                </div>
                <div class="flex items-center gap-3 md:col-span-8">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 dark:border-zinc-800 text-indigo-600 focus:ring-indigo-500 w-4 h-4" checked>
                        <span class="text-xs font-semibold text-slate-700 dark:text-zinc-300">Active</span>
                    </label>
                    <div class="ml-auto">
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs text-xs">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>Create</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Packages List</h3>
            </div>
        </div>
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-zinc-500">
                        <tr>
                            <th class="py-3 px-3">Code</th>
                            <th class="py-3 px-3">Name</th>
                            <th class="py-3 px-3">Days</th>
                            <th class="py-3 px-3">Amount</th>
                            <th class="py-3 px-3">Promo</th>
                            <th class="py-3 px-3">Currency</th>
                            <th class="py-3 px-3">Active</th>
                            <th class="py-3 px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    @forelse($packages as $p)
                        <tbody x-data="{ open: false }" class="divide-y divide-slate-200 dark:divide-zinc-800">
                            <tr>
                                <td class="py-3 px-3 font-mono text-slate-700 dark:text-zinc-300">{{ $p->code }}</td>
                                <td class="py-3 px-3 font-semibold text-slate-900 dark:text-zinc-100">{{ $p->name }}</td>
                                <td class="py-3 px-3 text-slate-700 dark:text-zinc-300">{{ $p->days }}</td>
                                <td class="py-3 px-3 text-slate-700 dark:text-zinc-300 font-mono">{{ num($p->amount) }}</td>
                                <td class="py-3 px-3 text-slate-700 dark:text-zinc-300 font-mono">
                                    @if($p->promo_amount !== null && $p->promo_amount !== '')
                                        @php
                                            $promoLive = (!$p->promo_starts_at || $p->promo_starts_at->lte($now))
                                                && (!$p->promo_ends_at || $p->promo_ends_at->gte($now));
                                        @endphp
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-1.5 font-bold">
                                                <span>{{ num($p->promo_amount) }} {{ $p->currency }}</span>
                                                @if($promoLive)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400">Active now</span>
                                                @else
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400">Scheduled/Ended</span>
                                                @endif
                                            </div>
                                            @if($p->promo_starts_at || $p->promo_ends_at)
                                                <div class="text-[10px] text-slate-500 dark:text-zinc-500">{{ $p->promo_starts_at?->format('Y-m-d H:i') ?? '—' }} → {{ $p->promo_ends_at?->format('Y-m-d H:i') ?? '—' }}</div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400 dark:text-zinc-600">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-slate-700 dark:text-zinc-300 font-mono">{{ $p->currency }}</td>
                                <td class="py-3 px-3">
                                    @if($p->is_active)
                                        <span class="inline-flex items-center px-2 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60 text-[11px] font-bold">Yes</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800/60 text-[11px] font-bold">No</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <button type="button" @click="open = !open" class="px-3 py-1.5 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 text-[11px] font-semibold">Edit</button>
                                </td>
                            </tr>
                            <tr x-show="open" x-cloak>
                                <td colspan="8" class="px-3 pb-5">
                                    <form method="POST" action="{{ url('/payments/membership-packages/' . $p->id) }}" class="mt-3 grid grid-cols-1 md:grid-cols-8 gap-3 items-end">
                                        @csrf
                                        @method('PUT')
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-500 mb-1">Code</label>
                                            <input name="code" type="text" value="{{ $p->code }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-500 mb-1">Name</label>
                                            <input name="name" type="text" value="{{ $p->name }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-500 mb-1">Days</label>
                                            <input name="duration_days" type="number" min="1" value="{{ $p->days }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-500 mb-1">Description</label>
                                            <input name="description" type="text" value="{{ $p->description ?? '' }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-500 mb-1">Amount</label>
                                            <input name="price_amount" type="number" min="1" value="{{ $plain($p->amount) }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-500 mb-1">Promo Amount</label>
                                            <input name="promo_price_amount" type="number" min="1" value="{{ $p->promo_amount !== null ? $plain($p->promo_amount) : '' }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-500 mb-1">Currency</label>
                                            <select name="price_currency" class="w-full px-3 py-2 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                                @foreach($currencyGroups as $group => $currencies)
                                                    <optgroup label="{{ $group }}">
                                                        @foreach($currencies as $curCode => $curLabel)
                                                            <option value="{{ $curCode }}" {{ $curCode === $p->currency ? 'selected' : '' }}> {{ $curLabel }} </option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-500 mb-1">Promo Starts</label>
                                            <input name="promo_starts_at" type="datetime-local" value="{{ $p->promo_starts_at?->format('Y-m-d\TH:i') }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50">
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-zinc-500 mb-1">Promo Ends</label>
                                            <input name="promo_ends_at" type="datetime-local" value="{{ $p->promo_ends_at?->format('Y-m-d\TH:i') }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50">
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <label class="flex items-center gap-2">
                                                <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 dark:border-zinc-800 text-indigo-600 focus:ring-indigo-500 w-4 h-4" {{ $p->is_active ? 'checked' : '' }}>
                                                <span class="text-xs font-semibold text-slate-700 dark:text-zinc-300">Active</span>
                                            </label>
                                        </div>
                                        <div class="flex items-center justify-end">
                                            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs text-xs">
                                                <span>Save</span>
                                            </button>
                                        </div>
                                    </form>
                                    <div class="mt-3 flex justify-end">
                                        <form method="POST" action="{{ url('/payments/membership-packages/' . $p->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-red-600 hover:bg-red-600/90 text-white shadow-xs dark:bg-red-700 dark:hover:bg-red-700/90 text-xs" onclick="return confirm('Delete this package?')">
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    @empty
                        <tbody class="divide-y divide-slate-200 dark:divide-zinc-800">
                            <tr>
                                <td colspan="8" class="py-6 text-center text-xs text-slate-500 dark:text-slate-400">No membership packages yet.</td>
                            </tr>
                        </tbody>
                    @endforelse
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
