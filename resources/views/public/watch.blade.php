@extends('layouts.public')
@section('title', $series->title . ' - Watch Drama Online | ' . setting('app_name', 'DrameReel') . ' - ' . setting('app_name', 'DrameReel'))
@section('meta_description', $series->meta_description ?: str($series->synopsis)->limit(155))
@section('head')
<style>
@php echo file_get_contents(resource_path('views/public/partials/watch-style.css')); @endphp
</style>
@endsection

@section('content')
@php
    $chunks = $episodes->sortBy('number')->values()->chunk(30)->values();
    $isAuthenticated = auth()->check();
    $userCoins = auth()->user()?->coins ?? 0;
    $epPrice = (int) $episodePrice;
@endphp
<div class="watch-page-container">
    <div class="watch-main-grid">
        <div class="watch-theater-area">
            <a href="{{ url('/') }}" class="theater-close-btn hidden sm:flex" title="Close"><i data-lucide="x" class="w-4 h-4"></i></a>
            <div id="drama-player-shell" class="group select-none" x-data="{ showReportModal: false }">
                @if($currentLocked)
                <div x-data="{
                        showUnlockModal: false,
                        autoUnlock: localStorage.getItem('auto_unlock_episodes') === 'true',
                        autoUnlocking: false,
                        autoUnlockTried: false,
                        tryAutoUnlock() {
                            if (this.autoUnlocking || this.autoUnlockTried) return;
                            if (!this.autoUnlock) return;
                            const form = {{ $isVip ? "document.getElementById('auto-unlock-vip-form')" : "document.getElementById('auto-unlock-direct-form')" }};
                            if (!form) return;
                            this.autoUnlocking = true; this.autoUnlockTried = true;
                            setTimeout(() => form.submit(), 50);
                        }
                    }" x-init="tryAutoUnlock()" @autounlock-changed.window="autoUnlock = $event.detail.state; tryAutoUnlock()" class="dr-paywall-overlay">
                    <div class="dr-paywall-backdrop">
                        <img src="{{ $series->featured_image_url }}" alt="" class="dr-paywall-backdrop-img" />
                        <div class="dr-paywall-backdrop-gradient"></div>
                    </div>
                    <div class="dr-paywall-card">
                        <div class="flex items-center justify-center shrink-0"><img src="{{ asset('images/icon_subscribe_new_unlimited.png') }}" alt="Premium" class="w-16 h-16 object-contain select-none pointer-events-none drop-shadow-[0_8px_20px_rgba(0,0,0,0.5)]" /></div>
                        <div class="space-y-1.5 w-full text-center flex flex-col items-center justify-center">
                            <div class="text-white text-xs font-bold uppercase tracking-wider text-center">Premium Episode</div>
                            <h2 class="dr-paywall-title">Episode {{ $episodeNumber }}</h2>
                            <p class="dr-paywall-sub">{{ $series->title }}</p>
                        </div>
                        <template x-if="autoUnlocking"><div class="w-full py-2 px-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs font-semibold flex items-center justify-center gap-2"><svg class="animate-spin h-3.5 w-3.5 text-rose-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><span>Auto-unlocking episode...</span></div></template>
                        @guest
                        <div class="w-full space-y-2.5 pt-1">
                            <a href="{{ url('/login?redirect=' . urlencode(url('/watch/' . $series->slug . '?episode=' . $episodeNumber))) }}" class="dr-btn-primary-red"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg><span>Login to Unlock</span></a>
                            <p class="text-[11px] text-zinc-400 text-center m-0">Don&#039;t have an account? <a href="{{ url('/register') }}" class="text-rose-400 hover:underline font-semibold text-decoration-none">Sign Up</a></p>
                        </div>
                        @else
                        <div class="dr-paywall-strip">
                            <div class="flex items-center gap-1.5"><span class="text-zinc-400 font-medium">Cost:</span><span class="inline-flex items-center gap-1 font-bold text-white"><svg class="w-3.5 h-3.5 text-amber-400" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/><path fill="#000" d="M12 7v10M15 9.5H9.5a2 2 0 0 0 0 4h5a2 2 0 0 1 0 4H9"/></svg><span>{{ $epPrice }} Coins</span></span></div>
                            <div class="h-3 w-px bg-white/10"></div>
                            <div class="flex items-center gap-1.5"><span class="text-zinc-400 font-medium">Balance:</span><span class="font-bold text-rose-400">{{ num($userCoins) }}</span></div>
                        </div>
                        <form id="auto-unlock-vip-form" action="{{ url('/unlock-episode/' . $currentEpisode->id) }}" method="POST" class="hidden">@csrf<input type="hidden" name="method" value="vip"></form>
                        <form id="auto-unlock-direct-form" action="{{ url('/unlock-episode/' . $currentEpisode->id) }}" method="POST" class="hidden">@csrf<input type="hidden" name="method" value="coins"></form>
                        <div class="w-full space-y-2.5 pt-0.5">
                            @if($isVip)
                            <form action="{{ url('/unlock-episode/' . $currentEpisode->id) }}" method="POST" class="w-full">@csrf<input type="hidden" name="method" value="vip"><button type="submit" class="dr-btn-primary-red"><span>Unlock with VIP</span></button></form>
                            @elseif($userCoins < $epPrice)
                            <a href="{{ url('/wallet') }}" class="dr-btn-primary-red"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg><span>Top Up Coins to Unlock</span></a>
                            @else
                            <form action="{{ url('/unlock-episode/' . $currentEpisode->id) }}" method="POST" class="w-full">@csrf<input type="hidden" name="method" value="coins"><button type="submit" class="dr-btn-primary-red"><span>Unlock Episode with {{ $epPrice }} Coins</span></button></form>
                            @endif
                            @if($allowAd)
                            <form id="ad-unlock-form" action="{{ url('/unlock-episode/' . $currentEpisode->id) }}" method="POST" x-data="{ watchingAd: false }" @submit.prevent="if (watchingAd) return; watchingAd = true; window.startRewardedUnlock($el, () => { watchingAd = false; })" class="w-full">
                                @csrf<input type="hidden" name="method" value="ad"><input type="hidden" name="ticket" value="">
                                <button type="submit" :disabled="{{ $adLeft <= 0 ? 'true' : 'false' }} || watchingAd" class="dr-btn-secondary-glass">
                                    <span class="flex items-center gap-2"><svg class="w-3.5 h-3.5 text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg><span x-show="!watchingAd">Watch an ad to unlock this episode</span><span x-show="watchingAd" class="flex items-center gap-1.5" x-cloak><svg class="animate-spin h-3.5 w-3.5 text-sky-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Watching ad...</span></span>
                                    <span class="text-[10px] text-zinc-500 uppercase font-medium">{{ $adLeft }}/{{ (int) setting('daily_ad_unlock_limit', 3) }} left</span>
                                </button>
                            </form>
                            @endif
                        </div>
                        @endguest
                    </div>
                </div>
                @else
                <div id="drama-player-stage" class="w-full h-full absolute inset-0 z-0 bg-black flex items-center justify-center">
                    @if($currentEpisode->source_type === 'embed' && $currentEpisode->embed_code)
                        <div class="w-full h-full flex items-center justify-center">{!! $currentEpisode->embed_code !!}</div>
                    @else
                    <video id="drama-player" src="{{ $currentVideoUrl }}" class="drama-media w-full h-full object-cover" playsinline webkit-playsinline preload="auto"></video>
                    @endif
                </div>
                <div id="feedback-rewind" class="absolute left-0 inset-y-0 w-1/3 flex items-center justify-center bg-white/5 opacity-0 pointer-events-none transition-opacity duration-300 z-30 rounded-l-2xl"><div class="flex flex-col items-center text-white"><i data-lucide="chevrons-left" class="w-8 h-8 animate-pulse"></i><span class="text-[10px] font-bold mt-1 uppercase tracking-wider">-10s</span></div></div>
                <div id="feedback-forward" class="absolute right-0 inset-y-0 w-1/3 flex items-center justify-center bg-white/5 opacity-0 pointer-events-none transition-opacity duration-300 z-30 rounded-r-2xl"><div class="flex flex-col items-center text-white"><i data-lucide="chevrons-right" class="w-8 h-8 animate-pulse"></i><span class="text-[10px] font-bold mt-1 uppercase tracking-wider">+10s</span></div></div>
                <div id="swipe-hint-indicator" class="absolute left-1/2 -translate-x-1/2 pointer-events-none transition-all duration-200 opacity-0 z-30 flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/60 backdrop-blur-md border border-white/15 text-white shadow-lg select-none"><span id="swipe-hint-text" class="text-xs font-semibold text-white/90 tracking-wide whitespace-nowrap"></span></div>
                <div id="player-loader-overlay" class="absolute inset-0 z-20 flex items-center justify-center bg-black/40 backdrop-blur-[2px] transition-all duration-200 opacity-0 pointer-events-none" style="--loader-logo-url: url('{{ asset_url(setting('player_loading_logo', 'storage/settings/xGh6tHt7tDi4u4Qd54e5VVL3sSZcI2Md1uzstOeZ.svg')) }}');"><div class="player-loading-logo-box relative flex items-center justify-center"><div class="player-loading-logo-base"></div><div class="player-loading-logo-fill"></div></div></div>
                <div id="play-overlay" class="absolute inset-0 z-10 flex items-center justify-center bg-black/10 cursor-pointer"><div id="play-overlay-icon" class="w-14 h-14 rounded-full bg-black/60 border border-white/20 backdrop-blur-md flex items-center justify-center text-white transition-opacity duration-300 scale-95 shadow-2xl"><i data-lucide="play" class="w-6 h-6 fill-white ml-0.5"></i></div></div>
                <div class="absolute inset-x-0 top-0 h-20 bg-gradient-to-b from-black/80 via-black/30 to-transparent pointer-events-none z-10"></div>
                <div class="absolute inset-x-0 bottom-0 h-36 bg-gradient-to-t from-black/95 via-black/60 to-transparent pointer-events-none z-10"></div>
                <div class="player-watermark flex items-center gap-2"><div class="flex items-center gap-1.5"><i data-lucide="tv" class="w-3.5 h-3.5 text-white"></i><span class="text-xs font-black text-white uppercase tracking-wider">{{ setting('app_name', 'DrameReel') }}</span></div><span class="w-1 h-1 rounded-full bg-white/40"></span><div id="video-current-ep-badge" class="px-2 py-0.5 rounded-md bg-white/10 backdrop-blur-md border border-white/15 text-[11px] font-semibold text-white/95 shadow-xs flex items-center gap-1"><span class="text-zinc-300 font-medium">Episode</span><span id="video-current-ep-num" class="text-white font-bold">{{ $episodeNumber }}</span></div></div>
                <div class="player-floating-actions transition-opacity duration-200" :class="{ 'opacity-0 pointer-events-none': showReportModal }">
                    <button onclick="toggleLike()" class="flex flex-col items-center group/btn focus:outline-none" id="btn-like" title="Like"><div class="w-9 h-9 rounded-full border border-white/10 flex items-center justify-center transition-all duration-200 backdrop-blur-md shadow-lg {{ $isLiked ? 'bg-rose-600 text-white shadow-rose-600/30' : 'bg-black/50 hover:bg-rose-600 text-white' }}" id="like-bg"><i id="like-icon" data-lucide="heart" class="w-4 h-4 {{ $isLiked ? 'fill-white' : '' }}"></i></div><span id="like-count" class="text-[9px] font-medium text-zinc-300 mt-0.5 drop-shadow-md">{{ compact_num($series->likes) }}</span></button>
                    <button onclick="toggleFavorite()" class="flex flex-col items-center group/btn focus:outline-none" id="btn-favorite" title="Add to Watchlist"><div class="w-9 h-9 rounded-full bg-black/50 hover:bg-amber-500 border border-white/10 backdrop-blur-md flex items-center justify-center text-white transition-all duration-200 shadow-lg" id="fav-bg"><i id="fav-icon" data-lucide="bookmark" class="w-4 h-4 {{ $isFavorited ? 'text-amber-400 fill-amber-400' : 'text-zinc-500' }}"></i></div><span class="text-[9px] font-medium text-zinc-300 mt-0.5 drop-shadow-md">Save</span></button>
                    <button type="button" onclick="handleEpisodesButtonClick(event)" class="episodes-floating-btn flex flex-col items-center group/btn focus:outline-none" title="Episodes"><div class="w-9 h-9 rounded-full bg-black/50 hover:bg-white/20 border border-white/10 backdrop-blur-md flex items-center justify-center text-white transition-all duration-200 shadow-lg"><i data-lucide="layout-grid" class="w-4 h-4"></i></div><span class="text-[9px] font-medium text-zinc-300 mt-0.5 drop-shadow-md">Episodes</span></button>
                    <button onclick="if (navigator.share) { navigator.share({ title: @js($series->title), url: window.location.href }); } else { navigator.clipboard.writeText(window.location.href); showAlert('Link copied to clipboard!'); }" class="flex flex-col items-center group/btn focus:outline-none" title="Share"><div class="w-9 h-9 rounded-full bg-black/50 hover:bg-blue-600 border border-white/10 backdrop-blur-md flex items-center justify-center text-white transition-all duration-200 shadow-lg"><i data-lucide="share-2" class="w-4 h-4"></i></div><span class="text-[9px] font-medium text-zinc-300 mt-0.5 drop-shadow-md">Share</span></button>
                    <button type="button" @click="showReportModal = true" class="flex flex-col items-center group/btn focus:outline-none" title="Report Issue"><div class="w-9 h-9 rounded-full bg-black/50 hover:bg-rose-600 border border-white/10 backdrop-blur-md flex items-center justify-center text-white transition-all duration-200 shadow-lg"><i data-lucide="flag" class="w-4 h-4"></i></div><span class="text-[9px] font-medium text-zinc-300 mt-0.5 drop-shadow-md">Report</span></button>
                </div>
                <div class="player-bottom-panel transition-opacity duration-200" :class="{ 'opacity-0 pointer-events-none': showReportModal }" x-data="{ playbackSpeed: 1, speeds: [1, 1.25, 1.5, 2], speedOpen: false }">
                    <div class="px-0.5"><input type="range" id="progress-slider" min="0" max="100" value="0" class="w-full h-1 bg-white/20 rounded-lg appearance-none cursor-pointer focus:outline-none transition-all" style="accent-color: var(--accent-primary);" /></div>
                    <div class="flex items-center justify-between px-0.5 text-[11px] text-zinc-300">
                        <div class="flex items-center gap-2">
                            <button id="ctrl-play" class="text-white hover:opacity-80 transition-opacity focus:outline-none" title="Play / Pause"><span id="ctrl-play-icon-play" class="inline-block"><i data-lucide="play" class="w-3.5 h-3.5 fill-white"></i></span><span id="ctrl-play-icon-pause" class="hidden" style="display: none !important;"><i data-lucide="pause" class="w-3.5 h-3.5 fill-white"></i></span></button>
                            <div class="flex items-center gap-1 font-mono text-[10px] text-zinc-300 select-none"><span id="current-time-text">0:00</span><span class="text-zinc-500">/</span><span id="duration-time-text">0:00</span></div>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <div class="relative" @click.away="speedOpen = false">
                                <button @click="speedOpen = !speedOpen" class="text-[10px] font-semibold text-zinc-300 hover:text-white transition-colors focus:outline-none" title="Playback Speed"><span x-text="playbackSpeed === 1 ? 'Speed' : playbackSpeed + 'x'">Speed</span></button>
                                <div x-show="speedOpen" x-cloak class="absolute bottom-full right-0 rtl:left-0 rtl:right-auto mb-2 w-20 bg-zinc-950 border border-zinc-800 rounded-lg p-1 text-[10px] font-bold shadow-2xl z-50">
                                    <template x-for="s in speeds" :key="s"><button @click="playbackSpeed = s; speedOpen = false; const v = document.getElementById('drama-player'); if (v) v.playbackRate = s;" class="w-full text-center px-2 py-1 rounded hover:bg-zinc-800 transition-colors text-zinc-300" :class="playbackSpeed === s ? 'font-bold' : ''" :style="playbackSpeed === s ? 'color: var(--accent-primary);' : ''" x-text="s + 'x'"></button></template>
                                </div>
                            </div>
                            <button id="ctrl-mute" class="text-zinc-300 hover:text-white transition-colors focus:outline-none" title="Mute"><span id="ctrl-mute-icon-unmuted" class="inline-block"><i data-lucide="volume-2" class="w-3.5 h-3.5"></i></span><span id="ctrl-mute-icon-muted" class="hidden" style="display: none !important;"><i data-lucide="volume-x" class="w-3.5 h-3.5"></i></span></button>
                            <button id="ctrl-fullscreen" class="text-zinc-300 hover:text-white transition-colors focus:outline-none" title="Fullscreen"><span id="ctrl-fullscreen-icon-max" class="inline-block"><i data-lucide="maximize" class="w-3.5 h-3.5"></i></span><span id="ctrl-fullscreen-icon-min" class="hidden" style="display: none !important;"><i data-lucide="minimize" class="w-3.5 h-3.5"></i></span></button>
                        </div>
                    </div>
                </div>
                <div id="vast-ad-stage" class="hidden select-none" style="position: absolute !important; top: 0 !important; right: 0 !important; bottom: 0 !important; left: 0 !important; width: auto !important; height: auto !important; z-index: 1000 !important; background-color: #000000 !important; overflow: hidden !important;">
                    <video id="vast-ad-video" class="cursor-pointer" style="width: 100% !important; height: 100% !important; object-fit: cover !important; display: block !important;" playsinline webkit-playsinline preload="auto"></video>
                    <div style="position:absolute;top:0;left:0;right:0;height:110px;background:linear-gradient(to bottom,rgba(0,0,0,.85),transparent);pointer-events:none;z-index:10;"></div>
                    <div style="position:absolute;bottom:0;left:0;right:0;height:130px;background:linear-gradient(to top,rgba(0,0,0,.92),transparent);pointer-events:none;z-index:10;"></div>
                    <div style="position:absolute;top:16px;left:16px;right:16px;width:calc(100% - 32px);display:flex;justify-content:space-between;align-items:center;z-index:25;">
                        <div style="display:flex;align-items:center;gap:8px;"><span style="background:#f59e0b;color:#000;font-size:11px;font-weight:900;padding:5px 10px;border-radius:8px;">AD</span><span id="vast-ad-timer" style="background:rgba(10,10,14,.9);color:#fff;font-size:12px;font-weight:700;padding:5px 12px;border-radius:8px;border:1.5px solid rgba(255,255,255,.25);font-family:monospace;">0:00</span></div>
                        <button type="button" id="vast-mute-btn" title="Mute / Unmute" style="width:40px;height:40px;border-radius:9999px;background:rgba(10,10,14,.9);border:1.5px solid rgba(255,255,255,.25);color:#fff;display:flex;align-items:center;justify-content:center;"><i data-lucide="volume-2" id="vast-icon-unmuted" class="w-4 h-4"></i><i data-lucide="volume-x" id="vast-icon-muted" class="w-4 h-4 hidden"></i></button>
                    </div>
                    <div style="position:absolute;bottom:20px;left:16px;right:16px;width:calc(100% - 32px);display:flex;justify-content:space-between;align-items:center;z-index:25;">
                        <a id="vast-click-btn" href="#" target="_blank" rel="noopener noreferrer" style="display:none;align-items:center;gap:8px;background:rgba(15,15,22,.92);color:#fff;font-size:12px;font-weight:800;padding:10px 18px;border-radius:12px;border:1.5px solid rgba(255,255,255,.3);text-decoration:none;"><span>Learn More</span><i data-lucide="external-link" class="w-3.5 h-3.5"></i></a>
                        <div style="margin-left:auto;"><button type="button" id="vast-skip-btn" disabled style="display:flex;align-items:center;gap:8px;background:rgba(15,15,22,.92);color:rgba(255,255,255,.85);font-size:12px;font-weight:800;padding:10px 20px;border-radius:12px;border:1.5px solid rgba(255,255,255,.25);"><span id="vast-skip-text">Skip in 5s</span></button></div>
                    </div>
                    <div style="position:absolute;bottom:0;left:0;right:0;height:3px;background:rgba(255,255,255,.2);z-index:30;"><div id="vast-ad-progress" style="height:100%;width:0%;background:#f59e0b;transition:width 150ms linear;"></div></div>
                </div>
                <template x-teleport="body">
                    <div x-show="showReportModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4" @keydown.escape.window="showReportModal = false" style="display:none;">
                        <div class="absolute inset-0 bg-black/85 backdrop-blur-sm" @click="showReportModal = false"></div>
                        <div class="relative bg-[#0e0e12] w-full max-w-[440px] rounded-2xl border border-white/10 shadow-2xl p-6" x-data="{ reason:'video_not_loading', details:'', submitting:false, submitReport(){ if(!{{ $isAuthenticated ? 'true' : 'false' }}){ showReportModal=false; openAuthModal('Please sign in to report this episode.'); return; } this.submitting=true; fetch('{{ url('/watch/' . $currentEpisode->id . '/report') }}',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({reason:this.reason,details:this.details})}).then(r=>r.json()).then(data=>{ this.submitting=false; showReportModal=false; showAlert(data.message || (data.status==='success' ? 'Report submitted successfully!' : 'Failed to submit report.')); }).catch(()=>{ this.submitting=false; showAlert('Failed to submit report. Please try again.'); }); } }" @click.stop>
                            <div class="flex items-center justify-between gap-4 pb-3 border-b border-white/10"><div class="flex items-center gap-2"><div class="w-8 h-8 rounded-lg bg-rose-500/15 text-rose-400 flex items-center justify-center"><i data-lucide="flag" class="w-4 h-4"></i></div><h3 class="text-sm font-bold text-white tracking-wide">REPORT EPISODE ISSUE</h3></div><button type="button" @click="showReportModal = false" class="text-zinc-400 hover:text-white transition-colors p-1 focus:outline-none"><i data-lucide="x" class="w-4 h-4"></i></button></div>
                            <form @submit.prevent="submitReport()" class="space-y-4 pt-4">
                                <div><label class="block text-[11px] font-bold text-zinc-400 uppercase tracking-wider mb-2">ISSUE REASON *</label><select x-model="reason" class="w-full text-xs sm:text-sm font-semibold text-white focus:outline-none focus:border-rose-500 cursor-pointer appearance-none" style="background-color:#171720;border:1px solid rgba(255,255,255,.12);border-radius:12px;padding:11px 14px;"><option value="video_not_loading">Video not loading / blank screen</option><option value="wrong_audio">Audio is missing / out of sync</option><option value="poor_quality">Poor video quality</option><option value="wrong_translation">Wrong / missing subtitle translation</option><option value="broken_link">Broken episode / playback error</option><option value="other">Other problem</option></select></div>
                                <div><label class="block text-[11px] font-bold text-zinc-400 uppercase tracking-wider mb-2">DETAILS (OPTIONAL)</label><textarea x-model="details" rows="3" placeholder="Describe the issue in details..." class="w-full text-xs sm:text-sm font-medium text-white placeholder-zinc-500 focus:outline-none focus:border-rose-500 resize-none" style="background-color:#171720;border:1px solid rgba(255,255,255,.12);border-radius:12px;padding:12px 14px;"></textarea></div>
                                <div class="flex items-center gap-3 pt-2"><button type="button" @click="showReportModal = false" class="flex-1 py-3 text-xs sm:text-sm font-bold text-zinc-200" style="background-color:#1f1f2a;border-radius:12px;">Cancel</button><button type="submit" :disabled="submitting" class="flex-1 py-3 text-xs sm:text-sm font-bold text-white flex items-center justify-center gap-1.5" style="background-color:#f43f5e;border-radius:12px;"><span x-show="!submitting">Submit Report</span><span x-show="submitting" x-cloak>Submitting...</span></button></div>
                            </form>
                        </div>
                    </div>
                </template>
                @endif

                <div id="episodes-drawer-fs" x-data="{ currentChunkFs: 0 }" class="absolute inset-y-0 left-0 rtl:left-auto rtl:right-0 bg-zinc-950/95 backdrop-blur-xl border-r rtl:border-r-0 rtl:border-l border-white/10 shadow-2xl z-40 overflow-hidden" style="width: min(94vw, 480px);">
                    <div class="h-full flex flex-col">
                        <div class="sticky top-0 z-10 px-5 pt-4 pb-2.5 bg-zinc-950/90 backdrop-blur-xl border-b border-white/10 space-y-3">
                            <div class="flex items-center justify-between"><div class="text-xs font-extrabold text-white uppercase tracking-wider">Episodes</div><button type="button" id="btn-episodes-close-fs" onclick="event.stopPropagation(); closeEpisodesDrawer();" class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 flex items-center justify-center text-white"><i data-lucide="x" class="w-4 h-4"></i></button></div>
                            <div class="flex items-center gap-4 text-xs font-semibold overflow-x-auto pb-1" style="scrollbar-width:none;">
                                @foreach($chunks as $ci => $chunk)
                                <button @click="currentChunkFs = {{ $ci }}" class="relative py-1 transition-colors whitespace-nowrap" :class="currentChunkFs === {{ $ci }} ? 'text-white font-bold' : 'text-zinc-400 hover:text-zinc-200'"><span>{{ $chunk->first()->number }}-{{ $chunk->last()->number }}</span><span x-show="currentChunkFs === {{ $ci }}" class="absolute bottom-0 left-0 right-0 h-0.5 rounded-full" style="background: var(--accent-primary);"></span></button>
                                @endforeach
                            </div>
                        </div>
                        <div class="px-5 pb-5 pt-3.5 flex-1 min-h-0 overflow-y-auto">
                            @foreach($chunks as $ci => $chunk)
                            <div x-show="currentChunkFs === {{ $ci }}" @if($ci>0) x-cloak @endif class="episode-grid-6" :style="currentChunkFs === {{ $ci }} ? 'display: grid !important;' : 'display: none !important;'">
                                @foreach($chunk as $ep)
                                @php $isCur = $ep->number == $episodeNumber; $isLock = $lockedMap[$ep->id] ?? false; @endphp
                                <a href="{{ url('/watch/' . $series->slug . '?episode=' . $ep->number) }}" title="Episode {{ $ep->number }}" class="ep-tile {{ $isCur ? 'active' : ($isLock ? 'locked' : 'inactive') }}" data-ep-num="{{ $ep->number }}" onclick="window.switchEpisodeSeamlessly(event, {{ $ep->number }})"><span class="ep-num">{{ $ep->number }}</span>@if($isLock)<span class="ep-lock-icon"><i data-lucide="lock" class="w-2.5 h-2.5"></i></span>@endif</a>
                                @endforeach
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('layouts.partials.ad-slot', ['slot' => 'below_player'])

        <div class="watch-content-card space-y-4" x-data="{ currentChunk: {{ max(0, (int) floor(($episodeNumber - 1) / 30)) }}, isPlotExpanded: false, autoUnlock: localStorage.getItem('auto_unlock_episodes') === 'true', toggleAutoUnlock() { this.autoUnlock = !this.autoUnlock; localStorage.setItem('auto_unlock_episodes', this.autoUnlock); window.dispatchEvent(new CustomEvent('autounlock-changed', { detail: { state: this.autoUnlock } })); } }">
            <nav class="flex items-center gap-1.5 text-[11px] text-zinc-500 font-medium">
                <a href="{{ url('/') }}" class="hover:text-zinc-300 transition-colors">Home</a><span class="text-zinc-700">/</span>
                <a href="{{ url('/watch/' . $series->slug) }}" class="hover:text-zinc-300 transition-colors truncate max-w-[200px] sm:max-w-none">{{ $series->title }}</a><span class="text-zinc-700">/</span>
                <span class="text-zinc-300 font-semibold" id="crumb-episode">Episode {{ $episodeNumber }}</span>
            </nav>
            <div><h1 id="watch-title" class="text-base sm:text-lg font-bold text-white leading-snug">Episode {{ $episodeNumber }} - {{ $series->title }}</h1></div>
            <div class="space-y-1">
                <h2 id="plot-header" class="text-xs font-semibold text-zinc-300">Plot of Episode {{ $episodeNumber }}</h2>
                <div class="text-xs text-zinc-400 leading-relaxed font-normal">
                    <p id="plot-text" :class="isPlotExpanded ? '' : 'line-clamp-2'">{{ $series->synopsis }}</p>
                    <button @click="isPlotExpanded = !isPlotExpanded" class="mt-0.5 text-xs text-zinc-400 hover:text-white inline-flex items-center gap-0.5 transition-colors"><span x-text="isPlotExpanded ? 'Show less' : 'Show more'"></span><i data-lucide="chevron-down" class="w-3 h-3 transition-transform" :class="isPlotExpanded ? 'rotate-180' : ''"></i></button>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                @foreach($series->categories as $cat)<a href="{{ url('/category/' . $cat->slug) }}" class="genre-badge">{{ $cat->name }}</a>@endforeach
            </div>
            <div id="episodes-section" class="pt-2 space-y-3">
                <div class="flex items-center justify-between gap-4 border-b border-white/5 pb-2.5 flex-wrap">
                    <div class="flex items-center gap-4 text-xs font-semibold">
                        @foreach($chunks as $ci => $chunk)
                        <button @click="currentChunk = {{ $ci }}" class="relative py-1 transition-colors" :class="currentChunk === {{ $ci }} ? 'text-white font-bold' : 'text-zinc-400 hover:text-zinc-200'"><span>{{ $chunk->first()->number }}-{{ $chunk->last()->number }}</span><span x-show="currentChunk === {{ $ci }}" class="absolute bottom-0 left-0 right-0 h-0.5 rounded-full" style="background: var(--accent-primary);"></span></button>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-3">
                        <label class="flex items-center gap-2 cursor-pointer select-none group/toggle" @click.prevent="toggleAutoUnlock()"><span class="text-[11px] font-semibold text-zinc-400 group-hover/toggle:text-zinc-200 transition-colors">Auto Unlock</span><div class="relative inline-flex items-center shrink-0 w-8 h-[18px] rounded-full p-0.5 transition-all duration-200 border" :class="autoUnlock ? 'border-transparent shadow-sm' : 'bg-zinc-800/90 border-zinc-700/60'" :style="autoUnlock ? 'background: linear-gradient(135deg, var(--accent-primary) 0%, var(--primary-color-to, var(--accent-primary)) 100%); box-shadow: 0 0 10px rgba(255, 37, 114, 0.3);' : ''"><div class="w-3.5 h-3.5 bg-white rounded-full shadow-sm transition-transform duration-200 ease-out" :style="autoUnlock ? 'transform: translateX(14px);' : 'transform: translateX(0px);'"></div></div></label>
                        <span class="text-[11px] font-medium text-zinc-500">{{ $episodes->count() }} Episodes</span>
                    </div>
                </div>
                <div x-show="autoUnlock" x-transition x-cloak class="rounded-xl p-3 flex items-center gap-3 border shadow-sm" style="background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.08);"><div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 shadow-inner" style="background: linear-gradient(135deg, var(--accent-primary) 0%, var(--primary-color-to, var(--accent-primary)) 100%); color: #ffffff;"><i data-lucide="zap" class="w-3.5 h-3.5 fill-white text-white"></i></div><div class="text-xs leading-snug"><span class="font-bold text-white">Auto Unlock ON:</span><span class="text-zinc-300 ml-1">Next episodes will unlock automatically if balance permits.</span></div></div>
                @foreach($chunks as $ci => $chunk)
                <div x-show="currentChunk === {{ $ci }}" @if($ci>0) x-cloak @endif class="episode-grid-6" :style="currentChunk === {{ $ci }} ? 'display: grid;' : 'display: none !important;'">
                    @foreach($chunk as $ep)
                    @php $isCur = $ep->number == $episodeNumber; $isLock = $lockedMap[$ep->id] ?? false; @endphp
                    <a href="{{ url('/watch/' . $series->slug . '?episode=' . $ep->number) }}" title="Episode {{ $ep->number }}" class="ep-tile {{ $isCur ? 'active' : ($isLock ? 'locked' : 'inactive') }}" data-ep-num="{{ $ep->number }}" onclick="window.switchEpisodeSeamlessly(event, {{ $ep->number }})"><span class="ep-num">{{ $ep->number }}</span>@if($isLock)<span class="ep-lock-icon"><i data-lucide="lock" class="w-2.5 h-2.5"></i></span>@endif</a>
                    @endforeach
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-8 pt-6 border-t border-white/5 space-y-4">
        <div class="flex items-center justify-between"><div class="flex items-center gap-2.5"><div class="w-1.5 h-4.5 rounded-full" style="background: var(--accent-primary);"></div><h2 class="text-base sm:text-lg font-bold text-white tracking-tight">You May Also Like</h2></div></div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 sm:gap-4">
            @foreach($similar as $sim)
            <a href="{{ url('/watch/' . $sim->slug) }}" class="group block space-y-2 text-decoration-none">
                <div class="relative aspect-[9/13] rounded-xl bg-zinc-900 overflow-hidden border border-zinc-800/60 shadow-lg group-hover:border-zinc-700/90 group-hover:scale-102 transition-all duration-300">
                    <img src="{{ $sim->poster_url }}" alt="{{ $sim->title }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" loading="lazy" />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent opacity-60 group-hover:opacity-90 transition-opacity"></div>
                    @if($sim->is_premium)<div class="absolute top-2 left-2 z-10"><span class="px-1.5 py-0.5 bg-amber-500 text-zinc-950 text-[9px] font-extrabold uppercase rounded shadow-sm">Premium</span></div>@endif
                    <div class="absolute bottom-2 inset-x-2 flex items-center justify-between text-[10px] text-zinc-300 font-semibold z-10"><span class="truncate">{{ $sim->episodes()->count() }} Eps</span><div class="w-6 h-6 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white opacity-0 group-hover:opacity-100 transition-opacity"><i data-lucide="play" class="w-3 h-3 fill-white ml-0.5"></i></div></div>
                </div>
                <div><h3 class="text-xs font-bold text-zinc-200 group-hover:text-white line-clamp-1 transition-colors">{{ $sim->title }}</h3><p class="text-[11px] text-zinc-500 truncate mt-0.5">{{ $sim->categories->first()?->name }}</p></div>
            </a>
            @endforeach
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    window.episodesMap = @json($episodesMap);
    window.currentEpisodeNumber = {{ $episodeNumber }};
    window.seriesId = {{ $series->id }};
    window.seriesSlug = @json($series->slug);
    window.resumeEp = {{ (int) $resumeEp }};
    window.resumeMs = {{ (int) $resumeMs }};
    window.isAuthenticated = {{ $isAuthenticated ? 'true' : 'false' }};
    const csrfToken = document.querySelector('meta[name=csrf-token]').content;
    window.vastConfig = @json($vastConfig);
    const maxEpisode = {{ $episodes->max('number') }};

    window.toggleLike = function() {
        if (!window.isAuthenticated) { openAuthModal("Please sign in to like this drama."); return; }
        fetch('/series/' + window.seriesId + '/like', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken } })
        .then(r => r.json()).then(data => {
            if (data.status === 'success') {
                const likeBg = document.getElementById('like-bg');
                const likeIcon = document.getElementById('like-icon');
                const likeCount = document.getElementById('like-count');
                if (data.liked) { likeBg.classList.remove('bg-black/50','hover:bg-rose-600'); likeBg.classList.add('bg-rose-600'); likeIcon.classList.add('fill-white'); }
                else { likeBg.classList.remove('bg-rose-600'); likeBg.classList.add('bg-black/50','hover:bg-rose-600'); likeIcon.classList.remove('fill-white'); }
                if (likeCount) likeCount.textContent = (function(n){ n=Number(n)||0; return n>=1e6 ? (n/1e6).toFixed(1).replace(/\.0$/,'')+'M' : n>=1000 ? (n/1000).toFixed(1).replace(/\.0$/,'')+'K' : String(n); })(data.likes);
            } else showAlert(data.message || 'Unable to like.');
        }).catch(() => showAlert('Unable to like.'));
    };

    window.toggleFavorite = function() {
        if (!window.isAuthenticated) { openAuthModal("Please sign in to add this drama to your watchlist."); return; }
        fetch('/series/' + window.seriesId + '/favorite', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken } })
        .then(r => r.json()).then(data => {
            if (data.status === 'success') {
                const favIcon = document.getElementById('fav-icon'); if (!favIcon) return;
                if (data.favorited) { favIcon.classList.remove('text-zinc-500','hover:text-amber-500'); favIcon.classList.add('text-amber-400','fill-amber-400'); window.showToast && window.showToast('Added to My List'); }
                else { favIcon.classList.remove('text-amber-400','fill-amber-400'); favIcon.classList.add('text-zinc-500','hover:text-amber-500'); window.showToast && window.showToast('Removed from My List'); }
                if (window.lucide) window.lucide.createIcons();
            } else showAlert(data.message || 'Unable to update watchlist.');
        }).catch(() => showAlert('Unable to update watchlist.'));
    };

    window.handleEpisodesButtonClick = function(e) {
        if (e) e.stopPropagation();
        const drawer = document.getElementById('episodes-drawer-fs');
        if (drawer) drawer.classList.toggle('is-open');
    };
    window.closeEpisodesDrawer = function() {
        const drawer = document.getElementById('episodes-drawer-fs');
        if (drawer) drawer.classList.remove('is-open');
    };

    (function() {
        const player = document.getElementById('drama-player');
        const shell = document.getElementById('drama-player-shell');
        const playOverlay = document.getElementById('play-overlay');
        const playOverlayIcon = document.getElementById('play-overlay-icon');
        const loader = document.getElementById('player-loader-overlay');
        const slider = document.getElementById('progress-slider');
        const curText = document.getElementById('current-time-text');
        const durText = document.getElementById('duration-time-text');
        const ctrlPlay = document.getElementById('ctrl-play');
        const iconPlay = document.getElementById('ctrl-play-icon-play');
        const iconPause = document.getElementById('ctrl-play-icon-pause');
        const ctrlMute = document.getElementById('ctrl-mute');
        const iconUnmuted = document.getElementById('ctrl-mute-icon-unmuted');
        const iconMuted = document.getElementById('ctrl-mute-icon-muted');
        const ctrlFs = document.getElementById('ctrl-fullscreen');
        const iconMax = document.getElementById('ctrl-fullscreen-icon-max');
        const iconMin = document.getElementById('ctrl-fullscreen-icon-min');

        function fmt(sec) { sec = Math.max(0, Math.floor(sec || 0)); const m = Math.floor(sec/60), s = sec%60; return m + ':' + String(s).padStart(2,'0'); }

        if (!player) {
            window.switchEpisodeSeamlessly = function(e, n) { if (e) e.preventDefault(); const ep = window.episodesMap[String(n)]; if (ep) window.location.href = ep.page_url; };
            return;
        }

        let vastActive = false;
        let started = false;

        function showLoader(show) { if (loader) loader.classList.toggle('opacity-0', !show); }
        function setPlayingUI(playing) {
            if (iconPlay) iconPlay.style.display = playing ? 'none' : 'inline-block';
            if (iconPause) iconPause.style.display = playing ? 'inline-block' : 'none';
            if (playOverlay) playOverlay.style.opacity = playing ? '0' : '1';
            if (playOverlay) playOverlay.style.pointerEvents = playing ? 'none' : 'auto';
        }

        // ============ VAST Ad engine ============
        const vastStage = document.getElementById('vast-ad-stage');
        const vastVideo = document.getElementById('vast-ad-video');
        const vastTimer = document.getElementById('vast-ad-timer');
        const vastSkipBtn = document.getElementById('vast-skip-btn');
        const vastSkipText = document.getElementById('vast-skip-text');
        const vastClickBtn = document.getElementById('vast-click-btn');
        const vastMuteBtn = document.getElementById('vast-mute-btn');
        const vastProgress = document.getElementById('vast-ad-progress');
        let vastFinish = null;

        // ============ VAST helpers ============
        const VAST_PROXY_URL = @json(url('/ads/vast-proxy'));
        function vastFillMacros(url) {
            const rnd = () => String(Math.floor(Math.random() * 90000000) + 10000000);
            return String(url || '')
                .replace(/\[TIMESTAMP\]|\[timestamp\]/g, String(Math.floor(Date.now() / 1000)))
                .replace(/\[CACHEBUSTING\]|\[cachebusting\]|\[CACHEBUSTER\]|\[cachebuster\]|\[RANDOM\]|\[random\]|\[RAND\]|\[rand\]/g, rnd())
                .replace(/\[DOMAIN\]|\[domain\]/g, location.hostname)
                .replace(/\[PAGEURL\]|\[pageurl\]/g, encodeURIComponent(location.href))
                .replace(/\[REFERRER\]|\[referrer\]|\[REFERRER_URL\]/g, encodeURIComponent(document.referrer || location.href));
        }

        async function fetchVastXml(url) {
            const configured = window.vastConfig && window.vastConfig.url;
            const target = vastFillMacros(url || configured);
            if (!target) return '';
            try {
                const res = await fetch(target, { credentials: 'omit', cache: 'no-store' });
                if (res.ok) { const text = await res.text(); if (text.indexOf('<VAST') !== -1) return text; }
            } catch (e) { /* CORS or network error → try the same-origin proxy */ }
            try {
                const proxyUrl = (!url || url === configured) ? VAST_PROXY_URL : VAST_PROXY_URL + '?url=' + encodeURIComponent(target);
                const res = await fetch(proxyUrl, { credentials: 'same-origin', cache: 'no-store' });
                if (res.ok) { const text = await res.text(); if (text.indexOf('<VAST') !== -1) return text; }
            } catch (e) { /* no fill */ }
            return '';
        }

        function vastTrackers(doc) {
            const impressions = Array.from(doc.querySelectorAll('Impression')).map(el => (el.textContent || '').trim()).filter(Boolean);
            const clickTrackers = Array.from(doc.querySelectorAll('ClickTracking')).map(el => (el.textContent || '').trim()).filter(Boolean);
            const error = Array.from(doc.querySelectorAll('Error')).map(el => (el.textContent || '').trim()).filter(Boolean);
            const events = {};
            Array.from(doc.querySelectorAll('Tracking')).forEach(el => {
                const ev = ((el.getAttribute && el.getAttribute('event')) || '').toLowerCase();
                const uri = (el.textContent || '').trim();
                if (!ev || !uri) return;
                (events[ev] = events[ev] || []).push(uri);
            });
            return { impressions, clickTrackers, error, events };
        }

        function vastSkipOffset(linear) {
            const raw = linear ? (linear.getAttribute('skipoffset') || '') : '';
            if (!raw || raw.indexOf('%') !== -1) return null;
            if (/^\d+(\.\d+)?$/.test(raw)) return parseFloat(raw);
            const hms = raw.match(/^(\d+):(\d+):(\d+(\.\d+)?)$/);
            if (hms) return parseInt(hms[1], 10) * 3600 + parseInt(hms[2], 10) * 60 + parseFloat(hms[3]);
            const ms = raw.match(/^(\d+):(\d+(\.\d+)?)$/);
            if (ms) return parseInt(ms[1], 10) * 60 + parseFloat(ms[2]);
            return null;
        }

        function parseVastAd(doc) {
            try {
                const linear = doc.querySelector('Linear');
                if (!linear) return null;
                const mediaFiles = Array.from(doc.querySelectorAll('MediaFile')).map(el => ({
                    url: (el.textContent || '').trim(),
                    type: (el.getAttribute('type') || '').toLowerCase(),
                    width: parseInt(el.getAttribute('width') || '0', 10) || 0,
                })).filter(f => f.url);
                if (!mediaFiles.length) return null;
                const mp4s = mediaFiles.filter(f => /mp4/.test(f.type) || /\.mp4(\?|$)/i.test(f.url));
                const media = (mp4s.length ? mp4s : mediaFiles).sort((a, b) => b.width - a.width)[0];
                const clickEl = doc.querySelector('VideoClicks ClickThrough');
                const base = vastTrackers(doc);
                return {
                    mediaUrl: media.url,
                    clickUrl: clickEl ? (clickEl.textContent || '').trim() : '',
                    skipOffset: vastSkipOffset(linear),
                    impressions: base.impressions,
                    clickTrackers: base.clickTrackers,
                    errorUrl: base.error[0] || '',
                    events: base.events,
                };
            } catch (e) { return null; }
        }

        async function resolveVast(xmlText, depth) {
            depth = depth || 0;
            if (!xmlText || xmlText.indexOf('<VAST') === -1) return null;
            let doc;
            try { doc = new DOMParser().parseFromString(xmlText, 'text/xml'); } catch (e) { return null; }
            if (!doc || doc.querySelector('parsererror')) return null;
            const direct = parseVastAd(doc);
            if (direct) return direct;
            // Wrapper responses point at another VAST document — follow the chain (max 3 hops).
            const wrapperUri = ((doc.querySelector('VASTAdTagURI') || {}).textContent || '').trim();
            if (!wrapperUri || depth >= 3) return null;
            const wrapper = vastTrackers(doc);
            const ad = await resolveVast(await fetchVastXml(wrapperUri), depth + 1);
            if (ad) {
                ad.impressions = (wrapper.impressions || []).concat(ad.impressions || []);
                ad.clickTrackers = (wrapper.clickTrackers || []).concat(ad.clickTrackers || []);
            }
            return ad;
        }

        function fireVastPixels(urls) {
            (Array.isArray(urls) ? urls : [urls]).forEach(u => {
                if (!u) return;
                try { const img = new Image(); img.src = vastFillMacros(u); } catch (e) {}
            });
        }

        function playVast(data) {
            return new Promise(resolve => {
                if (!vastStage || !vastVideo) { resolve(); return; }
                vastActive = true; window.__drAdOnPlayer = true;
                if (shell) shell.classList.add('vast-ad-active');
                vastStage.classList.remove('hidden');
                vastClickBtn.style.display = data.clickUrl ? 'flex' : 'none';
                vastClickBtn.href = data.clickUrl || '#';
                const skipSec = (data.skipOffset !== null && data.skipOffset !== undefined && data.skipOffset >= 0)
                    ? data.skipOffset
                    : Math.max(0, parseInt(window.vastConfig.skipSeconds || 5, 10));
                const events = data.events || {};
                const fired = {};
                const fire = (name) => { if (fired[name]) return; fired[name] = true; fireVastPixels(events[name] || []); };
                fireVastPixels(data.impressions || []);
                vastClickBtn.onclick = () => { fireVastPixels(data.clickTrackers || []); };
                vastVideo.src = data.mediaUrl; vastVideo.muted = false; vastVideo.currentTime = 0;
                let finished = false;
                const cleanup = (reason) => {
                    if (finished) return; finished = true; vastActive = false; window.__drAdOnPlayer = false;
                    if (reason === 'skip') fire('skip');
                    if (reason === 'error' && data.errorUrl) fireVastPixels(data.errorUrl);
                    if (shell) shell.classList.remove('vast-ad-active');
                    vastStage.classList.add('hidden'); vastVideo.pause(); vastVideo.removeAttribute('src'); vastVideo.load();
                    resolve();
                };
                vastFinish = () => cleanup();
                vastVideo.onplay = () => { fire('creativeview'); fire('start'); };
                vastVideo.onended = () => { fire('complete'); cleanup(); };
                vastVideo.onerror = () => cleanup('error');
                vastSkipBtn.disabled = true; vastSkipBtn.style.cursor = 'not-allowed';
                vastSkipBtn.onclick = () => cleanup('skip');
                const tick = () => {
                    if (finished) return;
                    const cur = vastVideo.currentTime || 0, dur = isFinite(vastVideo.duration) ? vastVideo.duration : 0;
                    vastTimer.textContent = fmt(Math.max(0, dur - cur));
                    if (vastProgress && dur > 0) {
                        vastProgress.style.width = Math.min(100, (cur / dur) * 100) + '%';
                        const p = cur / dur;
                        if (p >= 0.25) fire('firstquartile');
                        if (p >= 0.5) fire('midpoint');
                        if (p >= 0.75) fire('thirdquartile');
                    }
                    const left = Math.ceil(skipSec - cur);
                    if (left > 0) { vastSkipBtn.disabled = true; vastSkipText.textContent = 'Skip in ' + left + 's'; }
                    else { vastSkipBtn.disabled = false; vastSkipText.textContent = 'Skip Ad'; vastSkipBtn.style.cursor = 'pointer'; }
                    if (!finished) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
                vastMuteBtn.onclick = () => { vastVideo.muted = !vastVideo.muted; fire(vastVideo.muted ? 'mute' : 'unmute'); };
                vastVideo.play().catch(() => { cleanup('error'); });
            });
        }

        window.startRewardedUnlock = async function (form, reset) {
            const ticketInput = form.querySelector('input[name="ticket"]');
            const fail = (message) => { if (typeof reset === 'function') reset(); if (typeof window.showAlert === 'function') window.showAlert(message); };
            try {
                const token = document.querySelector('meta[name=csrf-token]').content;
                const res = await fetch(@json(url('/watch/' . $currentEpisode->id . '/ad-ticket')), {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.ticket) { fail(json.message || 'Unable to start the ad. Please try again.'); return; }
                const startedAt = Date.now();
                let ad = null;
                try {
                    ad = await resolveVast(await fetchVastXml(json.vast_url || (window.vastConfig && window.vastConfig.url)));
                } catch (e) { ad = null; }
                if (ad) await playVast(ad);
                const waitMs = Math.max(0, (parseInt(json.min_seconds || 15, 10) * 1000) - (Date.now() - startedAt));
                if (waitMs > 0) await new Promise(resolve => setTimeout(resolve, waitMs));
                ticketInput.value = json.ticket;
                form.submit();
            } catch (e) {
                fail('Something went wrong while loading the ad. Please try again.');
            }
        };

        async function maybePlayWithAd() {
            if (!started) {
                started = true;
                const cfg = window.vastConfig || {};
                const count = parseInt(sessionStorage.getItem('vast_play_counter') || '0', 10) + 1;
                sessionStorage.setItem('vast_play_counter', String(count));
                const freq = Math.max(1, parseInt(cfg.frequency || 1, 10));
                const should = cfg.enabled && cfg.url && ((count % freq) === 0 || count === 1);
                if (should) {
                    try {
                        const data = await resolveVast(await fetchVastXml(cfg.url));
                        if (data) await playVast(data);
                    } catch (e) { /* ignore ad failure */ }
                }
            }
            player.play().catch(() => {});
        }

        // ============ Controls ============
        if (playOverlay) playOverlay.addEventListener('click', () => { if (vastActive) return; if (player.paused) maybePlayWithAd(); else player.pause(); });
        if (ctrlPlay) ctrlPlay.addEventListener('click', () => { if (vastActive) return; if (player.paused) maybePlayWithAd(); else player.pause(); });
        player.addEventListener('play', () => { setPlayingUI(true); showLoader(false); });
        player.addEventListener('pause', () => setPlayingUI(false));
        player.addEventListener('waiting', () => showLoader(true));
        player.addEventListener('playing', () => { showLoader(false); setPlayingUI(true); });
        player.addEventListener('canplay', () => showLoader(false));
        player.addEventListener('loadedmetadata', () => {
            if (durText) durText.textContent = fmt(player.duration);
            if (window.currentEpisodeNumber === window.resumeEp && window.resumeMs > 3000) {
                const total = (player.duration || 0) * 1000;
                if (!total || window.resumeMs < total * 0.95) { try { player.currentTime = window.resumeMs / 1000; } catch (e) {} }
                window.resumeMs = 0;
            }
        });
        player.addEventListener('timeupdate', () => {
            if (!slider || !isFinite(player.duration) || player.duration <= 0) return;
            const pct = (player.currentTime / player.duration) * 100;
            if (!slider.matches(':active')) slider.value = pct;
            if (curText) curText.textContent = fmt(player.currentTime);
        });
        player.addEventListener('ended', () => {
            const next = window.episodesMap[String(window.currentEpisodeNumber + 1)];
            if (next) window.switchEpisodeSeamlessly(null, window.currentEpisodeNumber + 1);
        });
        if (slider) slider.addEventListener('input', () => { if (isFinite(player.duration)) player.currentTime = (slider.value / 100) * player.duration; });
        if (ctrlMute) ctrlMute.addEventListener('click', () => {
            player.muted = !player.muted;
            if (iconUnmuted) iconUnmuted.style.display = player.muted ? 'none' : 'inline-block';
            if (iconMuted) iconMuted.style.display = player.muted ? 'inline-block' : 'none';
        });
        if (ctrlFs) ctrlFs.addEventListener('click', () => {
            if (!document.fullscreenElement) { (shell.requestFullscreen ? shell.requestFullscreen() : Promise.reject()).catch(() => {}); }
            else document.exitFullscreen().catch(() => {});
        });
        document.addEventListener('fullscreenchange', () => {
            const isFs = !!document.fullscreenElement;
            if (iconMax) iconMax.style.display = isFs ? 'none' : 'inline-block';
            if (iconMin) iconMin.style.display = isFs ? 'inline-block' : 'none';
            if (shell) shell.classList.toggle('is-fullscreen', isFs);
        });

        // Double tap/click ±10s
        let lastTap = 0, lastX = 0;
        player.addEventListener('click', (e) => {
            const now = Date.now();
            if (now - lastTap < 320) {
                const rect = player.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const forward = x > rect.width / 2;
                player.currentTime = Math.max(0, Math.min(player.duration || 0, player.currentTime + (forward ? 10 : -10)));
                const fb = document.getElementById(forward ? 'feedback-forward' : 'feedback-rewind');
                if (fb) { fb.classList.remove('opacity-0'); setTimeout(() => fb.classList.add('opacity-0'), 350); }
            }
            lastTap = now; lastX = e.clientX;
        });

        // ============ Saving progress ============
        const saveUrl = @json(url('/watch-progress'));
        let lastSent = 0;
        function saveProgress(beacon) {
            if (vastActive || !window.currentEpisodeNumber || !(player.currentTime > 0)) return;
            lastSent = Date.now();
            const dur = isFinite(player.duration) ? player.duration : 0;
            try {
                fetch(saveUrl, { method: 'PUT', keepalive: !!beacon, credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }, body: JSON.stringify({ series_id: window.seriesId, episode_number: window.currentEpisodeNumber, position_ms: Math.max(0, Math.round((player.currentTime || 0) * 1000)), duration_ms: Math.max(0, Math.round(dur * 1000)) }) }).catch(() => {});
            } catch (e) {}
        }
        player.addEventListener('timeupdate', () => { if (!player.paused && window.isAuthenticated && Date.now() - lastSent > 10000) saveProgress(false); });
        player.addEventListener('pause', () => { if (!player.ended && window.isAuthenticated) saveProgress(false); });
        window.addEventListener('pagehide', () => { if (window.isAuthenticated) saveProgress(true); });
        document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden' && window.isAuthenticated) saveProgress(true); });

        // ============ Seamless episode switching ============
        window.switchEpisodeSeamlessly = function(e, epNum) {
            const ep = window.episodesMap[String(epNum)];
            if (!ep) return;
            if (e && e.preventDefault) e.preventDefault();
            if (ep.is_locked || !ep.video_url) { window.location.href = ep.page_url; return; }
            closeEpisodesDrawer();
            if (player) saveProgress(false);
            if (window.currentEpisodeNumber === epNum) { if (player.paused) maybePlayWithAd(); return; }
            window.currentEpisodeNumber = epNum;
            started = false;
            player.src = ep.video_url; player.load();
            const badge = document.getElementById('video-current-ep-num'); if (badge) badge.textContent = epNum;
            const crumb = document.getElementById('crumb-episode'); if (crumb) crumb.textContent = 'Episode ' + epNum;
            const title = document.getElementById('watch-title'); if (title) title.textContent = 'Episode ' + epNum + ' - ' + @json($series->title);
            const ph = document.getElementById('plot-header'); if (ph) ph.textContent = 'Plot of Episode ' + epNum;
            document.querySelectorAll('.ep-tile').forEach(t => {
                const n = parseInt(t.dataset.epNum, 10);
                if (n === epNum) { t.classList.remove('inactive','locked'); t.classList.add('active'); const lock = t.querySelector('.ep-lock-icon'); if (lock) lock.remove(); }
                else { t.classList.remove('active'); if (!t.classList.contains('locked')) t.classList.add('inactive'); }
            });
            try { history.replaceState(null, '', ep.page_url); } catch (err) {}
            if (window.lucide) window.lucide.createIcons();
            maybePlayWithAd();
        };
    })();
</script>
@endsection
