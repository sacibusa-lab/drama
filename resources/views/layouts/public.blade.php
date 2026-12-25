<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', setting('meta_title', $appName . ' - Premium Short Drama Streaming'))</title>
    <meta name="description" content="@yield('meta_description', setting('meta_description', 'Watch premium short dramas online.'))">
    <link rel="icon" type="image/svg+xml" href="{{ asset_url(setting('favicon', 'storage/settings/xGh6tHt7tDi4u4Qd54e5VVL3sSZcI2Md1uzstOeZ.svg')) }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('pwa/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <meta name="theme-color" content="{{ setting('primary_color', '#e11d48') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ setting('app_name', 'ViralStories AI') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style id="dramereel-dynamic-theme">
        :root, .dark {
            --accent-primary: {{ setting('primary_color', '#e11d48') }};
            --accent-hover: #e5345b;
            --accent-light: #f6e4e8;
            --primary-color-to: {{ setting('primary_color_to', '#f97316') }};
            --primary-gradient: linear-gradient(135deg, {{ setting('primary_color', '#e11d48') }} 0%, {{ setting('primary_color_to', '#f97316') }} 100%);
        }
        .text-gradient-primary { background: linear-gradient(135deg, {{ setting('primary_color', '#e11d48') }} 0%, {{ setting('primary_color_to', '#f97316') }} 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    </style>
    <style>
        @php echo file_get_contents(resource_path('views/layouts/partials/public-style.css')); @endphp
    </style>
    @yield('head')
    @if(setting_bool('ga_enabled', false) && trim((string) setting('ga_measurement_id', '')) !== '')
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode(setting('ga_measurement_id')) }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json(setting('ga_measurement_id')));
    </script>
    @endif
    @if(ads_visible_for_user())
    @if(setting('web_ads_mode', 'disabled') === 'adsense' && trim((string) setting('adsense_code', '')) !== '')
    {!! setting('adsense_code') !!}
    @endif
    @if(setting_enabled('custom_web_ads_status') && trim((string) setting('custom_web_ads_header_script', '')) !== '')
    {!! setting('custom_web_ads_header_script') !!}
    @endif
    @foreach(['adsterra', 'monetag', 'ezoic'] as $__network)
        @if(setting_enabled('adnet_' . $__network . '_status') && trim((string) setting('adnet_' . $__network . '_code', '')) !== '')
    {!! setting('adnet_' . $__network . '_code') !!}
        @endif
    @endforeach
    @endif
</head>
<body class="antialiased text-zinc-150 min-h-screen flex flex-col selection:bg-rose-600 selection:text-white overflow-x-hidden">
    @include('layouts.partials.ad-slot', ['slot' => 'above_header'])
@php $headerUser = auth()->user(); $currentPath = trim(request()->path(), '/'); @endphp
    @if(setting_bool('website_grid_effect', true))
    <div aria-hidden="true" class="dr-ambient">
        <div class="dr-ambient-glow"></div>
        <div class="dr-ambient-glow dr-ambient-glow--side"></div>
        <div class="dr-ambient-grid"></div>
    </div>
    @endif

    <div id="global-toast" aria-live="polite" style="position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(20px);z-index:99999;opacity:0;transition:opacity 0.3s ease,transform 0.3s ease;pointer-events:none;">
        <div style="display:flex;align-items:center;gap:10px;padding:10px 20px;background:rgba(24,24,27,0.95);border:1px solid rgba(255,255,255,0.08);border-radius:999px;box-shadow:0 8px 32px rgba(0,0,0,0.45);backdrop-filter:blur(16px);white-space:nowrap;">
            <span id="global-toast-icon" style="width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;background:var(--accent-primary,#e11d48)">
                <svg viewBox="0 0 24 24" style="width:12px;height:12px;fill:none;stroke:white;stroke-width:3;stroke-linecap:round;stroke-linejoin:round"><polyline points="20 6 9 17 4 12"/></svg>
            </span>
            <span id="global-toast-msg" style="font-size:13px;font-weight:600;color:#f4f4f5;letter-spacing:0.01em;">Link copied!</span>
        </div>
    </div>
    <script>
    (function(){
        let toastTimer;
        window.showToast = function(msg, type) {
            const toast = document.getElementById('global-toast');
            const msgEl = document.getElementById('global-toast-msg');
            if (!toast) return;
            clearTimeout(toastTimer);
            msgEl.textContent = msg || 'Done!';
            toast.style.opacity = '1'; toast.style.transform = 'translateX(-50%) translateY(0)';
            toastTimer = setTimeout(function() { toast.style.opacity = '0'; toast.style.transform = 'translateX(-50%) translateY(20px)'; }, 3000);
        };
    })();
    </script>

    <header x-data="{ mobileMenuOpen: false, searchOpen: false, overHero: false, scrolled: false }"
            x-init="overHero = !!document.querySelector('[data-hero-overlay]'); scrolled = window.scrollY > 24"
            @scroll.window.passive="scrolled = window.scrollY > 24"
            :class="{ 'dr-header-overlay': overHero && !scrolled && !mobileMenuOpen && !searchOpen }"
            class="dr-header sticky top-0 z-50 border-b border-zinc-900/60 transition-all duration-300">
        <div class="site-container site-header-container">
            <div class="flex items-center justify-between h-16 sm:h-20 lg:h-24">
                <div class="flex items-center gap-10 xl:gap-14">
                    <a href="{{ url('/') }}" class="flex items-center gap-2 lg:gap-2.5 group">
                        @if(setting_bool('show_site_logo', true))
                        <div class="w-8 h-8 lg:w-10 lg:h-10 rounded-lg lg:rounded-xl bg-rose-600 flex items-center justify-center shadow-lg shadow-rose-600/30 logo-icon-glow transition-transform" style="background: var(--primary-gradient, var(--accent-primary));">
                            <i data-lucide="play" class="w-4 h-4 lg:w-5 lg:h-5 text-white fill-white"></i>
                        </div>
                        @endif
                        @if(!setting_bool('hide_site_name', false))
                        <span dir="auto" class="text-xl lg:text-[26px] font-extrabold tracking-tight text-white inline-flex items-center overflow-hidden select-none">
                            @foreach(str_split($appName) as $i => $ch)
                                <span class="logo-letter" style="--i: {{ $i }};">{{ $ch }}</span>
                            @endforeach
                        </span>
                        @endif
                    </a>

                    <nav class="desktop-nav dr-nav text-sm lg:text-[17px] font-semibold text-white/90">
                        <a href="{{ url('/') }}" class="hover:text-white transition-colors {{ $currentPath === '' ? 'is-active' : '' }}">
                            <i data-lucide="home" class="shrink-0" style="width: 16px; height: 16px;"></i><span>Home</span>
                        </a>
                        <a href="{{ url('/genres') }}" class="hover:text-white transition-colors {{ $currentPath === 'genres' ? 'is-active' : '' }}">
                            <i data-lucide="layout-grid" class="shrink-0" style="width: 16px; height: 16px;"></i><span>Categories</span>
                        </a>
                        <a href="{{ url('/my-list') }}" class="hover:text-white transition-colors {{ $currentPath === 'my-list' ? 'is-active' : '' }}">
                            <i data-lucide="bookmark" class="shrink-0" style="width: 16px; height: 16px;"></i><span>My List</span>
                        </a>
                        @auth
                        <a href="{{ url('/history') }}" class="hover:text-white transition-colors {{ $currentPath === 'history' ? 'is-active' : '' }}">
                            <i data-lucide="history" class="shrink-0" style="width: 16px; height: 16px;"></i><span>History</span>
                        </a>
                        @endauth
                    </nav>
                </div>

                <div class="flex items-center gap-4 lg:gap-6">
                    <div x-data="{ query: '', ajaxLoading: false, results: [], focused: false, open: false, fetchResults() { if (this.query.trim().length < 2) { this.results = []; return; } this.ajaxLoading = true; fetch('/search?query=' + encodeURIComponent(this.query), { headers: { 'Accept': 'application/json' } }).then(res => res.json()).then(data => { if (data.status) { this.results = data.data; } this.ajaxLoading = false; }).catch(() => { this.ajaxLoading = false; }); } }" class="relative hidden sm:flex items-center" @keydown.escape="open = false; focused = false">
                        <button type="button" x-show="!open" @click="open = true; setTimeout(() => $refs.q.focus(), 60)" aria-label="Search" class="inline-flex h-10 w-10 items-center justify-center rounded-full text-white/90 hover:text-white hover:bg-white/10 transition">
                            <i data-lucide="search" class="w-5 h-5 lg:w-6 lg:h-6"></i>
                        </button>
                        <form x-show="open" x-cloak style="display:none" action="{{ url('/search') }}" method="GET" @submit="ajaxLoading = true" class="relative" @click.away="if (!query) open = false">
                            <input type="text" name="query" x-model="query" @input.debounce.350ms="fetchResults" x-ref="q" @focus="focused = true" @click.away="focused = false" placeholder="Search drama..." class="w-64 lg:w-80 pl-10 pr-4 py-1.5 lg:py-2.5 text-xs lg:text-sm bg-zinc-900/80 backdrop-blur border border-zinc-800 rounded-full text-zinc-200 placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition-all duration-300" autocomplete="off" />
                            <i x-show="!ajaxLoading" data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 lg:w-4 lg:h-4 text-zinc-500 pointer-events-none"></i>
                            <svg x-show="ajaxLoading" x-cloak class="animate-spin absolute left-3.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-rose-500" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        </form>
                        <div x-show="focused && (query.trim().length >= 2)" x-cloak class="dr-glass absolute top-full right-0 rtl:left-0 rtl:right-auto mt-3 rounded-[24px] p-3 z-50 overflow-hidden" style="width: 450px !important; display: none;">
                            <div class="px-3 py-2 border-b border-zinc-900 flex justify-between items-center text-[11px] text-zinc-500 font-bold tracking-wide">
                                <span>Quick Results</span><span x-show="ajaxLoading" class="text-rose-500 animate-pulse">Searching...</span>
                            </div>
                            <div class="max-h-80 overflow-y-auto divide-y divide-zinc-900/40 custom-scrollbar pr-1.5 pl-1.5 mt-1">
                                <template x-if="ajaxLoading && results.length === 0"><div class="p-6 text-center text-xs text-zinc-500 flex flex-col items-center justify-center gap-2"><svg class="animate-spin w-5 h-5 text-rose-500" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg></div></template>
                                <template x-if="!ajaxLoading && results.length === 0"><div class="p-6 text-center text-xs text-zinc-500 font-medium">No results found</div></template>
                                <template x-for="item in results" :key="item.id">
                                    <a :href="'/watch/' + item.slug" class="flex items-center gap-4 py-2.5 px-2 hover:bg-zinc-900/40 rounded-xl transition-all duration-300 group">
                                        <img :src="item.poster_url" class="w-10 h-13.5 object-cover rounded-lg border border-zinc-800 group-hover:border-zinc-700/80 transition-all duration-300 transform group-hover:scale-[1.03] flex-shrink-0" />
                                        <div class="flex-grow min-w-0 text-start space-y-1">
                                            <p class="text-sm font-bold text-zinc-200 group-hover:text-rose-500 transition-colors duration-300 truncate" x-text="item.title"></p>
                                            <p class="text-[10px] text-zinc-500 truncate font-semibold" x-text="item.genres ? item.genres.join(' • ') : ''"></p>
                                        </div>
                                    </a>
                                </template>
                            </div>
                            <div class="p-2 border-t border-zinc-900 mt-2"><a :href="'/search?query=' + encodeURIComponent(query)" class="block w-full py-2.5 text-center bg-zinc-900 hover:bg-rose-600/10 border border-zinc-800 hover:border-rose-500/20 text-xs font-bold text-zinc-400 hover:text-rose-500 rounded-xl transition-all duration-300 shadow-sm">View all results</a></div>
                        </div>
                    </div>

                    <button @click="searchOpen = !searchOpen" class="p-2 text-zinc-400 hover:text-white rounded-lg sm:hidden"><i data-lucide="search" class="w-5 h-5"></i></button>

                    <div x-data="{ langOpen: false }" class="relative hidden md:block">
                        <button @click="langOpen = !langOpen" @click.away="langOpen = false" class="px-2 py-1.5 rounded-full text-sm lg:text-[17px] font-semibold text-white/90 hover:text-white transition-all duration-200 focus:outline-none inline-flex items-center gap-2">
                            <i data-lucide="globe" class="shrink-0 w-5 h-5 lg:w-6 lg:h-6"></i>
                            <span>{{ $siteLanguages->firstWhere('code', app()->getLocale())?->name ?? 'English' }}</span>
                            <i data-lucide="chevron-down" class="text-zinc-500 shrink-0" style="width: 13px; height: 13px;"></i>
                        </button>
                        <div x-show="langOpen" x-transition x-cloak class="dr-glass absolute right-0 mt-3 w-52 rounded-[20px] p-1.5 z-50 text-[13px] space-y-0.5">
                            @foreach($siteLanguages as $lang)
                            <a href="{{ url('/lang/' . $lang->code) }}" class="flex items-center justify-between px-3 py-2.5 text-white/80 hover:text-white hover:bg-white/[.07] rounded-[14px] transition-all duration-150 {{ app()->getLocale() === $lang->code ? 'bg-white/[.08] font-semibold' : '' }}" @if(app()->getLocale() === $lang->code) style="color: var(--accent-primary);" @endif>
                                <div class="flex items-center gap-2.5"><i data-lucide="globe" class="w-3.5 h-3.5 opacity-60 shrink-0"></i><span class="font-medium">{{ $lang->name }}</span></div>
                                @if(app()->getLocale() === $lang->code)<span class="w-1.5 h-1.5 rounded-full" style="background: var(--accent-primary);"></span>@endif
                            </a>
                            @endforeach
                        </div>
                    </div>

                    @guest
                        <a href="{{ route('login') }}" class="inline-flex h-9 lg:h-11 items-center px-5 lg:px-6 text-xs lg:text-[17px] font-bold text-white rounded-full transition-all shadow-lg hover:brightness-110" style="background: var(--accent-primary);">Sign In</a>
                    @else
                        <div x-data="{ userMenuOpen: false }" class="relative" @keydown.escape.window="userMenuOpen = false">
                            <button @click="userMenuOpen = !userMenuOpen" @click.away="userMenuOpen = false" :aria-expanded="userMenuOpen" aria-label="Account" class="flex items-center focus:outline-none">
                                <span class="relative inline-flex rounded-full transition" :class="userMenuOpen ? 'ring-2 ring-white/40' : 'ring-1 ring-white/15 hover:ring-white/35'">
                                    <img src="{{ $headerUser->avatar_url }}" alt="" class="w-8 h-8 lg:w-10 lg:h-10 rounded-full object-cover bg-zinc-800" @if($headerUser->isVip()) style="box-shadow: 0 0 0 2px #fbbf24;" @endif />
                                    @if($headerUser->isVip())
                                    <span class="absolute -top-1 -end-1 w-4 h-4 rounded-full flex items-center justify-center" style="background:#fbbf24; box-shadow:0 0 0 2px rgba(0,0,0,.7);"><i data-lucide="crown" class="w-2.5 h-2.5 text-white"></i></span>
                                    @endif
                                </span>
                            </button>
                            <div x-show="userMenuOpen" x-cloak style="display:none" x-transition class="dr-glass absolute end-0 top-full mt-3 w-[300px] origin-top-right rtl:origin-top-left rounded-[26px] p-2.5 z-50 text-[14px]">
                                <a href="{{ url('/my-account') }}" class="flex items-center gap-3 rounded-[18px] p-2.5 hover:bg-white/[.06] transition">
                                    <img src="{{ $headerUser->avatar_url }}" alt="" class="h-12 w-12 rounded-full object-cover bg-zinc-800 ring-1 ring-white/15">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <p class="truncate font-semibold text-white">{{ $headerUser->name }}</p>
                                            @if($headerUser->isVip())<span class="shrink-0 rounded-full bg-amber-400 px-1.5 py-px text-[10px] font-extrabold uppercase text-zinc-950">VIP</span>@endif
                                        </div>
                                        <p class="truncate text-[12px] text-white/50">{{ $headerUser->email }}</p>
                                    </div>
                                    <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-white/30 rtl:rotate-180"></i>
                                </a>
                                <div class="mt-1.5 flex items-center justify-between gap-3 rounded-[18px] px-3.5 py-3" style="background: linear-gradient(135deg, rgba(251,191,36,.16), rgba(251,191,36,.04)); box-shadow: inset 0 0 0 1px rgba(251,191,36,.18);">
                                    <div>
                                        <p class="text-[11px] font-medium text-amber-200/70">My Wallet</p>
                                        <p class="mt-0.5 flex items-center gap-1.5 text-[20px] font-bold leading-none text-white"><span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-black text-amber-950" style="background: linear-gradient(180deg,#fde047,#f59e0b);">¢</span>{{ num($headerUser->coins) }}</p>
                                    </div>
                                    <a href="{{ url('/wallet') }}" class="rounded-full bg-white px-4 py-1.5 text-[13px] font-bold text-zinc-950 transition hover:bg-zinc-200">Top Up</a>
                                </div>
                                <div class="mt-2 overflow-hidden rounded-[18px] bg-white/[.05]">
                                    <a href="{{ url('/earn-rewards') }}" class="dr-glass-row"><span class="dr-tile" style="background:linear-gradient(180deg,#fb923c,#f97316)"><i data-lucide="gift"></i></span><span class="flex-1">Earn rewards</span></a>
                                    <a href="{{ url('/invite') }}" class="dr-glass-row"><span class="dr-tile" style="background:linear-gradient(180deg,#f472b6,#e11d48)"><i data-lucide="user-plus"></i></span><span class="flex-1">Invite friends</span><i data-lucide="chevron-right" class="h-4 w-4 text-white/25 rtl:rotate-180"></i></a>
                                    <a href="{{ url('/history') }}" class="dr-glass-row dr-md-hide"><span class="dr-tile" style="background:linear-gradient(180deg,#a78bfa,#7c3aed)"><i data-lucide="history"></i></span><span class="flex-1">History</span><i data-lucide="chevron-right" class="h-4 w-4 text-white/25 rtl:rotate-180"></i></a>
                                    <a href="{{ url('/my-account') }}" class="dr-glass-row"><span class="dr-tile" style="background:linear-gradient(180deg,#9ca3af,#6b7280)"><i data-lucide="settings"></i></span><span class="flex-1">Profile Settings</span><i data-lucide="chevron-right" class="h-4 w-4 text-white/25 rtl:rotate-180"></i></a>
                                    <a href="{{ url('/support-tickets') }}" class="dr-glass-row"><span class="dr-tile" style="background:linear-gradient(180deg,#34d399,#059669)"><i data-lucide="headphones"></i></span><span class="flex-1">Help &amp; Support</span><i data-lucide="chevron-right" class="h-4 w-4 text-white/25 rtl:rotate-180"></i></a>
                                </div>
                                <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf<button type="submit" class="w-full rounded-[18px] bg-white/[.05] py-3 text-center text-[14px] font-semibold text-rose-400 transition hover:bg-rose-500/10">Sign Out</button></form>
                            </div>
                        </div>
                        <a href="{{ url('/wallet') }}" class="hidden md:inline-flex h-10 lg:h-11 items-center rounded-full px-5 lg:px-6 text-sm lg:text-[17px] font-bold text-white shadow-lg transition hover:brightness-110" style="background: var(--accent-primary);">Top Up</a>
                    @endguest

                    <button @click="mobileMenuOpen = !mobileMenuOpen" class="p-2 text-zinc-400 hover:text-white rounded-lg md:hidden focus:outline-none transition-transform active:scale-90">
                        <i x-show="!mobileMenuOpen" data-lucide="menu" class="w-5 h-5"></i>
                        <i x-show="mobileMenuOpen" x-cloak data-lucide="x" class="w-5 h-5" style="display: none;"></i>
                    </button>
                </div>
            </div>

            <div x-show="searchOpen" x-transition x-cloak class="py-3 border-t border-zinc-900 sm:hidden origin-top" style="display: none;">
                <div x-data="{ query: '', ajaxLoading: false, results: [], fetchResults() { if (this.query.trim().length < 2) { this.results = []; return; } this.ajaxLoading = true; fetch('/search?query=' + encodeURIComponent(this.query), { headers: { 'Accept': 'application/json' } }).then(res => res.json()).then(data => { if (data.status) this.results = data.data; this.ajaxLoading = false; }).catch(() => { this.ajaxLoading = false; }); } }" class="relative">
                    <form action="{{ url('/search') }}" method="GET" @submit="ajaxLoading = true">
                        <input type="text" name="query" x-model="query" @input.debounce.350ms="fetchResults" placeholder="Search drama..." class="w-full pl-10 pr-4 py-2 text-xs bg-zinc-900 border border-zinc-800 rounded-lg text-zinc-200 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition-all duration-300" autocomplete="off" />
                        <i x-show="!ajaxLoading" data-lucide="search" class="absolute left-3 top-2.5 w-4 h-4 text-zinc-500 pointer-events-none"></i>
                        <svg x-show="ajaxLoading" x-cloak class="animate-spin absolute left-3 top-2.5 w-4 h-4 text-rose-500" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </form>
                    <div x-show="query.trim().length >= 2" x-cloak class="absolute left-0 right-0 mt-2 rounded-xl shadow-2xl p-2.5 z-50 overflow-hidden" style="background-color: #0c0c0e !important; border: 1px solid #1f1f23 !important; display: none;">
                        <div class="px-2 py-1 border-b border-zinc-900 flex justify-between items-center text-[9px] text-zinc-500 font-semibold tracking-wide"><span>Quick Results</span><span x-show="ajaxLoading" class="text-rose-500 animate-pulse">Searching...</span></div>
                        <div class="max-h-48 overflow-y-auto divide-y divide-zinc-900/40 custom-scrollbar pr-1.5 pl-1.5">
                            <template x-if="!ajaxLoading && results.length === 0"><div class="p-3 text-center text-xs text-zinc-500 font-medium">No results found</div></template>
                            <template x-for="item in results" :key="item.id"><a :href="'/watch/' + item.slug" class="flex items-center gap-3 p-1.5 hover:bg-zinc-900/50 rounded-lg transition-all group"><img :src="item.poster_url" class="w-8 h-10 object-cover rounded-md border border-zinc-800" /><div class="flex-1 min-w-0 text-start"><p class="text-xs font-bold text-zinc-200 group-hover:text-rose-500 truncate" x-text="item.title"></p><p class="text-[9px] text-zinc-500 truncate mt-0.5" x-text="item.genres ? item.genres.join(' • ') : ''"></p></div></a></template>
                        </div>
                    </div>
                </div>
            </div>

            <div x-show="mobileMenuOpen" x-transition x-cloak class="py-4 border-t border-zinc-900 md:hidden space-y-2 text-sm text-zinc-400 origin-top" style="display: none;">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5 px-4 py-2 hover:text-white hover:bg-zinc-900 rounded-lg {{ $currentPath === '' ? 'text-white font-semibold bg-zinc-900' : '' }}"><i data-lucide="home" class="w-4 h-4 shrink-0"></i><span>Home</span></a>
                <a href="{{ url('/genres') }}" class="flex items-center gap-2.5 px-4 py-2 hover:text-white hover:bg-zinc-900 rounded-lg {{ $currentPath === 'genres' ? 'text-white font-semibold bg-zinc-900' : '' }}"><i data-lucide="layout-grid" class="w-4 h-4 shrink-0"></i><span>Categories</span></a>
                <a href="{{ url('/my-list') }}" class="flex items-center gap-2.5 px-4 py-2 hover:text-white hover:bg-zinc-900 rounded-lg {{ $currentPath === 'my-list' ? 'text-white font-semibold bg-zinc-900' : '' }}"><i data-lucide="bookmark" class="w-4 h-4 shrink-0"></i><span>My List</span></a>
                @auth
                <a href="{{ url('/history') }}" class="flex items-center gap-2.5 px-4 py-2 hover:text-white hover:bg-zinc-900 rounded-lg"><i data-lucide="history" class="w-4 h-4 shrink-0"></i><span>History</span></a>
                <a href="{{ url('/support-tickets') }}" class="flex items-center gap-2.5 px-4 py-2 hover:text-white hover:bg-zinc-900 rounded-lg"><i data-lucide="headphones" class="w-4 h-4 shrink-0"></i><span>Help &amp; Support</span></a>
                @endauth
                <div class="pt-3 mt-2 border-t border-zinc-900">
                    <div class="px-4 py-1 text-xs font-semibold text-zinc-500 uppercase tracking-wider flex items-center gap-2"><i data-lucide="globe" class="w-3.5 h-3.5 text-zinc-500"></i><span>Language</span></div>
                    <div class="flex flex-wrap gap-2 px-4 pt-2">
                        @foreach($siteLanguages as $lang)
                        <a href="{{ url('/lang/' . $lang->code) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all {{ app()->getLocale() === $lang->code ? 'text-white shadow-sm font-bold' : 'bg-zinc-900 text-zinc-400 hover:text-white hover:bg-zinc-800' }}" @if(app()->getLocale() === $lang->code) style="background: linear-gradient(135deg, var(--accent-primary) 0%, var(--primary-color-to, var(--accent-primary)) 100%); color: #ffffff;" @endif><span>{{ $lang->name }}</span>@if(app()->getLocale() === $lang->code)<i data-lucide="check" class="w-3.5 h-3.5 stroke-[2.5]"></i>@endif</a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </header>

    @include('layouts.partials.ad-slot', ['slot' => 'below_header'])
    @include('layouts.partials.vip-upsell')
    @if(ads_visible_for_user() && setting_enabled('custom_web_ads_status') && trim((string) setting('custom_web_ads_banner_code', '')) !== '')
    <div class="ad-slot ad-slot-custom-banner" data-ad-slot="custom_banner" style="max-width: 1120px; margin: 16px auto; padding: 0 16px; display: flex; justify-content: center; overflow: hidden;">
        {!! setting('custom_web_ads_banner_code') !!}
    </div>
    @endif

    <main class="flex-1">
        @if(session('success'))<div class="site-container pt-4"><div class="rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm font-semibold text-emerald-300">{{ session('success') }}</div></div>@endif
        @if(session('error'))<div class="site-container pt-4"><div class="rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm font-semibold text-rose-300">{{ session('error') }}</div></div>@endif
        @if($errors->any())<div class="site-container pt-4"><div class="rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm font-semibold text-rose-300">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div></div>@endif
        @yield('content')
    </main>

    @include('layouts.partials.ad-slot', ['slot' => 'above_footer'])

    <footer class="mt-12 border-t border-white/[.06] bg-[#0a0a0c] pt-14 pb-10 text-sm text-zinc-400">
        <div class="site-container grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
                    @if(setting_bool('show_site_logo', true))<span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-600" style="background: var(--accent-primary);"><i data-lucide="play" class="h-5 w-5 fill-white text-white"></i></span>@endif
                    <span class="text-3xl font-black tracking-tight text-white" dir="auto">{{ $appName }}</span>
                </a>
                <p class="mt-4 text-[13px] text-zinc-500" dir="ltr">&copy; {{ date('Y') }} {{ $appName }}. All rights reserved.</p>
                <div class="dr-social mt-8 flex flex-wrap items-center gap-3">
                    @if(setting('facebook_url'))<a href="{{ setting('facebook_url') }}" target="_blank" rel="noopener" class="hover:text-rose-500 transition-colors" title="Facebook"><svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M9 8h-3v4h3v12h5v-12h3.642l.358-4h-4v-1.667c0-.955.192-1.333 1.115-1.333h2.885v-5h-3.808c-3.596 0-5.192 1.583-5.192 4.615v3.385z"/></svg></a>@endif
                    @if(setting('instagram_url'))<a href="{{ setting('instagram_url') }}" target="_blank" rel="noopener" class="hover:text-rose-500 transition-colors" title="Instagram"><svg class="w-4 h-4 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>@endif
                    @if(setting('twitter_url'))<a href="{{ setting('twitter_url') }}" target="_blank" rel="noopener" class="hover:text-rose-500 transition-colors" title="X / Twitter"><svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg></a>@endif
                    @if(setting('youtube_url'))<a href="{{ setting('youtube_url') }}" target="_blank" rel="noopener" class="hover:text-rose-500 transition-colors" title="YouTube"><svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M23.498 6.163a3.003 3.003 0 0 0-2.11-2.11C19.518 3.545 12 3.545 12 3.545s-7.518 0-9.388.507a3.003 3.003 0 0 0-2.11 2.11C0 8.033 0 12 0 12s0 3.967.502 5.837a3.003 3.003 0 0 0 2.11 2.11c1.87.507 9.388.507 9.388.507s7.518 0 9.388-.507a3.003 3.003 0 0 0 2.11-2.11C24 15.967 24 12 24 12s0-3.967-.502-5.837zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg></a>@endif
                    @if(setting('tiktok_url'))<a href="{{ setting('tiktok_url') }}" target="_blank" rel="noopener" class="hover:text-rose-500 transition-colors" title="TikTok"><svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.33 6.33 0 0 0-.79-.05 6.34 6.34 0 0 0-6.34 6.34 6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.33-6.34V8.69a8.18 8.18 0 0 0 4.78 1.52V6.76a4.85 4.85 0 0 1-1.01-.07z"/></svg></a>@endif
                    @if(setting('snapchat_url'))<a href="{{ setting('snapchat_url') }}" target="_blank" rel="noopener" class="hover:text-rose-500 transition-colors" title="Snapchat"><svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 2C6.477 2 2 6.477 2 12c0 3.697 2.006 6.926 4.956 8.651-.083-.721-.215-1.824.048-2.604.183-.544.601-1.121 1.125-1.545-.003-.038-.007-.076-.011-.114-.069-.585-.127-1.122-.127-1.597 0-2.715 2.761-4.914 6.166-4.914 3.404 0 6.166 2.199 6.166 4.914 0 .475-.058 1.012-.127 1.597-.004.038-.008.076-.011.114.524.424.942 1.001 1.125 1.545.263.78.131 1.883.048 2.604C19.994 18.926 22 15.697 22 12c0-5.523-4.477-10-10-10zm-.899 17.189c-.236.717-1.326.894-2.081.444-.77-.466-1.181-1.365-.96-2.179.213-.791 1.292-.994 2.046-.548.733.43 1.171 1.312.995 2.283zm3.71-2.324c-.071.17-.237.401-.494.322-.264-.08-.368-.395-.294-.675.074-.281.268-.488.534-.417.25.062.338.357.254.77zm-.26-1.922c-.096.236-.329.52-.678.413-.354-.109-.48-.487-.389-.804.09-.319.35-.553.69-.448.323.095.473.459.377.839zm.021-.827c-.073.189-.288.398-.58.346-.307-.058-.412-.39-.321-.667.086-.265.297-.446.58-.395.261.045.406.337.321.716zm-.45-.238c-.054.066-.197.21-.385.201-.195-.012-.297-.183-.253-.312.044-.126.163-.232.354-.226.181.007.341.148.284.337zm-1.18-1.02c-.279-.027-.478.196-.468.505.01.31.227.53.506.516.283-.016.481-.22.476-.524-.005-.29-.215-.493-.514-.497zm-.154-1.338c-.143.135-.406.229-.663.118-.248-.104-.33-.394-.192-.542.134-.144.38-.22.619-.108.228.104.357.385.236.532z"/></svg></a>@endif
                    @if(setting('telegram_url'))<a href="{{ setting('telegram_url') }}" target="_blank" rel="noopener" class="hover:text-rose-500 transition-colors" title="Telegram"><svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg></a>@endif
                    @if(setting('whatsapp_number'))<a href="https://wa.me/{{ preg_replace('/\D/', '', setting('whatsapp_number')) }}" target="_blank" rel="noopener" class="hover:text-rose-500 transition-colors" title="WhatsApp"><svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg></a>@endif
                </div>
            </div>
            <div class="grid grid-cols-2 gap-10 sm:grid-cols-3 lg:col-span-7">
                <div>
                    <h4 class="mb-4 text-base font-semibold uppercase tracking-wide text-white">About</h4>
                    <ul class="space-y-3">
                        @foreach($footerPages as $page)
                        <li><a href="{{ url('/p/' . $page->slug) }}" class="hover:text-white">{{ $page->title }}</a></li>
                        @endforeach
                        <li><a href="{{ url('/genres') }}" class="hover:text-white">Categories</a></li>
                        <li><a href="{{ url('/advertise') }}" class="hover:text-white">Advertise with us</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="mb-4 text-base font-semibold uppercase tracking-wide text-white">Support</h4>
                    <ul class="space-y-3">
                        <li><a href="{{ url('/support-tickets') }}" class="hover:text-white">Contact Us</a></li>
                        <li><a href="mailto:{{ $supportEmail }}" class="hover:text-white break-all">{{ $supportEmail }}</a></li>
                    </ul>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <h4 class="mb-4 text-base font-semibold uppercase tracking-wide text-white">Download</h4>
                    <div class="flex flex-wrap items-start gap-4 sm:flex-col">
                        <div class="hidden sm:block rounded-xl bg-white p-2 [&_svg]:h-[132px] [&_svg]:w-[132px]" title="Scan to download the app">@include('layouts.partials.footer-qr')</div>
                        <div class="flex flex-wrap gap-2">
                            @if(setting('play_store_url'))<a href="{{ setting('play_store_url') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-white hover:border-white/30"><svg class="h-4 w-4 fill-current text-green-500" viewBox="0 0 24 24"><path d="M3.609 1.814L13.792 12 3.61 22.186a1.97 1.97 0 0 1-.61-1.393V3.207c0-.528.216-1.028.61-1.393zm11.39 8.98l2.946-2.946L3.609 1.814l11.39 8.98zm3.93 1.206l-2.723-1.554-2.414 2.414 2.414 2.414 2.723-1.554a1.976 1.976 0 0 0 0-3.72zm-3.93 1.206l-11.39 8.98 14.336-6.034-2.946-2.946z"/></svg><span class="text-xs font-semibold">Google Play</span></a>@endif
                            @if(setting('app_store_url'))<a href="{{ setting('app_store_url') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-white hover:border-white/30"><svg class="h-4 w-4 fill-current" viewBox="0 0 24 24"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.8-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg><span class="text-xs font-semibold">App Store</span></a>@endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <button type="button" x-data="{ show: false }" @scroll.window.passive="show = window.scrollY > 700" x-show="show" x-cloak x-transition.opacity @click="window.scrollTo({ top: 0, behavior: 'smooth' })" aria-label="Back to top" class="fixed bottom-6 end-6 z-40 inline-flex h-12 w-12 items-center justify-center rounded-full text-white shadow-xl hover:brightness-110" style="background: var(--accent-primary);">
        <i data-lucide="arrow-up" class="h-5 w-5"></i>
    </button>

    <div id="global-auth-modal" class="fixed inset-0 z-50 flex items-center justify-center hidden">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-md" onclick="closeGlobalAuthModal()"></div>
        <div class="bg-zinc-950 border border-zinc-800 rounded-3xl p-6 w-full max-w-sm mx-4 relative z-10 space-y-6 text-center shadow-2xl">
            <button onclick="closeGlobalAuthModal()" class="absolute top-4 right-4 text-zinc-500 hover:text-white transition-colors focus:outline-none"><i data-lucide="x" class="w-4 h-4"></i></button>
            <div class="space-y-4">
                <div class="bg-rose-600/10 border border-rose-500/20 rounded-full flex items-center justify-center text-rose-500 mx-auto shadow-sm flex-shrink-0" style="width: 56px; height: 56px; min-width: 56px; min-height: 56px;"><i data-lucide="user" class="w-6 h-6"></i></div>
                <h3 class="text-base font-extrabold text-white tracking-wide uppercase Outfit">Sign In Required</h3>
                <p id="global-auth-message" class="text-xs text-zinc-300 leading-relaxed font-semibold px-2"></p>
            </div>
            <div class="flex flex-col gap-2">
                <a href="{{ route('login') }}" class="w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-all shadow-md shadow-rose-600/20 text-center block">Sign In</a>
                <a href="{{ route('register') }}" class="w-full py-2.5 bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 text-zinc-300 text-xs font-bold rounded-xl transition-all text-center block">Create Account</a>
            </div>
        </div>
    </div>

    <div id="global-alert-modal" class="fixed inset-0 z-50 flex items-center justify-center hidden">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-md" onclick="closeGlobalAlertModal()"></div>
        <div class="bg-zinc-950 border border-zinc-800 rounded-3xl p-6 w-full max-w-sm mx-4 relative z-10 space-y-6 text-center shadow-2xl">
            <button onclick="closeGlobalAlertModal()" class="absolute top-4 right-4 text-zinc-500 hover:text-white transition-colors focus:outline-none"><i data-lucide="x" class="w-4 h-4"></i></button>
            <div class="bg-rose-600/10 border border-rose-500/20 rounded-full flex items-center justify-center text-rose-500 mx-auto shadow-sm flex-shrink-0" style="width: 56px; height: 56px; min-width: 56px; min-height: 56px;"><i data-lucide="info" class="w-6 h-6"></i></div>
            <p id="global-alert-message" class="text-xs text-zinc-200 leading-relaxed font-bold px-2"></p>
            <button type="button" onclick="closeGlobalAlertModal()" class="w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-all shadow-md shadow-rose-600/20 focus:outline-none">OK</button>
        </div>
    </div>

    <div id="cookie-consent-banner" class="cookie-banner-wrapper">
        <div class="cookie-banner-container">
            <div class="cookie-banner-content">
                <p class="cookie-banner-text">We use cookies and similar technologies to optimize your streaming experience, analyze website traffic, and deliver personalized content. By clicking "Accept All", you agree to the storing of cookies on your device in accordance with our <a href="{{ url('/p/privacy-policy') }}" class="cookie-policy-link">Privacy Policy</a> and <a href="{{ url('/p/terms-of-service') }}" class="cookie-policy-link">Terms of Service</a>.</p>
                <div class="cookie-banner-actions">
                    <button type="button" onclick="dismissCookieConsent('essential')" class="cookie-btn-secondary">Essential Only</button>
                    <button type="button" onclick="dismissCookieConsent('accepted')" class="cookie-btn-primary">Accept All</button>
                </div>
            </div>
        </div>
    </div>

    @php
        $pwaInstallEnabled = setting_bool('pwa_install_prompt_enabled', true);
        $pwaPushReady = setting_bool('web_push_enabled', false) && trim((string) setting('web_push_vapid_public', '')) !== '';
        $pwaPushPromptEnabled = $pwaPushReady && setting_bool('web_push_prompt_enabled', true);
    @endphp
    @if($pwaInstallEnabled)
    <div class="pwa-banner" id="pwa-install-banner" hidden role="dialog" aria-live="polite">
        <img src="{{ asset('pwa/icon-192.png') }}" alt="" class="pwa-banner-icon" width="44" height="44">
        <div class="pwa-banner-copy">
            <strong class="pwa-banner-title">{{ setting('pwa_install_title', 'Install ' . $appName) }}</strong>
            <span class="pwa-banner-text">{{ setting('pwa_install_text', 'Add ' . $appName . ' to your home screen — watch new episodes faster, even on the go.') }}</span>
            <span class="pwa-banner-hint" id="pwa-install-hint" hidden>{{ setting('pwa_install_ios_hint', 'Tap Share then “Add to Home Screen”.') }}</span>
        </div>
        <button type="button" class="pwa-banner-action" id="pwa-install-action">{{ setting('pwa_install_button', 'Install app') }}</button>
        <button type="button" class="pwa-banner-close" id="pwa-install-close" aria-label="Dismiss">&times;</button>
    </div>
    @endif
    @if($pwaPushPromptEnabled)
    <div class="pwa-banner" id="pwa-notify-banner" hidden role="dialog" aria-live="polite">
        <span class="pwa-banner-icon pwa-banner-icon--bell" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9a6 6 0 0 1 12 0c0 4 1.5 5.5 2 6H4c.5-.5 2-2 2-6Z"/><path d="M10 19a2.2 2.2 0 0 0 4 0"/></svg>
        </span>
        <div class="pwa-banner-copy">
            <strong class="pwa-banner-title">{{ setting('web_push_prompt_title', 'Never miss a new episode') }}</strong>
            <span class="pwa-banner-text">{{ setting('web_push_prompt_text', "Turn on notifications and we'll let you know when new dramas drop.") }}</span>
        </div>
        <button type="button" class="pwa-banner-action" id="pwa-notify-action">{{ setting('web_push_prompt_button', 'Enable notifications') }}</button>
        <button type="button" class="pwa-banner-close" id="pwa-notify-close" aria-label="Dismiss">&times;</button>
    </div>
    @endif
    <script>
        window.__pwa = {
            installEnabled: @json($pwaInstallEnabled),
            iosHint: @json(setting('pwa_install_ios_hint', 'Tap Share then “Add to Home Screen”.')),
            androidHint: @json(setting('pwa_install_android_hint', 'Open the browser menu (⋮) and tap Add to Home screen.')),
            pushPromptEnabled: @json($pwaPushPromptEnabled),
            vapidPublicKey: @json($pwaPushReady ? (string) setting('web_push_vapid_public', '') : ''),
            subscribeUrl: @json(url('/push/subscribe')),
            unsubscribeUrl: @json(url('/push/unsubscribe')),
        };
    </script>
    <script src="{{ asset('js/lucide.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => { if (window.lucide) window.lucide.createIcons(); });
        window.showAlert = (message) => { const m = document.getElementById('global-alert-message'); if (m) m.textContent = message; const modal = document.getElementById('global-alert-modal'); if (modal) { modal.classList.remove('hidden'); if (window.lucide) window.lucide.createIcons(); } };
        window.closeGlobalAlertModal = () => { const modal = document.getElementById('global-alert-modal'); if (modal) modal.classList.add('hidden'); };
        window.openAuthModal = (message) => { const m = document.getElementById('global-auth-message'); if (m) m.textContent = message || 'Create an account or sign in to save this drama to your watchlist, like episodes, and submit issue reports.'; const modal = document.getElementById('global-auth-modal'); if (modal) { modal.classList.remove('hidden'); if (window.lucide) window.lucide.createIcons(); } };
        window.closeGlobalAuthModal = () => { const modal = document.getElementById('global-auth-modal'); if (modal) modal.classList.add('hidden'); };
        window.initCookieConsent = () => { try { const consent = localStorage.getItem('cookie_consent'); if (!consent) { setTimeout(() => { const banner = document.getElementById('cookie-consent-banner'); if (banner) banner.classList.add('cookie-banner-visible'); }, 400); } } catch (e) {} };
        window.dismissCookieConsent = (type) => { try { localStorage.setItem('cookie_consent', type || 'accepted'); } catch (e) {} const banner = document.getElementById('cookie-consent-banner'); if (banner) banner.classList.remove('cookie-banner-visible'); };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.initCookieConsent); else window.initCookieConsent();

        window.toggleFavoriteHome = function(seriesId, btn) {
            if (!{{ auth()->check() ? 'true' : 'false' }}) {
                openAuthModal("Please sign in to add this drama to your watchlist.");
                return;
            }
            fetch('/series/' + seriesId + '/favorite', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
            }).then(res => res.json()).then(data => {
                if (data.status === 'success') {
                    const icon = btn.querySelector('i');
                    if (data.favorited) {
                        btn.classList.remove('bg-white/10', 'hover:bg-white/20', 'border-white/25', 'text-white');
                        btn.classList.add('bg-amber-500', 'hover:bg-amber-600', 'border-amber-600', 'text-zinc-950');
                        if (icon) icon.setAttribute('data-lucide', 'check');
                    } else {
                        btn.classList.remove('bg-amber-500', 'hover:bg-amber-600', 'border-amber-600', 'text-zinc-950');
                        btn.classList.add('bg-white/10', 'hover:bg-white/20', 'border-white/25', 'text-white');
                        if (icon) icon.setAttribute('data-lucide', 'plus');
                    }
                    if (window.lucide) window.lucide.createIcons();
                    if (window.showToast) window.showToast(data.favorited ? 'Added to My List' : 'Removed from My List');
                } else { showAlert(data.message || 'Unable to update watchlist.'); }
            }).catch(() => showAlert('Unable to update watchlist.'));
        };
    </script>
    <script>
        (function () {
            var cfg = window.__pwa || {};
            var standalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
            var hasStorage = true;
            try { localStorage.getItem('cookie_consent'); } catch (e) { hasStorage = false; }
            function dismissed(key) { try { return localStorage.getItem(key) === '1'; } catch (e) { return false; } }
            function dismiss(key) { try { localStorage.setItem(key, '1'); } catch (e) {} }
            function whenConsentResolved(callback) {
                if (!hasStorage) { callback(); return; }
                var read = function () { try { return localStorage.getItem('cookie_consent'); } catch (e) { return '1'; } };
                if (read()) { callback(); return; }
                var tries = 0;
                var timer = setInterval(function () {
                    if (read() || ++tries > 90) { clearInterval(timer); callback(); }
                }, 1000);
            }

            // ---- Install prompt ----
            var installBanner = document.getElementById('pwa-install-banner');
            var installHint = document.getElementById('pwa-install-hint');
            var installAction = document.getElementById('pwa-install-action');
            var installClose = document.getElementById('pwa-install-close');
            var deferredPrompt = null;
            var ua = navigator.userAgent || '';
            var isIos = /iphone|ipad|ipod/i.test(ua);
            var isAndroid = /android/i.test(ua);
            var isInApp = /(FBAN|FBAV|FB_IAB|Instagram|TikTok|Line\/|MicroMessenger|; wv\))/i.test(ua);
            function showInstall() { if (installBanner) installBanner.hidden = false; }
            function hideInstall() { if (installBanner) installBanner.hidden = true; }
            if (installBanner && cfg.installEnabled && !standalone && !dismissed('pwa_install_dismissed')) {
                var showManualInstall = function (hintText) {
                    if (installHint) { installHint.textContent = hintText || ''; installHint.hidden = !hintText; }
                    if (installAction) installAction.style.display = 'none';
                    showInstall();
                };
                var showNativeInstall = function () {
                    if (installHint) installHint.hidden = true;
                    if (installAction) installAction.style.display = '';
                    showInstall();
                };
                whenConsentResolved(function () {
                    if (isIos) { showManualInstall(cfg.iosHint); return; }
                    if (isInApp) { showManualInstall('Open this page in Chrome or Safari to install the app.'); return; }
                    window.addEventListener('beforeinstallprompt', function (event) {
                        event.preventDefault();
                        deferredPrompt = event;
                        showNativeInstall();
                    });
                    if (isAndroid) {
                        setTimeout(function () {
                            if (!deferredPrompt && !dismissed('pwa_install_dismissed')) { showManualInstall(cfg.androidHint); }
                        }, 4000);
                    }
                });
                window.addEventListener('appinstalled', function () { dismiss('pwa_install_dismissed'); hideInstall(); });
                if (installAction) {
                    installAction.addEventListener('click', function () {
                        if (!deferredPrompt) { return; }
                        deferredPrompt.prompt();
                        deferredPrompt.userChoice.then(function (choice) {
                            if (choice && choice.outcome === 'accepted') { dismiss('pwa_install_dismissed'); }
                            deferredPrompt = null;
                            hideInstall();
                        }).catch(function () { hideInstall(); });
                    });
                }
                if (installClose) {
                    installClose.addEventListener('click', function () { dismiss('pwa_install_dismissed'); hideInstall(); });
                }
            }

            // ---- Web push notification prompt ----
            var notifyBanner = document.getElementById('pwa-notify-banner');
            if (!notifyBanner || !cfg.pushPromptEnabled || !('Notification' in window) || !('serviceWorker' in navigator) || !cfg.vapidPublicKey) { return; }
            var notifyAction = document.getElementById('pwa-notify-action');
            var notifyClose = document.getElementById('pwa-notify-close');
            function csrfToken() { var meta = document.querySelector('meta[name=csrf-token]'); return meta ? meta.content : ''; }
            function base64ToBytes(value) {
                var padding = '='.repeat((4 - (value.length % 4)) % 4);
                var base64 = (value + padding).replace(/-/g, '+').replace(/_/g, '/');
                var raw = window.atob(base64);
                var bytes = new Uint8Array(raw.length);
                for (var i = 0; i < raw.length; i++) { bytes[i] = raw.charCodeAt(i); }
                return bytes;
            }
            function sendSubscription(subscription) {
                return fetch(cfg.subscribeUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                    body: JSON.stringify(subscription.toJSON())
                });
            }
            function sameServerKey(subscription, expected) {
                try {
                    var current = subscription.options && subscription.options.applicationServerKey;
                    if (!current) { return true; }
                    var bytes = new Uint8Array(current);
                    if (bytes.length !== expected.length) { return false; }
                    for (var i = 0; i < bytes.length; i++) { if (bytes[i] !== expected[i]) { return false; } }
                    return true;
                } catch (e) { return true; }
            }
            function subscribe() {
                var key = base64ToBytes(cfg.vapidPublicKey);
                return navigator.serviceWorker.ready.then(function (registration) {
                    return registration.pushManager.getSubscription().then(function (existing) {
                        if (existing && sameServerKey(existing, key)) { return existing; }
                        if (!existing) { return registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key }); }
                        // Subscription was created with an older VAPID key: replace it so pushes start working again.
                        return existing.unsubscribe().catch(function () {}).then(function () {
                            return registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key });
                        });
                    });
                }).then(function (subscription) {
                    return sendSubscription(subscription).then(function () { return subscription; });
                });
            }
            function hideNotify() { notifyBanner.hidden = true; }
            if (Notification.permission === 'granted') {
                subscribe().catch(function () {});
                return;
            }
            if (Notification.permission !== 'default' || dismissed('pwa_notify_dismissed')) { return; }
            whenConsentResolved(function () { notifyBanner.hidden = false; });
            if (notifyAction) {
                notifyAction.addEventListener('click', function () {
                    var done = function (permission) {
                        if (permission !== 'granted') { dismiss('pwa_notify_dismissed'); hideNotify(); return; }
                        subscribe().then(function () {
                            hideNotify();
                            if (window.showToast) { window.showToast('Notifications enabled'); }
                        }).catch(function () { hideNotify(); });
                    };
                    try {
                        var result = Notification.requestPermission(done);
                        if (result && typeof result.then === 'function') { result.then(done).catch(function () { hideNotify(); }); }
                    } catch (e) { hideNotify(); }
                });
            }
            if (notifyClose) {
                notifyClose.addEventListener('click', function () { dismiss('pwa_notify_dismissed'); hideNotify(); });
            }
        })();
    </script>
    @if(ads_visible_for_user() && setting_enabled('adnet_popunder_status') && trim((string) setting('adnet_popunder_code', '')) !== '')
    <script>
        (function () {
            try {
                if (sessionStorage.getItem('vs_popunder_seen')) { return; }
                sessionStorage.setItem('vs_popunder_seen', '1');
            } catch (e) {}
            document.write(@json(setting('adnet_popunder_code', '')));
        })();
    </script>
    @endif
    @yield('scripts')
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' }).catch(() => {});
            });
        }
    </script>
</body>
</html>
