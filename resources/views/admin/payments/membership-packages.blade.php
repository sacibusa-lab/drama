@extends('layouts.admin')
@section('title', 'Membership Packages - ' . $appName)
@section('content')
@php
    $pkgData = $packages->map(fn ($p) => [
        'id' => $p->id, 'code' => $p->code, 'name' => $p->name, 'days' => $p->days, 'description' => $p->description,
        'amount' => $p->amount, 'promo_amount' => $p->promo_amount, 'currency' => $p->currency,
        'promo_starts_at' => optional($p->promo_starts_at)->format('Y-m-d\TH:i'),
        'promo_ends_at' => optional($p->promo_ends_at)->format('Y-m-d\TH:i'), 'is_active' => (bool) $p->is_active,
    ])->values();
@endphp
<div x-data="{ editOpen: false, pkg: {}, editAction: '', openEdit(id) { const p = @js($pkgData).find(x => x.id === id); if (!p) return; this.pkg = { ...p }; this.editAction = '{{ url('/payments/membership-packages') }}/' + id; this.editOpen = true; } }" class="max-w-6xl mx-auto space-y-6 pb-16">
    <div><div class="text-[11px] text-slate-400 font-medium mb-1">Home / Membership Packages</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Membership Packages</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Duration is stored in days. Prices are stored in major units as configured in your app logic.</p><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Promo price is charged as-is on web payment gateways. Google Play and the App Store always charge the price set in the store, so for a VIP sale in the app also schedule the same discount for the same dates in Play Console / App Store Connect (see the documentation, "Limited-time offers").</p></div>

    <form method="POST" action="{{ url('/payments/membership-packages') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">@csrf
        <h2 class="text-sm font-bold">Create Package</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Code</label><input name="code" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Name</label><input name="name" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Days</label><input type="number" name="duration_days" min="1" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Description</label><input name="description" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Amount</label><input type="number" step="0.01" name="price_amount" min="0" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Promo Amount</label><input type="number" step="0.01" name="promo_price_amount" min="0" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Currency</label><select name="price_currency" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach($currencies as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Promo Starts</label><input type="datetime-local" name="promo_starts_at" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Promo Ends</label><input type="datetime-local" name="promo_ends_at" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
        </div>
        <div class="flex items-center justify-between"><label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="is_active" value="1" checked class="rounded">Active</label><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Create</button></div>
    </form>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-zinc-800"><h2 class="text-sm font-bold">Packages List</h2></div>
        <div class="overflow-x-auto"><table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] uppercase font-semibold text-slate-400"><tr><th class="px-4 py-3">Code</th><th class="px-4 py-3">Name</th><th class="px-4 py-3">Days</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Promo</th><th class="px-4 py-3">Currency</th><th class="px-4 py-3">Active</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                @foreach($packages as $p)
                <tr>
                    <td class="px-4 py-3 font-mono">{{ $p->code }}</td>
                    <td class="px-4 py-3 font-semibold">{{ $p->name }}</td>
                    <td class="px-4 py-3">{{ $p->days }}</td>
                    <td class="px-4 py-3 font-semibold">{{ $p->amount }}</td>
                    <td class="px-4 py-3">@if($p->promo_amount !== null && $p->promo_amount !== '')<div class="font-semibold">{{ $p->promo_amount }} {{ $p->currency }}</div>@if($p->promo_starts_at || $p->promo_ends_at)<div class="text-[10px] text-slate-400">{{ $p->promo_starts_at?->format('Y-m-d H:i') ?? '—' }} → {{ $p->promo_ends_at?->format('Y-m-d H:i') ?? '—' }}</div>@endif @else — @endif</td>
                    <td class="px-4 py-3">{{ $p->currency }}</td>
                    <td class="px-4 py-3">{{ $p->is_active ? 'Yes' : 'No' }}</td>
                    <td class="px-4 py-3 text-right"><button type="button" @click="openEdit({{ $p->id }})" class="px-2.5 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-[11px] font-semibold">Edit</button></td>
                </tr>
                @endforeach
            </tbody>
        </table></div>
    </div>

    <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto" @keydown.escape.window="editOpen = false">
        <div class="relative w-full max-w-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4 my-8" @click.outside="editOpen = false">
            <div class="flex items-center justify-between"><h3 class="text-base font-bold">Edit Membership Package</h3><button type="button" @click="editOpen = false" class="text-slate-400"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" :action="editAction" class="space-y-4">@csrf @method('PUT')
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Code</label><input name="code" x-model="pkg.code" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Name</label><input name="name" x-model="pkg.name" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Days</label><input type="number" name="duration_days" x-model.number="pkg.days" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Description</label><input name="description" x-model="pkg.description" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Amount</label><input type="number" step="0.01" name="price_amount" x-model="pkg.amount" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Promo Amount</label><input type="number" step="0.01" name="promo_price_amount" x-model="pkg.promo_amount" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Currency</label><select name="price_currency" x-model="pkg.currency" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach($currencies as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Promo Starts</label><input type="datetime-local" name="promo_starts_at" x-model="pkg.promo_starts_at" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Promo Ends</label><input type="datetime-local" name="promo_ends_at" x-model="pkg.promo_ends_at" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="is_active" value="1" x-model="pkg.is_active" class="rounded">Active</label>
                <div class="flex items-center justify-between pt-2"><button type="button" @click="if (confirm('Delete this package?')) { document.getElementById('deleteMemPkg').action = editAction; document.getElementById('deleteMemPkg').submit(); }" class="px-3 py-2 rounded-md text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 text-sm font-medium">Delete</button><div class="flex gap-2"><button type="button" @click="editOpen = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save</button></div></div>
            </form>
        </div>
    </div>
    <form id="deleteMemPkg" method="POST" class="hidden">@csrf @method('DELETE')</form>
</div>
@endsection
