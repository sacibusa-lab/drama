@extends('layouts.admin')
@section('title', 'Mobile App Settings - ' . $appName)
@section('content')
<div x-data="{ tab: (new URLSearchParams(window.location.search).get('tab') === 'ios' ? 'ios' : 'android') }" class="max-w-4xl mx-auto space-y-6 pb-16">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Settings / Mobile Settings</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Mobile Settings</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Mobile App Settings</p>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure native app links, updates, and API access.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <button type="button" @click="tab = 'android'; history.replaceState(null, '', '?tab=android')" class="px-3.5 py-2 rounded-lg text-xs font-semibold border" :class="tab === 'android' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-zinc-900 border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'">Android App Settings</button>
        <button type="button" @click="tab = 'ios'; history.replaceState(null, '', '?tab=ios')" class="px-3.5 py-2 rounded-lg text-xs font-semibold border" :class="tab === 'ios' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-zinc-900 border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'">iOS App Settings</button>
    </div>

    @foreach(['android' => ['Android', '1', 'https://play.google.com'], 'ios' => ['iOS', '1.0.0', '']] as $platform => [$plabel, $defaultVersion, $defaultRate])
    <form x-show="tab === '{{ $platform }}'" x-cloak method="POST" action="{{ url('/settings/mobile/' . $platform) }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-6">@csrf @method('PUT')
        <div>
            <h2 class="text-base font-bold text-slate-900 dark:text-zinc-100">{{ $plabel }} General</h2>
            <p class="text-xs text-slate-500 mt-1">Public links and update information returned to the {{ $plabel }} app.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Privacy Policy Link</label><input type="url" name="{{ $platform }}_privacy_policy" value="{{ setting($platform . '_privacy_policy', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Terms Of Service Link</label><input type="url" name="{{ $platform }}_terms_of_service" value="{{ setting($platform . '_terms_of_service', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Rate Us Link</label><input type="url" name="{{ $platform }}_rate_us_link" value="{{ setting($platform . '_rate_us_link', $defaultRate) }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Update Link</label><input type="url" name="{{ $platform }}_update_link" value="{{ setting($platform . '_update_link', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
        </div>
        <div class="space-y-3">
            <input type="hidden" name="{{ $platform }}_force_update" value="0">
            <div><label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="{{ $platform }}_force_update" value="1" {{ setting($platform . '_force_update') ? 'checked' : '' }} class="rounded">Force Update</label><p class="text-[11px] text-slate-500 mt-1">Require users with a lower {{ $plabel }} version code to update before entering the app.</p></div>
            <input type="hidden" name="{{ $platform }}_cast_enabled" value="0">
            <div><label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="{{ $platform }}_cast_enabled" value="1" {{ setting($platform . '_cast_enabled') ? 'checked' : '' }} class="rounded">Chromecast (TV casting)</label><p class="text-[11px] text-slate-500 mt-1">Show the Cast button in the {{ $plabel }} player so viewers can play unlocked episodes on a Chromecast or Google TV.</p></div>
        </div>
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Version Code</label><input type="{{ $platform === 'android' ? 'number' : 'text' }}" name="{{ $platform }}_version_code" value="{{ setting($platform . '_version_code', $defaultVersion) }}" class="w-full max-w-xs px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
        <div class="space-y-1"><h3 class="text-base font-bold text-slate-900 dark:text-zinc-100">API Connection</h3><p class="text-xs text-slate-500">Connection details used by the {{ $plabel }} application.</p></div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">API Base URL</label><input readonly value="{{ url('/api/v1') }}" class="w-full px-3 py-2 bg-slate-100 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">API Access Key</label><input type="text" name="{{ $platform }}_api_key" value="{{ setting($platform . '_api_key', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
        </div>
        <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save {{ $plabel }} Settings</button></div>
    </form>
    @endforeach
</div>
@endsection
