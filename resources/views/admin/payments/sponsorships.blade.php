@extends('layouts.admin')
@section('title', 'Sponsorships - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <span class="text-slate-900 dark:text-zinc-100 font-semibold">Sponsorships</span>
</nav>

<div class="space-y-6 max-w-6xl">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50">Sponsorships</h1>
        <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Sell banner slots directly: the rate card runs on <a href="{{ url('/advertise') }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 font-semibold hover:underline">/advertise</a> and bookings are paid through your payment gateway.</p>
    </div>

    <div class="bg-white dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden">
        <div class="px-6 pt-6 pb-3 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-zinc-100">Bookings</h2>
            <span class="text-xs text-slate-500 dark:text-zinc-400">{{ $bookings->count() }} total</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-[11px] uppercase tracking-wide text-slate-500 dark:text-zinc-400 border-y border-slate-200 dark:border-zinc-800">
                    <tr>
                        <th class="px-6 py-2.5">#</th>
                        <th class="px-3 py-2.5">Advertiser</th>
                        <th class="px-3 py-2.5">Package</th>
                        <th class="px-3 py-2.5">Amount</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-3 py-2.5">Period</th>
                        <th class="px-6 py-2.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/70">
                    @forelse($bookings as $booking)
                    <tr>
                        <td class="px-6 py-3 text-slate-500 dark:text-zinc-400">#{{ $booking->id }}</td>
                        <td class="px-3 py-3">
                            <div class="font-medium text-slate-900 dark:text-zinc-100">{{ $booking->name }}</div>
                            <div class="text-xs text-slate-500 dark:text-zinc-400">{{ $booking->email }}@if($booking->company) · {{ $booking->company }}@endif</div>
                        </td>
                        <td class="px-3 py-3">
                            <div class="text-slate-900 dark:text-zinc-100">{{ $booking->package_name }}</div>
                            <div class="text-xs text-slate-500 dark:text-zinc-400">{{ $booking->placement }}</div>
                            @if($booking->note)<div class="text-xs text-slate-500 dark:text-zinc-400 mt-1 max-w-xs">{{ \Illuminate\Support\Str::limit($booking->note, 90) }}</div>@endif
                        </td>
                        <td class="px-3 py-3 font-semibold tabular-nums text-slate-900 dark:text-zinc-100">{{ money($booking->amount, $booking->currency) }}</td>
                        <td class="px-3 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium border
                                @if($booking->status === 'paid') bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-400 dark:border-emerald-900
                                @elseif($booking->status === 'canceled') bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-400 dark:border-rose-900
                                @else bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-400 dark:border-amber-900 @endif">
                                {{ ucfirst($booking->status) }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-xs text-slate-500 dark:text-zinc-400">
                            @if($booking->starts_at)
                                {{ $booking->starts_at->format('d M Y') }} – {{ $booking->ends_at?->format('d M Y') }}
                            @else
                                {{ $booking->days }} {{ $booking->days === 1 ? 'day' : 'days' }}
                            @endif
                        </td>
                        <td class="px-6 py-3">
                            <form method="POST" action="{{ url('/payments/sponsorships/' . $booking->id) }}" class="flex items-center justify-end gap-2">
                                @csrf
                                <input type="hidden" name="_method" value="PUT">
                                <select name="status" class="text-xs rounded-lg border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-2 py-1">
                                    @foreach(['pending', 'paid', 'canceled'] as $status)
                                    <option value="{{ $status }}" @selected($booking->status === $status)>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">Save</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-slate-500 dark:text-zinc-400">No bookings yet. Share the <a href="{{ url('/advertise') }}" class="text-indigo-600 dark:text-indigo-400 font-semibold">/advertise</a> page with advertisers.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <form method="POST" action="{{ url('/payments/sponsorships/settings') }}" class="bg-white dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden">
        @csrf
        <input type="hidden" name="_method" value="PUT">
        <div class="px-6 pt-6 pb-3 space-y-1">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-zinc-100">Rate card</h2>
            <p class="text-xs text-slate-500 dark:text-zinc-400">Shown on the advertise page. Add a new row to create a package; clear the name to remove one.</p>
        </div>
        <div class="px-6 pb-4">
            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Page intro</label>
            <textarea name="sponsor_page_intro" rows="2" maxlength="500" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm">{{ $intro }}</textarea>
        </div>
        <div class="px-6 pb-4 space-y-3">
            @php $rows = array_values($packages); $rows[] = ['key' => '', 'name' => '', 'placement' => '', 'price' => '', 'days' => 30, 'note' => '']; @endphp
            @foreach($rows as $i => $pkg)
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end pb-3 border-b border-slate-100 dark:border-zinc-800 last:border-0">
                <input type="hidden" name="packages[{{ $i }}][key]" value="{{ $pkg['key'] }}">
                <div class="md:col-span-3">
                    <label class="block text-[10px] font-semibold uppercase text-slate-500 dark:text-zinc-400 mb-1">Name</label>
                    <input type="text" name="packages[{{ $i }}][name]" value="{{ $pkg['name'] }}" maxlength="120" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-lg text-xs">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[10px] font-semibold uppercase text-slate-500 dark:text-zinc-400 mb-1">Placement</label>
                    <input type="text" name="packages[{{ $i }}][placement]" value="{{ $pkg['placement'] }}" maxlength="160" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-lg text-xs">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-semibold uppercase text-slate-500 dark:text-zinc-400 mb-1">Price</label>
                    <input type="number" step="0.01" min="0" name="packages[{{ $i }}][price]" value="{{ $pkg['price'] }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-lg text-xs">
                </div>
                <div class="md:col-span-1">
                    <label class="block text-[10px] font-semibold uppercase text-slate-500 dark:text-zinc-400 mb-1">Days</label>
                    <input type="number" min="1" name="packages[{{ $i }}][days]" value="{{ $pkg['days'] }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-lg text-xs">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[10px] font-semibold uppercase text-slate-500 dark:text-zinc-400 mb-1">{{ $i === count($rows) - 1 ? 'Note (new package)' : 'Note' }}</label>
                    <input type="text" name="packages[{{ $i }}][note]" value="{{ $pkg['note'] }}" maxlength="300" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-lg text-xs">
                </div>
            </div>
            @endforeach
        </div>
        <div class="px-6 py-4 border-t border-slate-200 dark:border-zinc-800 flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4">
                <i data-lucide="check" class="w-4 h-4"></i><span>Save rate card</span>
            </button>
        </div>
    </form>
</div>
@endsection
