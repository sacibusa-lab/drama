@extends('layouts.admin')
@section('title', 'App Settings - ' . $appName)
@section('content')
@php
    $tabs = ['general' => 'General Settings', 'seo' => 'SEO & Meta', 'ai' => 'AI & Models', 'authentication' => 'Authentication', 'social' => 'Social Media', 'smtp' => 'SMTP Mail Server', 'firebase' => 'Firebase Push API', 'ads' => 'Ads Management'];
    $presets = [
        ['Reel Ember', '#e11d48', '#f97316'], ['Sunset Blaze', '#f97316', '#ef4444'], ['Neon Cyber', '#8b5cf6', '#06b6d4'],
        ['Royal Indigo', '#6366f1', '#8b5cf6'], ['Ocean Cyan', '#0891b2', '#06b6d4'], ['Emerald Aurora', '#10b981', '#14b8a6'],
        ['Crimson Gold', '#dc2626', '#f59e0b'], ['Dark Velvet', '#7c3aed', '#db2777'], ['Sunfire', '#f59e0b', '#ef4444'],
    ];
    $colorOptions = ['#e11d48' => 'Reel Crimson (default)', '#f43f5e' => 'Rose', '#6366f1' => 'Indigo', '#8b5cf6' => 'Violet', '#3b82f6' => 'Blue', '#0ea5e9' => 'Sky Blue', '#06b6d4' => 'Cyan', '#10b981' => 'Emerald', '#f59e0b' => 'Amber', '#f97316' => 'Orange', '#dc2626' => 'Crimson', '#ec4899' => 'Pink', '#a855f7' => 'Purple'];
    $ai = setting('ai_provider', 'gemini');
    $statusSelect = function ($name, $label = null) {
        $val = (string) setting($name, '0');
        $enabled = in_array($val, ['1', 'enabled', 'active', 'on'], true);
        return '<select name="' . e($name) . '" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="1"' . ($enabled ? ' selected' : '') . '>Enabled</option><option value="0"' . (!$enabled ? ' selected' : '') . '>Disabled</option></select>';
    };
@endphp
<div x-data="{ activeTab: (() => { const t = new URLSearchParams(window.location.search).get('tab'); return @js(array_keys($tabs)).includes(t) ? t : 'general'; })() }" class="max-w-6xl mx-auto space-y-6 pb-16">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / App Settings</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">App Settings</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Application Settings</p>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure global application parameters, SEO metadata, API keys, AI models, and server connections.</p>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach($tabs as $key => $label)
        <button type="button" @click="activeTab = '{{ $key }}'; history.replaceState(null, '', '?tab={{ $key }}')" class="px-3.5 py-2 rounded-lg text-xs font-semibold border transition-colors" :class="activeTab === '{{ $key }}' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-800 hover:bg-slate-50 dark:hover:bg-zinc-800'">{{ $label }}</button>
        @endforeach
    </div>

    {{-- GENERAL --}}
    <div x-show="activeTab === 'general'" class="space-y-6">
        <form method="POST" action="{{ url('/settings/general') }}" x-data="{ mode: @js(setting('theme_color_mode', 'gradient')), primary: @js(setting('primary_color', '#e11d48')), to: @js(setting('primary_color_to', '#f97316')), grid: @js(setting('website_grid_effect', '1') === '1') }" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">@csrf @method('PUT')
            <div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Brand colors <span class="text-xs font-normal text-slate-400">Website &amp; admin panel</span></h2><p class="text-xs text-slate-500 mt-1">The main color of buttons, links and highlights. Pick a solid color or a two-color gradient.</p></div>
            <input type="hidden" name="theme_color_mode" :value="mode">
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Style</span>
                <button type="button" @click="mode = 'solid'" class="px-3 py-1.5 rounded-lg text-xs font-semibold border" :class="mode === 'solid' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-50 dark:bg-zinc-950 border-slate-200 dark:border-zinc-800'">Solid</button>
                <button type="button" @click="mode = 'gradient'" class="px-3 py-1.5 rounded-lg text-xs font-semibold border" :class="mode === 'gradient' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-50 dark:bg-zinc-950 border-slate-200 dark:border-zinc-800'">Gradient</button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-3">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Colors</div>
                    <div class="flex items-center gap-3"><input type="color" x-model="primary" class="w-10 h-10 rounded-lg border border-slate-200 dark:border-zinc-800"><input type="text" name="primary_color" x-model="primary" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono"><span class="text-xs text-slate-400">#</span></div>
                    <div x-show="mode === 'gradient'"><div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Gradient end color</div><div class="flex items-center gap-3"><input type="color" x-model="to" class="w-10 h-10 rounded-lg border border-slate-200 dark:border-zinc-800"><input type="text" name="primary_color_to" x-model="to" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono"></div></div>
                    <p class="text-[11px] text-slate-500">Use 6 hex digits, e.g. E11D48</p>
                    <div><div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Color presets</div><div class="flex flex-wrap gap-2">@foreach($colorOptions as $hex => $name)<button type="button" title="{{ $name }}" @click="primary = '{{ $hex }}'" class="w-7 h-7 rounded-full border-2 border-white dark:border-zinc-800 shadow" style="background: {{ $hex }}"></button>@endforeach</div></div>
                    <div><div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Presets</div><div class="flex flex-wrap gap-1.5">@foreach($presets as [$pname, $c1, $c2])<button type="button" @click="primary = '{{ $c1 }}'; to = '{{ $c2 }}'; mode = 'gradient'" class="rounded-md border border-slate-200 dark:border-zinc-800 px-2 py-1 text-[10px] font-semibold hover:bg-slate-50 dark:hover:bg-zinc-800">{{ $pname }}</button>@endforeach</div></div>
                    <input type="hidden" name="website_grid_effect" value="0">
                    <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="website_grid_effect" value="1" x-model="grid" class="rounded">Grid &amp; glow background</label>
                    <p class="text-[11px] text-slate-500">A soft grid and a glow in your brand color behind the public website pages.</p>
                </div>
                <div class="rounded-2xl border border-slate-200 dark:border-zinc-800 p-4 bg-slate-50 dark:bg-zinc-950">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Live preview · Website</div>
                    <div class="rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 p-4 space-y-3">
                        <div class="flex items-center justify-between"><div class="font-bold text-sm">{{ setting('app_name', 'DrameReel') }}</div><div class="flex gap-2 text-[10px] text-slate-400"><span>Home</span><span>Ranking</span><span>My list</span></div></div>
                        <div class="rounded-lg p-4 text-white" :style="mode === 'gradient' ? `background: linear-gradient(135deg, ${primary}, ${to})` : `background: ${primary}`"><div class="text-[10px] opacity-80">New episodes daily</div><div class="text-lg font-bold leading-tight">Short dramas,<br>big moments.</div><div class="flex gap-2 mt-3"><span class="px-3 py-1.5 rounded-lg bg-white/20 text-[10px] font-semibold">Watch now</span><span class="px-3 py-1.5 rounded-lg bg-white/10 text-[10px] font-semibold">My list</span></div></div>
                        <p class="text-[11px] text-slate-500">Buttons, links, tabs, progress bars and highlights use this color.</p>
                        <div class="flex items-center justify-between text-[10px] text-slate-400"><span>EP 4 12:40</span><div class="flex-1 mx-3 h-1.5 rounded-full bg-slate-200 dark:bg-zinc-800 overflow-hidden"><div class="h-full w-2/3 rounded-full" :style="`background: ${primary}`"></div></div></div>
                    </div>
                </div>
            </div>
            <p class="text-[11px] text-slate-500">The mobile app keeps its own colors; this setting changes the website and this admin panel.</p>
            <div class="flex items-center justify-between gap-3"><button type="button" @click="primary = '#e11d48'; to = '#f97316'; mode = 'gradient'; grid = true" class="text-xs font-semibold text-slate-500 hover:text-slate-700">Reset to default</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save colors</button></div>
        </form>

        <form method="POST" action="{{ url('/settings/general') }}" enctype="multipart/form-data" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">@csrf @method('PUT')
            <div><h2 class="text-sm font-bold">Identity</h2><p class="text-xs text-slate-500 mt-1">Name and logo shown in the website header, emails and the admin panel.</p></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Application name</label><input type="text" name="app_name" value="{{ setting('app_name', 'DrameReel') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Site logo</label><input type="file" name="logo" accept="image/*" class="w-full text-xs"><p class="text-[11px] text-slate-400 mt-1">PNG or SVG with a transparent background, about 160 × 40 px.</p></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Favicon</label><input type="file" name="favicon" accept="image/*" class="w-full text-xs"><p class="text-[11px] text-slate-400 mt-1">Square image. If empty, it is made from the site logo (32 × 32).</p></div>
                <div class="space-y-2">
                    <input type="hidden" name="show_site_logo" value="0"><input type="hidden" name="hide_site_name" value="0">
                    <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="show_site_logo" value="1" {{ setting('show_site_logo', '1') ? 'checked' : '' }} class="rounded">Show logo</label>
                    <p class="text-[11px] text-slate-400">Display the uploaded logo in the header.</p>
                    <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="hide_site_name" value="1" {{ setting('hide_site_name', '0') ? 'checked' : '' }} class="rounded">Hide site name</label>
                    <p class="text-[11px] text-slate-400">Show the logo only, without the name next to it.</p>
                </div>
            </div>
            <div><h2 class="text-sm font-bold">Support contact</h2><p class="text-xs text-slate-500 mt-1">Shown to viewers on the website footer, support pages and in the app.</p></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Support email</label><input type="email" name="support_email" value="{{ setting('support_email', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Support phone (optional)</label><input type="text" name="support_phone" value="{{ setting('support_phone', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            </div>
            <div><h2 class="text-sm font-bold">Region &amp; defaults</h2><p class="text-xs text-slate-500 mt-1">Time zone for daily rewards, reports and scheduled reminders; currency for prices; coins for new accounts.</p></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Time zone</label><select name="timezone" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach($timezones as $tz => $label)<option value="{{ $tz }}" @selected(setting('timezone', 'UTC') === $tz)>{{ $label }}</option>@endforeach</select></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Default Currency</label><div class="px-3 py-2 rounded-lg bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-sm">{{ setting('currency', 'USD') }} ({{ currency_symbol() }})</div><a href="{{ url('/payments/settings') }}" class="text-[11px] text-indigo-600 font-semibold">Manage in Monetization Settings →</a><p class="text-[11px] text-slate-400">Managed centrally in Monetization Settings for full gateway and pricing sync.</p></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Welcome bonus (coins)</label><input type="number" name="welcome_bonus_coins" min="0" value="{{ setting('welcome_bonus_coins', '10') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><p class="text-[11px] text-slate-400 mt-1">Given automatically to every new account. 0 = off.</p></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">TMDB API key (v3)</label><input type="text" name="tmdb_api_key" value="{{ setting('tmdb_api_key', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><p class="text-[11px] text-slate-400 mt-1">Free key: themoviedb.org → Settings → API. Leave empty to turn auto-fill off.</p></div>
            </div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Player loading logo</label>@if(setting('player_loading_logo'))<div class="flex items-center gap-3 mb-2"><img src="{{ asset_url(setting('player_loading_logo')) }}" class="h-8 object-contain" alt=""><label class="flex items-center gap-2 text-[11px] text-rose-600 font-semibold"><input type="checkbox" name="delete_player_loading_logo" value="1" class="rounded">Delete</label></div>@endif<input type="file" name="player_loading_logo" accept="image/*" class="text-xs"><p class="text-[11px] text-slate-400 mt-1">Shown with a color-fill animation while a video is loading. Falls back to the site logo.</p></div>
            <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4"><div class="text-sm font-semibold">Maintenance</div><p class="text-xs text-slate-500 mt-1">Temporarily close the website and the mobile app while you work on the server.</p><input type="hidden" name="maintenance_mode" value="0"><label class="flex items-center gap-2 text-xs font-semibold mt-2"><input type="checkbox" name="maintenance_mode" value="1" {{ setting('maintenance_mode', '0') ? 'checked' : '' }} class="rounded">Maintenance mode</label><p class="text-[11px] text-slate-400 mt-1">Viewers see a maintenance message. Admins and staff can still sign in and use everything.</p></div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save general settings</button></div>
        </form>
    </div>

    {{-- SEO --}}
    <div x-show="activeTab === 'seo'" x-cloak>
        <form method="POST" action="{{ url('/settings/seo') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">@csrf @method('PUT')
            <div><h2 class="text-sm font-bold">SEO &amp; Search Metadata</h2></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Meta Title</label><input type="text" name="meta_title" value="{{ setting('meta_title', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Meta Description</label><textarea name="meta_description" rows="3" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">{{ setting('meta_description', '') }}</textarea></div>
            <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3"><h3 class="text-sm font-semibold">Google Analytics</h3><input type="hidden" name="ga_enabled" value="0"><label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="ga_enabled" value="1" {{ setting('ga_enabled', '0') ? 'checked' : '' }} class="rounded">Enable Google Analytics</label><p class="text-[11px] text-slate-500">Injects GA4 tracking into the public website.</p><div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">GA4 Measurement ID</label><input type="text" name="ga_measurement_id" value="{{ setting('ga_measurement_id', '') }}" placeholder="G-XXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div></div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save SEO Settings</button></div>
        </form>
    </div>

    {{-- AI --}}
    <div x-show="activeTab === 'ai'" x-cloak>
        <form method="POST" action="{{ url('/settings/ai') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">@csrf @method('PUT')
            <div><h2 class="text-sm font-bold">AI &amp; Models</h2><p class="text-xs text-slate-500 mt-1">Configure AI models (Google Gemini &amp; OpenAI ChatGPT) used for automatic short drama synopsis and metadata generation.</p></div>
            <div><div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Active AI Provider</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <label class="flex items-start gap-3 rounded-xl border p-3 cursor-pointer {{ $ai === 'gemini' ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/20' : 'border-slate-200 dark:border-zinc-800' }}"><input type="radio" name="ai_provider" value="gemini" {{ $ai === 'gemini' ? 'checked' : '' }} class="mt-1"><span><span class="block text-sm font-semibold">Google Gemini</span><span class="block text-xs text-slate-500">Ultra-fast generation with Gemini 3.1 Flash-Lite, 2.5 Flash &amp; 2.0 Flash models.</span></span></label>
                    <label class="flex items-start gap-3 rounded-xl border p-3 cursor-pointer {{ $ai === 'openai' ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/20' : 'border-slate-200 dark:border-zinc-800' }}"><input type="radio" name="ai_provider" value="openai" {{ $ai === 'openai' ? 'checked' : '' }} class="mt-1"><span><span class="block text-sm font-semibold">OpenAI (ChatGPT)</span><span class="block text-xs text-slate-500">GPT-4o and GPT-4o mini models.</span></span></label>
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3">
                <div class="flex items-center justify-between"><h3 class="text-sm font-semibold">Google Gemini Settings</h3><a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-[11px] text-indigo-600 font-semibold">Get Gemini API Key</a></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Gemini API Key</label><input type="password" name="gemini_api_key" placeholder="{{ setting('gemini_api_key') ? 'Configured' : 'Paste Gemini API key' }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><p class="text-[11px] text-slate-400 mt-1">Available for free from Google AI Studio.</p></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Gemini Model</label><select name="gemini_model" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach(['gemini-3.1-flash-lite' => 'gemini-3.1-flash-lite', 'gemini-2.5-flash' => 'gemini-2.5-flash', 'gemini-2.0-flash' => 'gemini-2.0-flash'] as $mv => $ml)<option value="{{ $mv }}" @selected(setting('gemini_model', 'gemini-3.1-flash-lite') === $mv)>{{ $ml }}</option>@endforeach</select></div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3">
                <div class="flex items-center justify-between"><h3 class="text-sm font-semibold">OpenAI (ChatGPT) Settings</h3><a href="https://platform.openai.com/api-keys" target="_blank" class="text-[11px] text-indigo-600 font-semibold">Get OpenAI API Key</a></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">OpenAI API Key</label><input type="password" name="openai_api_key" placeholder="{{ setting('openai_api_key') ? 'Configured' : 'Paste OpenAI API key' }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><p class="text-[11px] text-slate-400 mt-1">Found in your OpenAI developer platform dashboard.</p></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">OpenAI Model</label><select name="openai_model" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach(['gpt-4o' => 'gpt-4o (Flagship Model)', 'gpt-4o-mini' => 'gpt-4o-mini', 'gpt-4.1' => 'gpt-4.1', 'gpt-4.1-mini' => 'gpt-4.1-mini'] as $mv => $ml)<option value="{{ $mv }}" @selected(setting('openai_model', 'gpt-4o-mini') === $mv)>{{ $ml }}</option>@endforeach</select></div>
            </div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save AI Settings</button></div>
        </form>
    </div>

    {{-- AUTHENTICATION --}}
    <div x-show="activeTab === 'authentication'" x-cloak>
        <form method="POST" action="{{ url('/settings/authentication') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">@csrf @method('PUT')
            <div><h2 class="text-sm font-bold">Authentication &amp; Login Providers</h2></div>
            <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3">
                <h3 class="text-sm font-semibold">Google Login (OAuth) <span class="text-[11px] font-normal text-slate-400">— Web + Mobile</span></h3>
                <input type="hidden" name="google_oauth_enabled" value="0"><label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="google_oauth_enabled" value="1" {{ setting('google_oauth_enabled') ? 'checked' : '' }} class="rounded">Enable Google Login</label>
                <p class="text-[11px] text-slate-500">Allow users to sign up / sign in using Google.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Google Client ID</label><input type="text" name="google_client_id" value="{{ setting('google_client_id', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Google Client Secret</label><input type="password" name="google_client_secret" placeholder="{{ setting('google_client_secret') ? 'Configured' : '' }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Authorized redirect URI (Web)</label><input readonly value="{{ url('/auth/google/callback') }}" class="w-full px-3 py-2 bg-slate-100 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Mobile verify endpoint (API)</label><input readonly value="{{ url('/api/v1/auth/google') }}" class="w-full px-3 py-2 bg-slate-100 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono"></div>
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3">
                <h3 class="text-sm font-semibold">Apple Login <span class="text-[11px] font-normal text-slate-400">— Mobile only (iOS)</span></h3>
                <input type="hidden" name="apple_login_enabled" value="0"><label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="apple_login_enabled" value="1" {{ setting('apple_login_enabled') ? 'checked' : '' }} class="rounded">Enable Apple Login</label>
                <p class="text-[11px] text-slate-500">App sends Apple identityToken to the API for verification.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Apple Client ID (Bundle ID)</label><input type="text" name="apple_client_id" value="{{ setting('apple_client_id', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Mobile verify endpoint (API)</label><input readonly value="{{ url('/api/v1/auth/apple') }}" class="w-full px-3 py-2 bg-slate-100 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono"></div>
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3" x-data="{ importConfig() { const raw = document.getElementById('firebase-config-input').value.trim(); if (!raw) return; try { const c = JSON.parse(raw); const set = (sel, val) => { const el = document.querySelector(sel); if (el && val) el.value = val; }; set('input[name=firebase_web_api_key]', c.apiKey); set('input[name=firebase_web_auth_domain]', c.authDomain); set('input[name=firebase_project_id]', c.projectId); set('input[name=firebase_web_app_id]', c.appId); set('input[name=firebase_web_messaging_sender_id]', c.messagingSenderId); } catch(e) { alert('Paste a valid Firebase web config JSON object.'); } } }">
                <h3 class="text-sm font-semibold">Phone Login (Firebase) <span class="text-[11px] font-normal text-slate-400">— Web + Mobile</span></h3>
                <input type="hidden" name="phone_login_enabled" value="0"><label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="phone_login_enabled" value="1" {{ setting('phone_login_enabled') ? 'checked' : '' }} class="rounded">Enable Phone Login</label>
                <p class="text-[11px] text-slate-500">Uses Firebase Phone Auth. Client sends Firebase ID token to the API.</p>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Paste Firebase Web Config</label><div class="flex gap-2"><textarea id="firebase-config-input" rows="2" placeholder='{"apiKey":"...","authDomain":"...","projectId":"..."}' class="flex-1 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono"></textarea><button type="button" @click="importConfig()" class="px-3 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold h-fit">Import</button></div></div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Firebase Web API Key</label><input type="text" name="firebase_web_api_key" value="{{ setting('firebase_web_api_key', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Firebase Auth Domain</label><input type="text" name="firebase_web_auth_domain" value="{{ setting('firebase_web_auth_domain', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Firebase Web App ID</label><input type="text" name="firebase_web_app_id" value="{{ setting('firebase_web_app_id', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Firebase Sender ID</label><input type="text" name="firebase_web_messaging_sender_id" value="{{ setting('firebase_web_messaging_sender_id', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Firebase Project ID</label><input type="text" name="firebase_project_id" value="{{ setting('firebase_project_id', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Verify endpoint (API)</label><input readonly value="{{ url('/api/v1/auth/phone') }}" class="w-full px-3 py-2 bg-slate-100 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono"></div>
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3">
                <h3 class="text-sm font-semibold">Email Verification (OTP) <span class="text-[11px] font-normal text-slate-400">— Mobile</span></h3>
                <input type="hidden" name="mobile_allow_email_verification_skip" value="0"><label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="mobile_allow_email_verification_skip" value="1" {{ setting('mobile_allow_email_verification_skip') ? 'checked' : '' }} class="rounded">Allow skipping verification</label><p class="text-[11px] text-slate-500">Controls whether the app can skip email OTP verification.</p>
            </div>
            <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3">
                <h3 class="text-sm font-semibold">Usernames <span class="text-[11px] font-normal text-slate-400">— Web + Mobile</span></h3>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Username Prefix</label><input type="text" name="username_prefix" value="{{ setting('username_prefix', 'Drama') }}" class="w-full max-w-xs px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><p class="text-[11px] text-slate-400 mt-1">Example: Drama_33944 (letters/numbers/_ only)</p></div>
            </div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save Authentication Settings</button></div>
        </form>
    </div>

    {{-- SOCIAL --}}
    <div x-show="activeTab === 'social'" x-cloak>
        <form method="POST" action="{{ url('/settings/social') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">@csrf @method('PUT')
            <div><h2 class="text-sm font-bold">Social, App Store &amp; Legal Links</h2></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach(['facebook_url' => 'Facebook URL','twitter_url' => 'X / Twitter URL','instagram_url' => 'Instagram URL','youtube_url' => 'YouTube URL','tiktok_url' => 'TikTok URL','snapchat_url' => 'Snapchat URL','telegram_url' => 'Telegram URL','whatsapp_number' => 'WhatsApp Number','play_store_url' => 'Google Play URL','app_store_url' => 'Apple App Store URL'] as $field => $label)
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">{{ $label }}</label><input type="{{ $field === 'whatsapp_number' ? 'text' : 'url' }}" name="{{ $field }}" value="{{ setting($field, '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                @endforeach
            </div>
            <div class="text-xs"><span class="font-semibold">Saved Links:</span> <a href="{{ setting('play_store_url', 'https://play.google.com') }}" target="_blank" class="text-indigo-600 font-semibold ml-2">Open Google Play</a> · <a href="{{ setting('app_store_url', 'https://www.apple.com') }}" target="_blank" class="text-indigo-600 font-semibold">Open App Store</a></div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save Social Settings</button></div>
        </form>
    </div>

    {{-- SMTP --}}
    <div x-show="activeTab === 'smtp'" x-cloak class="space-y-6">
        <form method="POST" action="{{ url('/settings/smtp') }}" id="smtp_settings_form" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">@csrf @method('PUT')
            <div><h2 class="text-sm font-bold">SMTP Mail Configuration</h2><p class="text-xs text-slate-500 mt-1">Configure email delivery settings for user verification, password resets, and notifications.</p></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Mail Provider Preset</label><select name="smtp_provider" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="gmail" @selected(setting('smtp_provider', 'gmail') === 'gmail')>Gmail (Google Workspace / App Password)</option><option value="custom" @selected(setting('smtp_provider') === 'custom')>Custom SMTP Server (cPanel, Zoho, SendGrid, Mailgun, etc.)</option></select></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Encryption</label><select name="mail_encryption" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="tls" @selected(setting('mail_encryption', 'tls') === 'tls')>TLS (Port 587 - Recommended)</option><option value="ssl" @selected(setting('mail_encryption') === 'ssl')>SSL (Port 465)</option><option value="none" @selected(setting('mail_encryption') === 'none')>None</option></select></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">SMTP Host</label><input type="text" name="mail_host" value="{{ setting('mail_host', 'smtp.gmail.com') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">SMTP Port</label><input type="number" name="mail_port" value="{{ setting('mail_port', '587') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">SMTP Username / Email</label><input type="text" name="mail_username" value="{{ setting('mail_username', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">SMTP Password / App Password</label><input type="password" name="mail_password" placeholder="{{ setting('mail_password') ? 'Configured' : '' }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Sender Email (From Address)</label><input type="email" name="mail_from_address" value="{{ setting('mail_from_address', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Sender Name (From Name)</label><input type="text" name="mail_from_name" value="{{ setting('mail_from_name', 'Laravel') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            </div>
            <div class="text-[11px] text-slate-500 whitespace-pre-line">How to configure Gmail:
1. Enable 2-Step Verification on your Google Account Security page.
2. Generate a 16-character Google App Password and enter it in the Password field below.</div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save to .env &amp; Database</button></div>
        </form>
        <form method="POST" action="{{ url('/settings/smtp/test') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-3">@csrf
            <h2 class="text-sm font-bold">Send Test Email</h2>
            <p class="text-xs text-slate-500">Test sending an email with the credentials above to ensure everything works properly.</p>
            <div class="flex flex-wrap items-end gap-3"><div class="flex-1 min-w-[220px]"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Test email address (optional)</label><input type="email" name="test_email" placeholder="you@example.com" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div><button type="submit" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-5">Send Test Email</button></div>
        </form>
    </div>

    {{-- FIREBASE --}}
    <div x-show="activeTab === 'firebase'" x-cloak>
        <form method="POST" action="{{ url('/settings/firebase') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">@csrf @method('PUT')
            <div><h2 class="text-sm font-bold">Firebase Push Notifications Credentials</h2></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Firebase Project ID</label><input type="text" name="firebase_project_id" value="{{ setting('firebase_project_id', '') }}" class="w-full max-w-md px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Firebase Server Key / Credentials JSON</label><textarea name="firebase_credentials" rows="6" placeholder="{{ setting('firebase_credentials') ? 'Configured' : 'Paste Firebase service account JSON...' }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono"></textarea></div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save Firebase Credentials</button></div>
        </form>
    </div>

    {{-- ADS --}}
    <div x-show="activeTab === 'ads'" x-cloak x-data="{ adsTab: (new URLSearchParams(window.location.search).get('subtab') === 'mobile' ? 'mobile' : 'web'), adsPlatform: (new URLSearchParams(window.location.search).get('platform') === 'ios' ? 'ios' : 'android'), setAdsTab(t) { this.adsTab = t; const u = new URL(window.location.href); u.searchParams.set('subtab', t); window.history.replaceState(null, '', u); }, setAdsPlatform(p) { this.adsPlatform = p; const u = new URL(window.location.href); u.searchParams.set('platform', p); window.history.replaceState(null, '', u); } }">
        <form method="POST" action="{{ url('/settings/ads') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-6">@csrf @method('PUT')
            <div><h2 class="text-sm font-bold">Ads Management</h2><p class="text-xs text-slate-500 mt-1">Manage website display ads placements and mobile application SDK ad mediation networks.</p></div>
            <div class="flex flex-wrap gap-2 border-b border-slate-200 dark:border-zinc-800 pb-3">
                <button type="button" @click="setAdsTab('web')" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold border transition-colors" :class="adsTab === 'web' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-zinc-950 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-800 hover:bg-slate-50 dark:hover:bg-zinc-800'"><i data-lucide="monitor" class="w-3.5 h-3.5"></i>Web Ads Placements</button>
                <button type="button" @click="setAdsTab('mobile')" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold border transition-colors" :class="adsTab === 'mobile' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-zinc-950 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-800 hover:bg-slate-50 dark:hover:bg-zinc-800'"><i data-lucide="smartphone" class="w-3.5 h-3.5"></i>Mobile App Ads</button>
            </div>
            <div class="space-y-4" x-show="adsTab === 'web'">
                <h3 class="text-sm font-semibold">Web Ads Placements</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Web Ads Mode</label><select name="web_ads_mode" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="disabled" @selected(setting('web_ads_mode', 'disabled') === 'disabled')>Disabled</option><option value="adsense" @selected(setting('web_ads_mode') === 'adsense')>Google AdSense (Automated ads &amp; tags)</option><option value="custom" @selected(setting('web_ads_mode') === 'custom')>Custom Network Scripts (Targeted slot placements)</option></select></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">AdSense Publisher ID</label><input type="text" name="adsense_publisher_id" value="{{ setting('adsense_publisher_id', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div class="md:col-span-2"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">AdSense Code</label><textarea name="adsense_code" rows="2" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono">{{ setting('adsense_code', '') }}</textarea></div>
                    @foreach(['web_ad_above_header' => 'Above Header', 'web_ad_below_header' => 'Below Header', 'web_ad_below_player' => 'Below Player', 'web_ad_above_footer' => 'Above Footer'] as $prefix => $label)
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">{{ $label }} Status</label>{!! $statusSelect($prefix . '_status') !!}</div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">{{ $label }} Code</label><textarea name="{{ $prefix }}_code" rows="2" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono">{{ setting($prefix . '_code', '') }}</textarea></div>
                    @endforeach
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Custom Web Ads Status</label>{!! $statusSelect('custom_web_ads_status') !!}</div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Custom Web Ads Header Script</label><textarea name="custom_web_ads_header_script" rows="2" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono">{{ setting('custom_web_ads_header_script', '') }}</textarea></div>
                    <div class="md:col-span-2"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Custom Web Ads Banner Code</label><textarea name="custom_web_ads_banner_code" rows="2" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono">{{ setting('custom_web_ads_banner_code', '') }}</textarea></div>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">VAST Video Player Ads (Web In-Stream)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">VAST Status</label>{!! $statusSelect('web_vast_status') !!}</div>
                        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">VAST XML Tag URL</label><input type="url" name="web_vast_url" value="{{ setting('web_vast_url', 'https://pubads.g.doubleclick.net/gampad/ads?iu=/21775744923/') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                        <div class="grid grid-cols-2 gap-3"><div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Skip Seconds</label><input type="number" name="web_vast_skip_seconds" value="{{ setting('web_vast_skip_seconds', '5') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div><div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Frequency</label><input type="number" name="web_vast_frequency" value="{{ setting('web_vast_frequency', '2') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div></div>
                    </div>
                    <p class="text-[11px] text-slate-500">Supports IAB standard VAST 2.0 / 3.0 / 4.0 XML tags containing linear video ad creatives</p>
                </div>
            </div>

            <div class="space-y-4" x-show="adsTab === 'mobile'" x-cloak>
                <h3 class="text-sm font-semibold">Mobile App Ads</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">App Ads Enabled</label>{!! $statusSelect('app_ads_enabled', 'App Ads') !!}</div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Primary Provider</label><select name="app_ad_provider" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach(['admob' => 'AdMob', 'applovin' => 'AppLovin MAX', 'unity' => 'Unity Ads', 'ironsource' => 'LevelPlay (ironSource)', 'mediation' => 'Mediation'] as $v => $l)<option value="{{ $v }}" @selected(setting('app_ad_provider', 'admob') === $v)>{{ $l }}</option>@endforeach</select></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">App Ad Type</label><select name="app_ad_type" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach(['rewarded' => 'Rewarded', 'interstitial' => 'Interstitial', 'banner' => 'Banner'] as $v => $l)<option value="{{ $v }}" @selected(setting('app_ad_type', 'rewarded') === $v)>{{ $l }}</option>@endforeach</select></div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 me-1">Platform</span>
                    <button type="button" @click="setAdsPlatform('android')" class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors" :class="adsPlatform === 'android' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-zinc-950 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-800 hover:bg-slate-50 dark:hover:bg-zinc-800'">Android</button>
                    <button type="button" @click="setAdsPlatform('ios')" class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors" :class="adsPlatform === 'ios' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-zinc-950 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-800 hover:bg-slate-50 dark:hover:bg-zinc-800'">iOS</button>
                </div>
                @foreach(['android' => 'Android', 'ios' => 'iOS'] as $plat => $plabel)
                <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-4" x-show="adsPlatform === '{{ $plat }}'" @if($plat === 'ios') x-cloak @endif>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $plabel }} Ad Networks</h4>
                    @foreach(['admob' => ['AdMob', [['admob_app_id_', 'App ID'], ['admob_banner_id_', 'Banner ID'], ['admob_interstitial_id_', 'Interstitial ID'], ['admob_rewarded_id_', 'Rewarded ID']]], 'applovin' => ['AppLovin MAX', [['applovin_sdk_key_', 'SDK Key'], ['applovin_banner_id_', 'Banner ID'], ['applovin_interstitial_id_', 'Interstitial ID'], ['applovin_rewarded_id_', 'Rewarded ID']]], 'unity' => ['Unity Ads', [['unity_game_id_', 'Game ID'], ['unity_banner_id_', 'Banner ID'], ['unity_interstitial_id_', 'Interstitial ID'], ['unity_rewarded_id_', 'Rewarded ID']]], 'ironsource' => ['LevelPlay (ironSource)', [['ironsource_app_key_', 'App Key'], ['ironsource_banner_id_', 'Banner ID'], ['ironsource_interstitial_id_', 'Interstitial ID'], ['ironsource_rewarded_id_', 'Rewarded ID']]]] as $net => [$netLabel, $fields])
                    <div class="space-y-3">
                        <div class="flex items-center justify-between"><span class="text-xs font-semibold">{{ $netLabel }} ({{ $plabel }})</span><div class="w-36">{!! $statusSelect($net . '_status_' . $plat) !!}</div></div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach($fields as [$fieldPrefix, $fieldLabel])
                            @php $key = $fieldPrefix . $plat; @endphp
                            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">{{ $fieldLabel }}</label><input type="text" name="{{ $key }}" value="{{ setting($key, '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>
                @endforeach
                <div class="rounded-xl border border-slate-200 dark:border-zinc-800 p-4 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">VAST In-Stream Video Ads (Mobile Player)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Mobile VAST Status</label>{!! $statusSelect('app_vast_status') !!}</div>
                        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Mobile VAST Tag URL</label><input type="url" name="app_vast_url" value="{{ setting('app_vast_url', 'https://pubads.g.doubleclick.net/gampad/ads?iu=/21775744923/') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Skip Seconds</label><input type="number" name="app_vast_skip_seconds" value="{{ setting('app_vast_skip_seconds', '5') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    </div>
                    <p class="text-[11px] text-slate-500">When the app plays VAST ads (before an episode, between episodes, rewarded unlocks) and how often is set in Monetization → Ad Placements (format VAST).</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Ad Mediation Mode</label><input type="text" name="ad_mediation_mode" value="{{ setting('ad_mediation_mode', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Ad Mediation Weights</label><input type="text" name="ad_mediation_weights" value="{{ setting('ad_mediation_weights', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                </div>
                <p class="text-[11px] text-slate-500">Used when Primary Provider is Mediation. The app tries the networks in this order and falls back to the next one when an ad does not load. Same setup for Android and iOS.</p>
            </div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save Ads Settings</button></div>
        </form>
    </div>
</div>
@endsection
