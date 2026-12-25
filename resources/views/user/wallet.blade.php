@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('head')
<style>
@php echo file_get_contents(resource_path('views/public/partials/wallet-style.css')); @endphp
</style>
@endsection
@section('content')
@php
    $defaultType = $membershipPackages->isNotEmpty() ? 'membership' : 'coins';
    $defaultPkg = $defaultType === 'membership' ? $membershipPackages->first() : $coinPackages->first();
    $defaultAmount = $defaultPkg ? ($defaultType === 'membership' ? $defaultPkg->effectivePrice() : $defaultPkg->price_amount) : 0;
    $defaultId = $defaultPkg?->id;
    $defaultName = $defaultPkg?->name ?? '';
@endphp
<div x-data="{ type: '{{ $defaultType }}', id: {{ $defaultId ?? 'null' }}, name: @js($defaultName), amount: {{ (float) $defaultAmount }}, gateway: @js($gateways[0] ?? ''), pick(type, id, name, amount) { this.type = type; this.id = id; this.name = name; this.amount = Number(amount); }, is(type, id) { return this.type === type && this.id === id; }, money(v) { return @js(currency_symbol(setting('store_currency', 'NGN'))) + Number(v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); } }" class="site-container pt-8 sm:pt-10 pb-16">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl lg:text-[clamp(28px,1.9vw,40px)] font-bold tracking-tight text-white">Top Up</h1>
            <p class="mt-1 text-sm text-zinc-500">Coins and VIP memberships will be used to unlock paid episodes and series.</p>
        </div>
        <div class="dr-glass flex items-center gap-4 rounded-full px-5 py-2.5 text-sm">
            <span class="flex items-center gap-2 text-zinc-400">Coins: <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-black text-amber-950" style="background: linear-gradient(180deg,#fde047,#f59e0b);">¢</span><b class="text-base text-white">{{ num($user->coins) }}</b></span>
            @if($user->isVip())
            <span class="h-4 w-px bg-white/15"></span>
            <span class="flex items-center gap-1.5 font-semibold text-amber-300"><i data-lucide="crown" class="h-4 w-4"></i>Vip 7 day <span class="font-normal text-zinc-500">· {{ $user->vip_expires_at?->format('M d, Y') }}</span></span>
            @endif
        </div>
    </div>

    <section class="mt-10">
        <h2 class="text-lg sm:text-xl lg:text-[clamp(20px,1.25vw,26px)] font-bold text-white">VIP — Unlock all series</h2>
        <p class="mt-1 text-sm text-zinc-500">Auto renew · Cancel anytime</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3 min-[1800px]:grid-cols-4">
            @foreach($membershipPackages as $pkg)
            @php
                $price = $pkg->effectivePrice();
                $period = $pkg->days == 7 ? '/ week' : ($pkg->days == 30 ? '/ month' : '/ ' . $pkg->days . ' Days');
            @endphp
            <button type="button" @click="pick('membership', {{ $pkg->id }}, @js($pkg->name), {{ (float) $price }})" class="vip-card group relative overflow-hidden rounded-2xl text-start transition duration-200 hover:-translate-y-0.5" :class="is('membership', {{ $pkg->id }}) ? 'is-picked' : ''">
                @if($loop->first && $user->isVip())<span class="absolute end-0 top-0 rounded-es-xl bg-zinc-900 px-2.5 py-1 text-[11px] font-bold text-amber-300">Current plan</span>@endif
                <svg class="pointer-events-none absolute end-6 top-6 h-20 w-24 text-[#c98a3a] opacity-[.13]" viewBox="0 0 100 80" fill="currentColor" aria-hidden="true"><path d="M2 8h22l26 44L76 8h22L58 76H42z"/></svg>
                <div class="relative px-5 pt-5 pb-4">
                    <p class="text-[15px] font-semibold text-[#5a3a12]">{{ $pkg->name }}</p>
                    <p class="mt-1 flex flex-wrap items-baseline gap-x-2"><span class="text-[28px] font-extrabold leading-tight tracking-tight text-[#3b2208]">{{ money($price, $pkg->currency) }}</span><span class="text-sm text-[#8a6a42]">{{ $period }}</span></p>
                    <p class="mt-1 text-[13px] text-[#7a5a32] line-clamp-2">{{ $pkg->description ?: 'Auto renew. Cancel anytime.' }}</p>
                </div>
                <div class="relative flex items-center gap-5 bg-[#f3cf97]/70 px-5 py-2.5 text-[12.5px] font-medium text-[#5a3a12]"><span class="flex items-center gap-1.5"><i data-lucide="infinity" class="h-4 w-4"></i>All series unlocked</span><span class="flex items-center gap-1.5"><i data-lucide="crown" class="h-4 w-4"></i>VIP</span></div>
                <span class="vip-check absolute bottom-3 end-3 hidden h-6 w-6 items-center justify-center rounded-full bg-[#3b2208] text-white"><i data-lucide="check" class="h-3.5 w-3.5"></i></span>
            </button>
            @endforeach
        </div>
    </section>

    <section class="mt-10">
        <h2 class="text-lg sm:text-xl lg:text-[clamp(20px,1.25vw,26px)] font-bold text-white">Top Up Coins</h2>
        <div class="mt-4 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 min-[1800px]:grid-cols-8 gap-3 sm:gap-4">
            @foreach($coinPackages as $pkg)
            <button type="button" @click="pick('coins', {{ $pkg->id }}, @js($pkg->name), {{ (float) $pkg->price_amount }})" class="coin-card group relative flex flex-col overflow-hidden rounded-2xl text-center transition duration-200 hover:-translate-y-0.5" :class="is('coins', {{ $pkg->id }}) ? 'is-picked' : ''">
                <div class="flex flex-1 flex-col items-center justify-center gap-2 px-3 pt-5 pb-4">
                    <svg viewBox="0 0 64 56" class="h-12 w-14 drop-shadow-[0_6px_10px_rgba(245,158,11,.35)]" aria-hidden="true"><defs><linearGradient id="cg{{ $pkg->id }}" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#fff1a8"/><stop offset=".55" stop-color="#fbbf24"/><stop offset="1" stop-color="#d97706"/></linearGradient></defs><path d="M8 40v6c0 3.9 10.7 7 24 7s24-3.1 24-7v-6z" fill="#b45309"/><ellipse cx="32" cy="40" rx="24" ry="7" fill="url(#cg{{ $pkg->id }})"/><ellipse cx="32" cy="40" rx="16" ry="4.2" fill="none" stroke="#b45309" stroke-opacity=".45" stroke-width="1.4"/></svg>
                    <p class="text-[17px] font-bold text-white">{{ num($pkg->coins) }}</p>
                </div>
                <div class="coin-price py-2.5 text-[15px] font-semibold text-zinc-200">{{ money($pkg->price_amount, $pkg->price_currency) }}</div>
            </button>
            @endforeach
        </div>
    </section>

    <section class="mt-12">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4">
            <h2 class="text-lg sm:text-xl lg:text-[clamp(20px,1.25vw,26px)] font-bold text-white">Payment Methods</h2>
            <p class="flex items-center gap-1.5 text-[13px] text-zinc-500"><svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10.5" width="14" height="9.5" rx="2.2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg>Taxes may apply according to local laws.</p>
        </div>
        <form action="{{ url('/wallet/checkout') }}" method="POST" class="mt-4">
            @csrf
            <input type="hidden" name="item_type" :value="type">
            <input type="hidden" name="item_id" :value="id">
            <input type="hidden" name="gateway" :value="gateway">
            @if(empty($gateways))
            <div class="rounded-2xl border border-zinc-800 bg-zinc-900/40 px-4 py-5 text-sm text-zinc-400">No payment methods are currently available. Please try again later.</div>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 min-[1800px]:grid-cols-6 gap-2.5 sm:gap-3" role="radiogroup">
                @foreach($gateways as $gw)
                @php $label = ['paystack'=>'Paystack','stripe'=>'Stripe','paypal'=>'PayPal','flutterwave'=>'Flutterwave','razorpay'=>'Razorpay'][$gw] ?? ucfirst($gw); $sub = ['paystack'=>'Card · Bank · USSD','stripe'=>'Credit Card'][$gw] ?? ''; @endphp
                <button type="button" role="radio" @click="gateway = '{{ $gw }}'" :aria-checked="gateway === '{{ $gw }}'" class="pay-tile flex h-16 items-center gap-3 rounded-2xl px-3 text-start transition" :class="gateway === '{{ $gw }}' ? 'is-picked' : ''">
                    <img src="{{ asset('img/payments/' . $gw . (($gw === 'paystack') ? '.svg' : '.png')) }}" alt="" class="h-9 w-9 shrink-0 rounded-xl bg-white object-contain p-1.5">
                    <span class="min-w-0 flex-1 leading-tight"><span class="block truncate text-[15px] font-semibold text-white">{{ $label }}</span>@if($sub)<span class="block truncate text-[12px] text-zinc-500">{{ $sub }}</span>@endif</span>
                    <span class="pay-radio" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                </button>
                @endforeach
            </div>
            <div class="checkout-bar sticky bottom-4 z-20 mt-8 flex items-center gap-3 sm:gap-4 rounded-[26px] p-2.5 sm:p-3">
                <span class="checkout-ico h-12 w-12 shrink-0 items-center justify-center rounded-[18px]" style="background: linear-gradient(180deg,#f8c94e,#d9971b);"><svg x-show="type === 'membership'" viewBox="0 0 24 24" class="h-6 w-6 text-white" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8.5 8 12l4-6 4 6 4-3.5-1.5 9.5h-13Z"/><path d="M6 20.5h12"/></svg><svg x-show="type !== 'membership'" x-cloak viewBox="0 0 24 24" class="h-6 w-6 text-white" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><ellipse cx="12" cy="8" rx="7" ry="3.2"/><path d="M5 8v4c0 1.8 3.1 3.2 7 3.2s7-1.4 7-3.2V8"/><path d="M5 12v4c0 1.8 3.1 3.2 7 3.2s7-1.4 7-3.2v-4"/></svg></span>
                <div class="min-w-0 flex-1"><p class="text-[12px] text-zinc-400">You are purchasing</p><p class="truncate text-[15px] sm:text-base font-semibold text-white" x-text="name"></p></div>
                <p class="hidden sm:block shrink-0 text-xl font-bold tracking-tight text-white" x-text="money(amount)"></p>
                <button type="submit" :disabled="!id || !gateway" class="inline-flex h-12 sm:h-14 shrink-0 sm:min-w-[200px] items-center justify-center gap-2 rounded-full px-5 sm:px-8 text-base font-semibold text-white transition hover:brightness-110 active:scale-[.98] disabled:opacity-50" style="background: var(--accent-primary); box-shadow: 0 12px 28px -12px var(--accent-primary);"><span>Pay now</span><span class="sm:hidden" x-text="'· ' + money(amount)"></span><svg viewBox="0 0 24 24" class="h-5 w-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
            </div>
        </form>
    </section>

    <section class="mt-16">
        <h2 class="text-lg sm:text-xl lg:text-[clamp(20px,1.25vw,26px)] font-bold text-white">Recent transactions</h2>
        <div class="tx-list mt-4 overflow-hidden rounded-[20px]">
            @forelse($transactions as $tx)
            @php
                $color = ['paid' => '#30d158', 'pending' => '#ff9f0a', 'failed' => '#ff453a', 'canceled' => '#8e8e93'][$tx->status] ?? '#8e8e93';
                $isMembership = $tx->type === 'membership';
            @endphp
            <div class="tx-row flex items-center gap-3.5 px-4 py-3.5">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ in_array($tx->status, ['failed','canceled']) ? 'opacity-50' : '' }}" style="background: linear-gradient(180deg,#f8c94e,#d9971b);">
                    @if($isMembership)<svg viewBox="0 0 24 24" class="h-5 w-5 text-white" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8.5 8 12l4-6 4 6 4-3.5-1.5 9.5h-13Z"/><path d="M6 20.5h12"/></svg>@else<svg viewBox="0 0 24 24" class="h-5 w-5 text-white" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><ellipse cx="12" cy="8" rx="7" ry="3.2"/><path d="M5 8v4c0 1.8 3.1 3.2 7 3.2s7-1.4 7-3.2V8"/><path d="M5 12v4c0 1.8 3.1 3.2 7 3.2s7-1.4 7-3.2v-4"/></svg>@endif
                </span>
                <div class="min-w-0 flex-1"><p class="truncate text-[15px] font-medium text-white">{{ $tx->package_name }}</p><p class="mt-0.5 truncate text-[12.5px] text-zinc-500">{{ ucfirst($tx->gateway) }} · {{ $tx->created_at->format('M d, Y · h:i A') }}</p></div>
                <div class="shrink-0 text-end"><p class="text-[15px] font-semibold {{ in_array($tx->status, ['paid']) ? 'text-white' : 'text-zinc-500' }} {{ in_array($tx->status, ['failed','canceled']) ? 'line-through' : '' }}">{{ money($tx->amount, $tx->currency) }}</p><p class="mt-0.5 flex items-center justify-end gap-1.5 text-[12px] font-medium" style="color: {{ $color }}"><span class="h-1.5 w-1.5 rounded-full" style="background: {{ $color }}"></span>{{ ucfirst($tx->status) }}</p></div>
                @if($tx->status === 'paid')
                <a href="{{ url('/wallet/transactions/' . $tx->id . '/invoice') }}" target="_blank" rel="noopener" title="Invoice" aria-label="Invoice" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-zinc-400 transition hover:bg-white/10 hover:text-white"><svg viewBox="0 0 24 24" class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7.5 10.5 12 15l4.5-4.5"/><path d="M5 19.5h14"/></svg></a>
                @else
                <span class="w-9 shrink-0" aria-hidden="true"></span>
                @endif
            </div>
            @empty
            <div class="px-4 py-10 text-center text-sm text-zinc-500">No transactions yet.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
