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
        ['key' => 'watch_preroll', 'title' => 'Player — before an episode', 'desc' => 'Shown before an episode starts playing. VAST plays a video ad inside the player; Interstitial shows a full-screen ad.', 'kind' => 'full', 'formats' => ['vast', 'interstitial'], 'everyText' => 'episodes', 'afterText' => 'episodes of each app session'],
        ['key' => 'watch_between_episodes', 'title' => 'Player — between episodes', 'desc' => 'Shown when the viewer moves to the next episode (swipe or auto-play).', 'kind' => 'full', 'formats' => ['interstitial', 'vast'], 'everyText' => 'episodes', 'afterText' => 'episodes of each app session'],
        ['key' => 'watch_exit', 'title' => 'Player — when leaving', 'desc' => 'A full-screen ad when the viewer closes the player.', 'kind' => 'full', 'everyText' => 'times the player is closed', 'afterText' => 'times of each app session'],
        ['key' => 'reels_swipe', 'title' => 'Reels — while swiping', 'desc' => 'A full-screen ad after a number of swipes in Reels.', 'kind' => 'full', 'everyText' => 'swipes', 'afterText' => 'swipes of each app session'],
        ['key' => 'unlock_episode', 'title' => 'Unlock an episode by watching an ad', 'desc' => 'The rewarded ad a viewer watches to unlock a locked episode (if ad unlocking is allowed in Monetization Settings).', 'kind' => 'rewarded'],
        ['key' => 'rewards_task', 'title' => 'Rewards — "watch an ad" tasks', 'desc' => 'The ad shown for "watch an ad" reward tasks.', 'kind' => 'rewarded'],
    ];
    $networks = ['auto' => 'Automatic', 'admob' => 'AdMob', 'applovin' => 'AppLovin MAX', 'unity' => 'Unity Ads', 'levelplay' => 'LevelPlay (ironSource)'];
    $formatLabels = ['vast' => 'VAST video in the player', 'interstitial' => 'Interstitial (full-screen)'];
    $chips = ['banner' => 'Banner', 'full' => 'Full-screen', 'rewarded' => 'Rewarded'];
    $inputClass = 'w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500';
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Ad Placements</span>
                <span class="hidden sm:inline">Ad Placements</span>
            </span>
            </nav>

    <div class="space-y-6 max-w-5xl">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Ad Placements</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">
                Decide where the mobile app shows ads, which format and network each place uses, and how often.
                Ad networks and their IDs are set in <a class="underline" href="{{ url('/settings') }}">Settings &rarr; Ads</a>.
            </p>
        </div>

        <form method="POST" action="{{ url('/payments/ad-placements') }}" class="space-y-6">
            @csrf
            @method('PUT')
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                <div class="px-6 pt-6 flex items-start justify-between gap-4">
                    <div class="space-y-1.5">
                        <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Limits for all full-screen ads</h3>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Applies to interstitial and VAST ads. Rewarded ads that the viewer chooses to watch are never limited.</p>
                    </div>
                </div>

                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5" for="g_cooldown">Minimum gap between two ads (seconds)</label>
                            <input id="g_cooldown" type="number" min="0" max="3600" name="global[cooldown_seconds]" value="{{ $g['cooldown_seconds'] ?? 60 }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5" for="g_max">Maximum per viewer per day (0 = no limit)</label>
                            <input id="g_max" type="number" min="0" max="500" name="global[max_per_day]" value="{{ $g['max_per_day'] ?? 20 }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5" for="g_grace">No ads for new users during (minutes)</label>
                            <input id="g_grace" type="number" min="0" max="10080" name="global[new_user_grace_minutes]" value="{{ $g['new_user_grace_minutes'] ?? 0 }}" class="{{ $inputClass }}">
                        </div>
                    </div>
                </div>
            </div>

            @foreach($sections as $sec)
                @php $key = $sec['key']; $item = $p[$key] ?? []; @endphp
                <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                    <div class="px-6 pt-6 flex items-start justify-between gap-4">
                        <div class="space-y-1.5">
                            <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">{{ $sec['title'] }}</h3>
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $sec['desc'] }}</p>
                        </div>
                    </div>

                    <div class="p-6">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center gap-6">
                                <label class="inline-flex items-center gap-2 cursor-pointer text-sm font-semibold text-slate-800 dark:text-zinc-200">
                                    <input type="checkbox" name="placements[{{ $key }}][enabled]" value="1" class="rounded w-5 h-5" @checked(!empty($item['enabled']))>
                                    Show ads here
                                </label>
                                @if($sec['kind'] !== 'rewarded')
                                    <label class="inline-flex items-center gap-2 cursor-pointer text-sm text-slate-700 dark:text-zinc-300">
                                        <input type="checkbox" name="placements[{{ $key }}][hide_for_vip]" value="1" class="rounded w-5 h-5" @checked(!empty($item['hide_for_vip']))>
                                        Never to VIP members
                                    </label>
                                @endif
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">{{ $chips[$sec['kind']] }}</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-start">
                                @if(!empty($sec['formats']))
                                    <div>
                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5" for="f_{{ $key }}">Format</label>
                                        <select id="f_{{ $key }}" name="placements[{{ $key }}][format]" class="{{ $inputClass }}">
                                            @foreach($sec['formats'] as $fv)
                                                <option value="{{ $fv }}" @selected(($item['format'] ?? $sec['formats'][0]) === $fv)>{{ $formatLabels[$fv] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <div>
                                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5" for="n_{{ $key }}">Ad network</label>
                                    <select id="n_{{ $key }}" name="placements[{{ $key }}][network]" class="{{ $inputClass }}">
                                        @foreach($networks as $nv => $nl)
                                            <option value="{{ $nv }}" @selected(($item['network'] ?? 'auto') === $nv)>{{ $nl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @if($sec['kind'] === 'full')
                                    <div>
                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5" for="e_{{ $key }}">Show once every</label>
                                        <input id="e_{{ $key }}" type="number" min="1" max="100" name="placements[{{ $key }}][every]" value="{{ $item['every'] ?? 1 }}" class="{{ $inputClass }}">
                                        <p class="text-[11px] text-slate-500 dark:text-zinc-500 mt-1">{{ $sec['everyText'] }}</p>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5" for="s_{{ $key }}">Skip the first</label>
                                        <input id="s_{{ $key }}" type="number" min="0" max="100" name="placements[{{ $key }}][start_after]" value="{{ $item['start_after'] ?? 0 }}" class="{{ $inputClass }}">
                                        <p class="text-[11px] text-slate-500 dark:text-zinc-500 mt-1">{{ $sec['afterText'] }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold">
                    <i data-lucide="save" class="w-4 h-4"></i> Save placements
                </button>
            </div>
        </form>
    </div>
@endsection
