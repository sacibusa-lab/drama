@extends('layouts.admin')
@section('title', 'Ad Placements - ' . $appName)
@section('content')
@php
    $g = $config['global'] ?? [];
    $p = $config['placements'] ?? [];
    $sections = [
        ['key' => 'home_banner', 'title' => 'Home — bottom banner', 'desc' => 'A small banner above the bottom menu on the Home screen.', 'kind' => 'banner'],
        ['key' => 'my_list_banner', 'title' => 'My List — bottom banner', 'desc' => 'A small banner above the bottom menu on My List.', 'kind' => 'banner'],
        ['key' => 'search_banner', 'title' => 'Search — bottom banner', 'desc' => 'A small banner at the bottom of the Search screen.', 'kind' => 'banner'],
        ['key' => 'watch_preroll', 'title' => 'Player — before an episode', 'desc' => 'Shown before an episode starts playing. VAST plays a video ad inside the player; Interstitial shows a full-screen ad.', 'kind' => 'full'],
        ['key' => 'watch_between_episodes', 'title' => 'Player — between episodes', 'desc' => 'Shown when the viewer moves to the next episode (swipe or auto-play).', 'kind' => 'full'],
        ['key' => 'watch_exit', 'title' => 'Player — when leaving', 'desc' => 'A full-screen ad when the viewer closes the player.', 'kind' => 'full'],
        ['key' => 'reels_swipe', 'title' => 'Reels — while swiping', 'desc' => 'A full-screen ad after a number of swipes in Reels.', 'kind' => 'full'],
        ['key' => 'unlock_episode', 'title' => 'Unlock episode — rewarded ad', 'desc' => 'Played when a viewer chooses to unlock an episode by watching a rewarded ad.', 'kind' => 'rewarded'],
        ['key' => 'rewards_task', 'title' => 'Reward task — rewarded ad', 'desc' => 'Played when a viewer completes an ad reward task.', 'kind' => 'rewarded'],
    ];
    $networks = ['automatic' => 'Automatic', 'admob' => 'AdMob', 'applovin' => 'AppLovin MAX', 'unity' => 'Unity Ads', 'ironsource' => 'LevelPlay (ironSource)'];
@endphp
<div class="max-w-4xl mx-auto space-y-6 pb-16">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Ad Placements</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Ad Placements</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Decide where the mobile app shows ads, which format and network each place uses, and how often.</p>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Ad networks and their IDs are set in <a href="{{ url('/settings?tab=ads') }}" class="text-indigo-600 font-semibold">Settings → Ads</a>.</p>
    </div>

    <form method="POST" action="{{ url('/payments/ad-placements') }}" class="space-y-5">@csrf @method('PUT')
        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
            <div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Limits for all full-screen ads</h2><p class="text-xs text-slate-500 mt-1">Applies to interstitial and VAST ads. Rewarded ads that the viewer chooses to watch are never limited.</p></div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Minimum gap between two ads (seconds)</label><input type="number" name="global[cooldown_seconds]" min="0" value="{{ $g['cooldown_seconds'] ?? 60 }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Maximum per viewer per day (0 = no limit)</label><input type="number" name="global[max_per_day]" min="0" value="{{ $g['max_per_day'] ?? 20 }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">No ads for new users during (minutes)</label><input type="number" name="global[new_user_grace_minutes]" min="0" value="{{ $g['new_user_grace_minutes'] ?? 0 }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            </div>
        </div>

        @foreach($sections as $sec)
        @php $key = $sec['key']; $item = $p[$key] ?? []; $kind = $sec['kind']; @endphp
        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
            <div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">{{ $sec['title'] }}</h2><p class="text-xs text-slate-500 mt-1">{{ $sec['desc'] }}</p></div>
            <div class="flex flex-wrap items-center gap-5 text-xs">
                <label class="flex items-center gap-2 font-medium"><input type="checkbox" name="placements[{{ $key }}][enabled]" value="1" {{ !empty($item['enabled']) ? 'checked' : '' }} class="rounded">Show ads here</label>
                @if($kind !== 'rewarded')
                <label class="flex items-center gap-2 font-medium"><input type="checkbox" name="placements[{{ $key }}][hide_for_vip]" value="1" {{ !empty($item['hide_for_vip']) ? 'checked' : '' }} class="rounded">Never to VIP members</label>
                @endif
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @if($kind === 'full')
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Format</label><select name="placements[{{ $key }}][format]" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="vast" @selected(($item['format'] ?? 'vast') === 'vast')>VAST video in the player</option><option value="interstitial" @selected(($item['format'] ?? '') === 'interstitial')>Interstitial (full-screen)</option></select></div>
                @endif
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Ad network</label><select name="placements[{{ $key }}][network]" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach($networks as $nv => $nl)<option value="{{ $nv }}" @selected(($item['network'] ?? 'automatic') === $nv)>{{ $nl }}</option>@endforeach</select></div>
                @if($kind === 'full')
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Show once every</label><div class="flex items-center gap-2"><input type="number" min="1" name="placements[{{ $key }}][every]" value="{{ $item['every'] ?? 1 }}" class="w-24 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><span class="text-xs text-slate-500">episodes</span></div></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Skip the first</label><div class="flex items-center gap-2"><input type="number" min="0" name="placements[{{ $key }}][start_after]" value="{{ $item['start_after'] ?? 0 }}" class="w-24 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><span class="text-xs text-slate-500">episodes of each app session</span></div></div>
                @endif
            </div>
        </div>
        @endforeach

        <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save changes</button></div>
    </form>
</div>
@endsection
