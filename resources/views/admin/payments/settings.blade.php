@extends('layouts.admin')
@section('title', 'Monetization Settings - ' . $appName)
@section('content')
<div class="max-w-4xl mx-auto space-y-6 pb-16">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Monetization Settings</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Monetization Settings</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Currency, coin economy, episode prices, rewarded ads and ad fraud protection for web and the apps.</p>
        <div class="flex flex-wrap gap-2 mt-3 text-[11px] font-semibold">
            <span class="rounded-full bg-slate-100 dark:bg-zinc-800 px-2.5 py-1">Coin economy {{ setting('coin_system_enabled', '1') ? 'On' : 'Off' }}</span>
            <span class="rounded-full bg-slate-100 dark:bg-zinc-800 px-2.5 py-1">Currency {{ setting('store_currency', 'USD') }}</span>
            <span class="rounded-full bg-slate-100 dark:bg-zinc-800 px-2.5 py-1">Episode price {{ setting('episode_unlock_cost', '20') }} coins</span>
        </div>
    </div>

    <form method="POST" action="{{ url('/payments/settings') }}" x-data="{ currency: @js(setting('store_currency', 'USD')) }" class="space-y-6">@csrf @method('PUT')
        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
            <div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Store currency</h2><p class="text-xs text-slate-500 mt-1">Prices, coin packs, checkout and invoices</p></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Currency</label><select name="store_currency" x-model="currency" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach($currencies as $code => $label)<option value="{{ $code }}" @selected(setting('store_currency', 'USD') === $code)>{{ $label }}</option>@endforeach</select><p class="text-[11px] text-slate-500 mt-1">Changing it updates the symbol everywhere: app purchases, web checkout and invoices.</p></div>
                <div class="rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-3"><div class="text-[10px] uppercase text-slate-400 font-semibold">Preview</div><div class="text-xl font-bold mt-1" x-text="( {{ collect($currencies)->keys()->mapWithKeys(fn($c) => [$c => currency_symbol($c)])->toJson() }} )[currency] || '$' ">19.99</div></div>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
            <div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Coin economy <span class="text-xs font-normal text-slate-400">Unlock episodes with coins, ads or VIP</span></h2></div>
            <input type="hidden" name="coin_system_enabled" value="0"><label class="flex items-center justify-between gap-4"><span><span class="block text-sm font-semibold">Coin system</span><span class="block text-xs text-slate-500">Viewers spend coins (or watch ads) to unlock locked episodes. Off: wallet pages and coin unlocks are closed.</span></span><input type="checkbox" name="coin_system_enabled" value="1" {{ setting('coin_system_enabled', '1') ? 'checked' : '' }} class="rounded w-4 h-4"></label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Episode price</label><div class="flex items-center gap-2"><input type="number" name="episode_unlock_cost" min="0" value="{{ setting('episode_unlock_cost', '20') }}" class="w-28 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><span class="text-xs text-slate-500">coins</span></div><p class="text-[11px] text-slate-500 mt-1">Coins taken when a viewer unlocks a premium episode (a series can override it).</p></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Unlock method</label><select name="episode_unlock_method" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="coins" @selected(setting('episode_unlock_method', 'coins_ads') === 'coins')>Coins only</option><option value="coins_ads" @selected(setting('episode_unlock_method', 'coins_ads') === 'coins_ads')>Coins + ads</option></select><p class="text-[11px] text-slate-500 mt-1">Coins only, or let viewers watch a rewarded ad instead.</p></div>
            </div>
            <label class="flex items-center justify-between gap-4"><span><span class="block text-sm font-semibold">VIP watches free</span><span class="block text-xs text-slate-500">Active VIP members open every locked episode without coins or ads.</span></span><input type="checkbox" name="episode_unlock_allow_vip" value="1" {{ setting('episode_unlock_allow_vip', '1') ? 'checked' : '' }} class="rounded"></label>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Rewarded ads <span class="normal-case text-slate-400">Daily limit for episodes unlocked by ads</span></label><div class="flex items-center gap-2"><input type="number" name="daily_ad_unlock_limit" min="0" value="{{ setting('daily_ad_unlock_limit', '3') }}" class="w-28 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><span class="text-xs text-slate-500">per day</span></div><p class="text-[11px] text-slate-500 mt-1">Episodes each viewer can unlock per day by watching ads. 0 turns ad unlocks off.</p></div>
            <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3">
                <div class="flex items-center justify-between"><div><div class="text-sm font-semibold">Ad fraud protection <span class="text-[11px] font-normal text-slate-400">Google AdMob server-side verification (SSV)</span></div></div><span class="text-[11px] font-semibold {{ setting('ad_ssv_required') ? 'text-emerald-600' : 'text-slate-400' }}">{{ setting('ad_ssv_required') ? 'Required' : 'Off' }}</span></div>
                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="ad_ssv_required" value="1" {{ setting('ad_ssv_required') ? 'checked' : '' }} class="rounded">Require SSV</label>
                <p class="text-[11px] text-slate-500">A reward is credited only after AdMob confirms the view to this server.</p>
                <div class="flex items-center gap-2" x-data="{ copied: false }"><input readonly value="{{ url('/api/v1/ads/admob/ssv') }}" class="flex-1 px-2 py-1.5 text-[11px] font-mono bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded"><button type="button" @click="navigator.clipboard && navigator.clipboard.writeText('{{ url('/api/v1/ads/admob/ssv') }}'); copied = true" class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-zinc-800 text-[11px] font-semibold" x-text="copied ? 'Copied' : 'Copy'"></button></div>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
            <div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Web ads <span class="text-xs font-normal text-slate-400">Ads shown on the website</span></h2></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Provider</label><select name="web_ad_provider" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="adsense" @selected(setting('web_ad_provider', 'adsense') === 'adsense')>Google AdSense</option><option value="custom" @selected(setting('web_ad_provider') === 'custom')>Custom</option><option value="off" @selected(setting('web_ad_provider') === 'off')>Off</option></select><p class="text-[11px] text-slate-500 mt-1">Ad network used in desktop and mobile browsers.</p></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Format</label><select name="web_ad_type" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="rewarded_video" @selected(setting('web_ad_type', 'rewarded_video') === 'rewarded_video')>Rewarded video</option><option value="full_page" @selected(setting('web_ad_type') === 'full_page')>Full page</option></select><p class="text-[11px] text-slate-500 mt-1">What web viewers watch to unlock.</p></div>
            </div>
            <p class="text-[11px] text-slate-400">Changes apply right away on the website and in the apps.</p>
        </div>
        <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save changes</button></div>
    </form>
</div>
@endsection
