@extends('layouts.admin')
@section('title', 'App Settings - ' . $appName)
@section('content')

                <nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/') }}/dashboard" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">App Settings</span>
                <span class="hidden sm:inline">App Settings</span>
            </span>
            </nav>

        <style>
        .dr-settings-toggle-track {
            width: 36px;
            height: 20px;
            background: #e2e8f0;
            border: 1px solid #cbd5e1;
            border-radius: 9999px;
            position: relative;
            transition: background-color 160ms ease, border-color 160ms ease;
        }
        .dr-settings-toggle-track::after {
            content: '';
            position: absolute;
            top: 1px;
            left: 1px;
            width: 16px;
            height: 16px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 9999px;
            transition: transform 160ms ease, border-color 160ms ease;
        }
        .dr-settings-toggle-input:focus-visible + .dr-settings-toggle-track {
            outline: 2px solid rgba(16, 185, 129, 0.35);
            outline-offset: 2px;
        }
        .dr-settings-toggle-input:checked + .dr-settings-toggle-track {
            background: #059669;
            border-color: #059669;
        }
        .dr-settings-toggle-input:checked + .dr-settings-toggle-track::after {
            transform: translateX(16px);
            border-color: #ffffff;
        }
        [dir="rtl"] .dr-settings-toggle-input:checked + .dr-settings-toggle-track::after {
            transform: translateX(-16px);
        }
        .dark .dr-settings-toggle-track {
            background: #27272a;
            border-color: #3f3f46;
        }
        .dark .dr-settings-toggle-track::after {
            border-color: #3f3f46;
        }
        .dark .dr-settings-toggle-input:checked + .dr-settings-toggle-track {
            background: #059669;
            border-color: #059669;
        }
    </style>

    <div x-data='{
        activeTab: (new URLSearchParams(window.location.search).get("tab")) || localStorage.getItem("dr_settings_active_tab") || "general",
        adsSubTab: (new URLSearchParams(window.location.search).get("adsSubTab")) || "web",
        adsPlatform: (new URLSearchParams(window.location.search).get("adsPlatform")) || "android",
        webAdsMode: {!! json_encode((string) setting('web_ads_mode', 'disabled')) !!},
        setTab(tab) {
            this.activeTab = tab;
            localStorage.setItem("dr_settings_active_tab", tab);
            const url = new URL(window.location);
            url.searchParams.set("tab", tab);
            window.history.replaceState({}, "", url);
        }
    }'
    x-init='
        const validTabs = ["general", "seo", "authentication", "social", "smtp", "firebase", "ads", "ai", "pwa"];
        if (!validTabs.includes(activeTab)) activeTab = "general";
        const url = new URL(window.location);
        if (url.searchParams.get("tab") !== activeTab) {
            url.searchParams.set("tab", activeTab);
            window.history.replaceState({}, "", url);
        }
        window.addEventListener("popstate", () => {
            const t = new URLSearchParams(window.location.search).get("tab");
            if (t && validTabs.includes(t)) activeTab = t;
        });
    '
    class="space-y-6 max-w-5xl">
        <!-- Header -->
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Application Settings</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure global application parameters, SEO metadata, API keys, AI models, and server connections.</p>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex items-center gap-2 border-b border-slate-200 dark:border-zinc-800 overflow-x-auto pb-px">
            <button type="button" 
                    @click="setTab('general')" 
                    :class="activeTab === 'general' ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 font-medium'" 
                    class="px-4 py-2.5 text-xs transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i data-lucide="sliders" class="w-4 h-4" :class="activeTab === 'general' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-zinc-500'"></i> 
                <span>General Settings</span>
            </button>

            <button type="button" 
                    @click="setTab('seo')" 
                    :class="activeTab === 'seo' ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 font-medium'" 
                    class="px-4 py-2.5 text-xs transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i data-lucide="globe" class="w-4 h-4" :class="activeTab === 'seo' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-zinc-500'"></i> 
                <span>SEO & Meta</span>
            </button>

            <button type="button" 
                    @click="setTab('ai')" 
                    :class="activeTab === 'ai' ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 font-medium'" 
                    class="px-4 py-2.5 text-xs transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i data-lucide="sparkles" class="w-4 h-4" :class="activeTab === 'ai' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-zinc-500'"></i> 
                <span>AI & Models</span>
            </button>

            <button type="button" 
                    @click="setTab('authentication')" 
                    :class="activeTab === 'authentication' ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 font-medium'" 
                    class="px-4 py-2.5 text-xs transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i data-lucide="shield" class="w-4 h-4" :class="activeTab === 'authentication' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-zinc-500'"></i> 
                <span>Authentication</span>
            </button>

            <button type="button" 
                    @click="setTab('social')" 
                    :class="activeTab === 'social' ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 font-medium'" 
                    class="px-4 py-2.5 text-xs transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i data-lucide="share-2" class="w-4 h-4" :class="activeTab === 'social' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-zinc-500'"></i> 
                <span>Social Media</span>
            </button>

            <button type="button" 
                    @click="setTab('smtp')" 
                    :class="activeTab === 'smtp' ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 font-medium'" 
                    class="px-4 py-2.5 text-xs transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i data-lucide="mail" class="w-4 h-4" :class="activeTab === 'smtp' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-zinc-500'"></i> 
                <span>SMTP Mail Server</span>
            </button>

            <button type="button" 
                    @click="setTab('firebase')" 
                    :class="activeTab === 'firebase' ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 font-medium'" 
                    class="px-4 py-2.5 text-xs transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i data-lucide="flame" class="w-4 h-4" :class="activeTab === 'firebase' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-zinc-500'"></i> 
                <span>Firebase Push API</span>
            </button>

            <button type="button" 
                    @click="setTab('ads')" 
                    :class="activeTab === 'ads' ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 font-medium'" 
                    class="px-4 py-2.5 text-xs transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i data-lucide="megaphone" class="w-4 h-4" :class="activeTab === 'ads' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-zinc-500'"></i> 
                <span>Ads Management</span>
            </button>
            <button type="button"
                    @click="setTab('pwa')"
                    :class="activeTab === 'pwa' ? 'text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 font-medium'"
                    class="px-4 py-2.5 text-xs transition-all flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i data-lucide="smartphone" class="w-4 h-4" :class="activeTab === 'pwa' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-zinc-500'"></i>
                <span>Web App (PWA)</span>
            </button>
        </div>

        <!-- General Tab -->
        @include('admin.settings.partials.general-tab')

        <!-- SEO Tab -->
        @include('admin.settings.partials.seo-tab')

        @include('admin.settings.partials.authentication-tab')

        <!-- Social Tab -->
        @include('admin.settings.partials.social-tab')

        <!-- SMTP Tab -->
        @include('admin.settings.partials.smtp-tab')

        <!-- Firebase Tab -->
        @include('admin.settings.partials.firebase-tab')

        <!-- Ads Tab -->
        @include('admin.settings.partials.ads-tab')

        <!-- AI & Intelligence Tab -->
        @include('admin.settings.partials.ai-tab')

        <!-- Web App (PWA) Tab -->
        @include('admin.settings.partials.pwa-tab')
    </div>
@endsection
