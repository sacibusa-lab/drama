<!DOCTYPE html>
<html lang="en" data-theme-default="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $appName }} - Enterprise Control Panel</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset_url(setting('favicon', 'storage/settings/xGh6tHt7tDi4u4Qd54e5VVL3sSZcI2Md1uzstOeZ.svg')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script>
        (() => { const mode = localStorage.getItem('theme') || 'light'; const isDark = mode === 'dark'; document.documentElement.classList.toggle('dark', isDark); document.documentElement.style.backgroundColor = isDark ? '#09090b' : '#ffffff'; document.documentElement.style.color = isDark ? '#fafafa' : '#09090b'; })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @php echo file_get_contents(resource_path('views/layouts/partials/admin-style.css')); @endphp
    </style>
    @yield('head')
</head>
<body class="admin-ui font-sans antialiased min-h-screen">
@php
    $adminUser = auth()->user();
    $notifUser = \App\Models\User::find(1) ?? $adminUser;
    $adminUnread = $notifUser->unreadNotifications()->count();
    $adminRecent = $notifUser->notifications()->latest()->take(5)->get();
    $openTicketsCount = \App\Models\SupportTicket::where('status', 'open')->count();
    $path = trim(request()->path(), '/');
    $is = fn (...$patterns) => request()->is(...$patterns);
@endphp
<div x-data="{ sidebarOpen: false }" x-init="const isDesktop = () => !!(window.matchMedia && window.matchMedia('(min-width: 1024px)').matches); sidebarOpen = isDesktop() ? true : false; window.addEventListener('resize', () => { sidebarOpen = isDesktop(); });" class="flex min-h-screen overflow-x-hidden" x-cloak>
    <style>
        @keyframes bellWobble { 0%, 100% { transform: rotate(0deg); } 15% { transform: rotate(18deg); } 30% { transform: rotate(-18deg); } 45% { transform: rotate(12deg); } 60% { transform: rotate(-12deg); } 75% { transform: rotate(6deg); } 85% { transform: rotate(-6deg); } }
        .animate-bell-wobble { animation: bellWobble 2s infinite ease-in-out; transform-origin: top center; display: inline-block; }
    </style>
    <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-35 bg-slate-900/60 backdrop-blur-xs lg:hidden" x-transition x-cloak></div>
    <aside class="fixed inset-y-0 left-0 z-40 w-64 border-r border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 flex flex-col h-screen shrink-0 transform transition-transform duration-150 ease-out -translate-x-full will-change-transform lg:static lg:translate-x-0 lg:flex lg:transform-none lg:transition-none lg:h-auto lg:min-h-screen" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" x-cloak>
        <div class="h-16 px-4 flex items-center justify-between shrink-0">
            <a href="{{ url('/dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 hover:bg-zinc-200/50 dark:hover:bg-zinc-800/60 transition-colors">
                <div><span class="font-bold text-zinc-950 dark:text-zinc-50 tracking-tight text-base block leading-tight">{{ $appName }}</span><span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-zinc-500 dark:text-zinc-400 mt-0.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Admin Console</span></div>
            </a>
            <button type="button" @click="sidebarOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-zinc-800 lg:hidden"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <nav class="flex-1 px-3 pb-4 space-y-0.5 overflow-y-auto lg:overflow-y-visible scrollbar-thin">
            @php
                $navGroups = [
                    'Overview' => [
                        ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'url' => url('/dashboard'), 'active' => $is('dashboard')],
                    ],
                    'Content Manager' => [
                        ['label' => 'Drama Shorts', 'icon' => 'clapperboard', 'url' => url('/series'), 'active' => $is('series', 'series/*')],
                        ['label' => 'Categories & Genres', 'icon' => 'folder-tree', 'url' => url('/categories'), 'active' => $is('categories', 'categories/*')],
                        ['label' => 'Media File Manager', 'icon' => 'folder-open', 'url' => url('/media'), 'active' => $is('media', 'media/*')],
                        ['label' => 'Manage Pages', 'icon' => 'files', 'url' => url('/pages'), 'active' => $is('pages', 'pages/*')],
                    ],
                    'Users & Access' => [
                        ['label' => 'User Accounts', 'icon' => 'users', 'url' => url('/users'), 'active' => $is('users', 'users/*')],
                        ['label' => 'Roles & Permissions', 'icon' => 'shield-check', 'url' => url('/roles'), 'active' => $is('roles', 'roles/*')],
                    ],
                    'Communications' => [
                        ['label' => 'Support Tickets', 'icon' => 'life-buoy', 'url' => url('/admin/support-tickets'), 'active' => $is('admin/support-tickets', 'admin/support-tickets/*'), 'badge' => $openTicketsCount],
                        ['label' => 'Push Notifications', 'icon' => 'bell-ring', 'url' => url('/settings/push-notifications'), 'active' => $is('settings/push-notifications', 'settings/push-notifications/*')],
                        ['label' => 'Episode Reports', 'icon' => 'flag', 'url' => url('/settings/episode-reports'), 'active' => $is('settings/episode-reports', 'settings/episode-reports/*')],
                    ],
                    'Monetization' => [
                        ['label' => 'Series Analytics', 'icon' => 'trending-up', 'url' => url('/analytics/series'), 'active' => $is('analytics/series', 'analytics/*')],
                        ['label' => 'Monetization Settings', 'icon' => 'badge-dollar-sign', 'url' => url('/payments/settings'), 'active' => $is('payments/settings')],
                        ['label' => 'Ad Placements', 'icon' => 'layout-template', 'url' => url('/payments/ad-placements'), 'active' => $is('payments/ad-placements')],
                        ['label' => 'Rewards System', 'icon' => 'gift', 'url' => url('/payments/rewards'), 'active' => $is('payments/rewards', 'payments/rewards/*')],
                        ['label' => 'Invite Friends', 'icon' => 'user-plus', 'url' => url('/payments/referrals'), 'active' => $is('payments/referrals')],
                        ['label' => 'Payment Gateways', 'icon' => 'credit-card', 'url' => url('/payments/gateways'), 'active' => $is('payments/gateways', 'payments/gateways/*')],
                        ['label' => 'Coin Packages', 'icon' => 'coins', 'url' => url('/payments/coin-packages'), 'active' => $is('payments/coin-packages', 'payments/coin-packages/*')],
                        ['label' => 'Membership Packages', 'icon' => 'crown', 'url' => url('/payments/membership-packages'), 'active' => $is('payments/membership-packages', 'payments/membership-packages/*')],
                        ['label' => 'Orders', 'icon' => 'receipt-text', 'url' => url('/payments/orders'), 'active' => $is('payments/orders', 'payments/orders/*')],
                        ['label' => 'Sponsorships', 'icon' => 'handshake', 'url' => url('/payments/sponsorships'), 'active' => $is('payments/sponsorships', 'payments/sponsorships/*')],
                    ],
                    'System Settings' => [
                        ['label' => 'App Configurations', 'icon' => 'settings', 'url' => url('/settings'), 'active' => $is('settings')],
                        ['label' => 'Mobile App Settings', 'icon' => 'smartphone', 'url' => url('/settings/mobile'), 'active' => $is('settings/mobile', 'settings/mobile/*')],
                        ['label' => 'Language Settings', 'icon' => 'languages', 'url' => url('/settings/languages'), 'active' => $is('settings/languages', 'settings/languages/*')],
                        ['label' => 'Backup & Restore', 'icon' => 'database-backup', 'url' => url('/settings/backup'), 'active' => $is('settings/backup', 'settings/backup/*')],
                        ['label' => 'Storage Settings', 'icon' => 'hard-drive', 'url' => url('/settings/storage'), 'active' => $is('settings/storage', 'settings/storage/*')],
                        ['label' => 'Activity Audit Logs', 'icon' => 'clipboard-list', 'url' => url('/activity-logs'), 'active' => $is('activity-logs', 'activity-logs/*')],
                        ['label' => 'System Operational Status', 'icon' => 'activity', 'url' => url('/system-status'), 'active' => $is('system-status')],
                    ],
                ];
            @endphp
            @foreach($navGroups as $group => $items)
            <div class="px-3 py-1 text-xs font-medium text-zinc-500 dark:text-zinc-500">{{ $group }}</div>
            @foreach($items as $item)
            <a href="{{ $item['url'] }}" @click="sidebarOpen = false" class="flex items-center justify-between gap-2 px-2.5 py-1.5 text-[13.5px] rounded-md transition-colors {{ $item['active'] ? 'bg-zinc-200/60 text-zinc-950 dark:bg-zinc-800 dark:text-zinc-50 font-medium' : 'text-zinc-600 dark:text-zinc-400 hover:bg-zinc-200/50 dark:hover:bg-zinc-800/60 hover:text-zinc-950 dark:hover:text-zinc-50' }}">
                <span class="flex items-center gap-2.5"><i data-lucide="{{ $item['icon'] }}" class="w-4 h-4"></i><span>{{ $item['label'] }}</span></span>
                @if(!empty($item['badge']))<span class="ml-auto inline-flex items-center justify-center rounded-full bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 px-2 py-0.5 text-[10px] font-semibold">{{ $item['badge'] }}</span>@endif
            </a>
            @endforeach
            @endforeach
        </nav>
        <div class="p-4 border-t border-slate-200 dark:border-zinc-700/70 bg-slate-50/50 dark:bg-zinc-800/30 shrink-0">
            <div class="flex items-center justify-between">
                <a href="{{ url('/profile') }}" @click="sidebarOpen = false" class="flex items-center gap-3 group overflow-hidden">
                    <img src="{{ $adminUser->avatar_url }}" alt="{{ $adminUser->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-zinc-700" />
                    <div class="truncate"><div class="text-xs font-semibold text-slate-900 dark:text-zinc-100 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 truncate">{{ $adminUser->name }}</div><div class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $adminUser->role === 'super_admin' ? 'Super Admin' : ucfirst($adminUser->role) }}</div></div>
                </a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" title="Logout" class="p-2 text-slate-400 hover:text-rose-600 dark:text-zinc-500 dark:hover:text-rose-400 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors"><i data-lucide="log-out" class="w-4 h-4"></i></button></form>
            </div>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="glass-header h-14 sticky top-0 z-20 flex items-center justify-between px-4 md:px-6">
            <div class="flex items-center gap-3">
                <button type="button" @click="sidebarOpen = true" class="w-9 h-9 inline-flex items-center justify-center text-zinc-600 dark:text-zinc-300 hover:text-zinc-950 dark:hover:text-white hover:bg-zinc-100 dark:hover:bg-zinc-800 rounded-md transition-colors lg:hidden" title="Open menu"><i data-lucide="menu" class="w-5 h-5"></i></button>
                <button @click="$store.cmdMenu.open()" class="flex items-center gap-2 h-9 px-3 text-sm text-zinc-500 dark:text-zinc-400 bg-zinc-50 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 hover:bg-zinc-100 dark:hover:bg-zinc-800 rounded-md shadow-xs transition-colors w-56 md:w-72"><i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 dark:text-zinc-500"></i><span class="truncate">Search...</span><kbd class="ml-auto px-1.5 h-5 inline-flex items-center text-[10px] font-medium font-mono text-zinc-500 bg-zinc-100 dark:bg-zinc-800 dark:text-zinc-400 rounded border border-zinc-200 dark:border-zinc-700">⌘K</kbd></button>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ url('/') }}" target="_blank" class="w-9 h-9 inline-flex items-center justify-center text-zinc-600 dark:text-zinc-300 hover:text-zinc-950 dark:hover:text-white hover:bg-zinc-100 dark:hover:bg-zinc-800 rounded-md transition-colors" title="View Public Website"><i data-lucide="globe" class="w-4 h-4"></i></a>
                <button @click="$store.theme.toggle()" class="w-9 h-9 inline-flex items-center justify-center text-zinc-600 dark:text-zinc-300 hover:text-zinc-950 dark:hover:text-white hover:bg-zinc-100 dark:hover:bg-zinc-800 rounded-md transition-colors" title="Toggle theme"><template x-if="$store.theme.mode === 'dark'"><i data-lucide="sun" class="w-4 h-4"></i></template><template x-if="$store.theme.mode === 'light'"><i data-lucide="moon" class="w-4 h-4"></i></template></button>
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="w-9 h-9 inline-flex items-center justify-center text-zinc-600 dark:text-zinc-300 hover:text-zinc-950 dark:hover:text-white hover:bg-zinc-100 dark:hover:bg-zinc-800 rounded-md transition-colors relative"><i data-lucide="bell" class="w-4 h-4"></i>@if($adminUnread > 0)<span class="absolute top-1.5 right-1.5 w-2 h-2 bg-red-500 rounded-full ring-2 ring-white dark:ring-zinc-950"></span>@endif</button>
                    <div x-show="open" @click.away="open = false" x-transition x-cloak class="absolute right-0 mt-2 w-80 bg-white dark:bg-zinc-950 rounded-lg shadow-md border border-zinc-200 dark:border-zinc-800 py-1 z-50">
                        <div class="px-4 py-2 border-b border-slate-200 dark:border-zinc-800 flex items-center justify-between"><span class="text-xs font-bold text-slate-900 dark:text-zinc-100 uppercase tracking-wider">Notifications</span><span class="text-[10px] font-semibold bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 px-2 py-0.5 rounded-full">{{ $adminUnread }} Unread</span></div>
                        <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 dark:divide-zinc-800/50">
                            @foreach($adminRecent as $notif)
                            @php $nd = $notif->data; @endphp
                            <div class="px-4 py-3 hover:bg-slate-50 dark:hover:bg-zinc-800/50 transition-colors {{ $notif->read_at ? '' : 'font-semibold' }}"><div class="text-xs text-slate-900 dark:text-zinc-100">{{ $nd['title'] ?? 'Notification' }}</div><div class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $nd['body'] ?? '' }}</div><div class="text-[10px] text-slate-400 dark:text-zinc-500 mt-1">{{ $notif->created_at->diffForHumans() }}</div></div>
                            @endforeach
                        </div>
                        <div class="px-4 py-2 border-t border-slate-200 dark:border-zinc-800 text-center"><a href="{{ url('/notifications') }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">View All Notifications</a></div>
                    </div>
                </div>
                <div class="h-5 w-px bg-zinc-200 dark:bg-zinc-800"></div>
                <a href="{{ url('/profile') }}" class="flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-zinc-300 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"><img src="{{ $adminUser->avatar_url }}" class="w-7 h-7 rounded-full object-cover border border-slate-200 dark:border-zinc-700" /><span class="hidden sm:inline-block">{{ $adminUser->name }}</span></a>
            </div>
        </header>

        <main class="flex-1 p-6 md:p-8 max-w-7xl w-full mx-auto">
            @if(session('success'))<div class="mb-4 rounded-xl border border-emerald-500/30 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-3 text-sm font-semibold text-emerald-700 dark:text-emerald-300">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="mb-4 rounded-xl border border-rose-500/30 bg-rose-50 dark:bg-rose-950/30 px-4 py-3 text-sm font-semibold text-rose-700 dark:text-rose-300">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="mb-4 rounded-xl border border-rose-500/30 bg-rose-50 dark:bg-rose-950/30 px-4 py-3 text-sm font-semibold text-rose-700 dark:text-rose-300">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
            @yield('content')
        </main>
    </div>
</div>

<div x-data="{ query: '', results: [], loading: false, search() { if (!this.query.trim()) { this.results = []; return; } this.loading = true; fetch('{{ url('/global-search') }}?q=' + encodeURIComponent(this.query), { headers: { 'Accept': 'application/json' } }).then(r => r.json()).then(data => { this.results = data; this.loading = false; }).catch(() => { this.loading = false; }); } }" x-show="$store.cmdMenu.isOpen" @keydown.escape.window="$store.cmdMenu.close()" class="fixed inset-0 z-50 flex items-start justify-center pt-[12vh] px-4" style="display:none;">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="$store.cmdMenu.close()"></div>
    <div class="relative w-full max-w-xl bg-white dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-2xl overflow-hidden" x-init="$watch('$store.cmdMenu.isOpen', v => { if (v) $nextTick(() => $refs.searchInput.focus()) })">
        <div class="flex items-center border-b border-slate-200 dark:border-zinc-800">
            <i data-lucide="search" class="w-4 h-4 ml-4 text-slate-400"></i>
            <input x-ref="searchInput" x-model="query" @input.debounce.250ms="search()" type="text" placeholder="Search users, categories, settings or pages... (Esc to close)" class="w-full px-3 py-4 bg-transparent text-sm text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 focus:outline-none" />
            <button @click="$store.cmdMenu.close()" class="mr-3 px-2 py-1 text-[10px] font-bold rounded border border-slate-200 dark:border-zinc-800 text-slate-500">ESC</button>
        </div>
        <div class="max-h-80 overflow-y-auto p-2">
            <div x-show="loading" class="p-6 text-center text-xs text-slate-500">Searching database...</div>
            <template x-if="!loading && query.trim().length > 1 && results.length === 0"><div class="p-6 text-center text-xs text-slate-500">No results found for "<span x-text="query"></span>"</div></template>
            <template x-for="item in results" :key="item.url + item.title">
                <a :href="item.url" @click="$store.cmdMenu.close()" class="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-slate-50 dark:hover:bg-zinc-900">
                    <span class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500"><i :data-lucide="item.icon || 'search'" class="w-4 h-4"></i></span>
                    <span class="min-w-0 flex-1"><span class="block text-sm font-semibold text-slate-900 dark:text-zinc-100 truncate" x-text="item.title"></span><span class="block text-[11px] text-slate-500 truncate" x-text="item.subtitle"></span></span>
                    <span class="text-[10px] font-semibold text-slate-400" x-text="item.type"></span>
                </a>
            </template>
            <div x-show="query.trim().length <= 1" class="p-2">
                <div class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Quick Navigation</div>
                <a href="{{ url('/dashboard') }}" @click="$store.cmdMenu.close()" class="block rounded-lg px-3 py-2 text-sm text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-900">Dashboard Home</a>
                <a href="{{ url('/users') }}" @click="$store.cmdMenu.close()" class="block rounded-lg px-3 py-2 text-sm text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-900">User Management</a>
                <a href="{{ url('/categories') }}" @click="$store.cmdMenu.close()" class="block rounded-lg px-3 py-2 text-sm text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-900">Category Management</a>
                <a href="{{ url('/settings') }}" @click="$store.cmdMenu.close()" class="block rounded-lg px-3 py-2 text-sm text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-900">App Settings</a>
            </div>
        </div>
    </div>
</div>

<div class="fixed top-4 right-4 z-[9999] space-y-2" x-data>
    <template x-for="t in $store.toast.toasts" :key="t.id">
        <div class="rounded-xl px-4 py-3 text-sm font-semibold shadow-lg border bg-white dark:bg-zinc-900 text-slate-900 dark:text-zinc-100" :class="t.type === 'error' ? 'border-rose-500/40' : 'border-emerald-500/40'" x-text="t.message"></div>
    </template>
</div>
@yield('scripts')
</body>
</html>
