@extends('layouts.admin')
@section('title', 'Mobile App Settings - ' . $appName)
@section('content')
@php
    $platforms = [
        'android' => [
            'label' => 'Android',
            'version_type' => 'number',
            'version_default' => '1',
            'rate_placeholder' => 'https://play.google.com/store/apps/details?id=...',
            'update_placeholder' => 'https://domain.com/app.apk',
        ],
        'ios' => [
            'label' => 'iOS',
            'version_type' => 'text',
            'version_default' => '1.0.0',
            'rate_placeholder' => 'https://apps.apple.com/app/id...',
            'update_placeholder' => 'https://apps.apple.com/app/id...',
        ],
    ];
    $serverTab = in_array(request('tab'), ['android', 'ios'], true) ? request('tab') : null;
@endphp
    <!-- Alpine.js data for mobile settings — MUST be registered BEFORE x-data uses it -->
    <script>
        window.mobileSettings = function mobileSettings() {
            return {
                activeOS: null,
                androidApiKey: @js((string) setting('android_api_key', '')),
                iosApiKey:     @js((string) setting('ios_api_key', '')),

                init() {
                    // Priority: 1. Server-set active tab (from redirect after Save)
                    //           2. User's last remembered tab (localStorage)
                    //           3. Default 'android'
                    const serverTab = @js($serverTab);
                    if (serverTab === 'android' || serverTab === 'ios') {
                        this.activeOS = serverTab;
                        try { localStorage.setItem('mobile_settings_active_os', serverTab); } catch (e) {}
                    } else {
                        try {
                            const remembered = localStorage.getItem('mobile_settings_active_os');
                            this.activeOS = (remembered === 'android' || remembered === 'ios') ? remembered : 'android';
                        } catch (e) {
                            this.activeOS = 'android';
                        }
                    }

                    // Persist manual tab switches for the next visit
                    this.$watch('activeOS', (value) => {
                        try { localStorage.setItem('mobile_settings_active_os', value); } catch (e) {}
                    });
                },

                generateKey(platform) {
                    // Explicit user click only — never on page load anymore.
                    const token = 'Drame_' + platform + '_' +
                        Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
                    if (platform === 'android') {
                        this.androidApiKey = token;
                    } else {
                        this.iosApiKey = token;
                    }
                },

                copyText(elementId) {
                    const input = document.getElementById(elementId);
                    if (input) {
                        input.select();
                        document.execCommand('copy');
                        alert('Copied!');
                    }
                }
            }
        }
    </script>

    <nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <a href="{{ url('/settings') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">Settings</a>
                    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Mobile Setti…</span>
                <span class="hidden sm:inline">Mobile Settings</span>
            </span>
            </nav>

    <div x-data="mobileSettings()" class="space-y-6 max-w-5xl">
        <!-- Header -->
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Mobile App Settings</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure native app links, updates, and API access.</p>
        </div>

        <!-- System Alerts -->

        <!-- OS Selection Tabs -->
        <div class="flex bg-slate-100 dark:bg-zinc-900/60 p-1 rounded-2xl max-w-md border border-slate-200/40 dark:border-zinc-800/50">
            <button
                type="button"
                @click="activeOS = 'android'"
                :class="activeOS === 'android' ? 'bg-white dark:bg-zinc-800 text-slate-900 dark:text-zinc-100 font-bold shadow-xs' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-800 dark:hover:text-zinc-300'"
                class="flex-1 py-2 px-4 text-xs font-semibold rounded-xl transition-all flex items-center justify-center gap-2"
            >
                <i data-lucide="smartphone" class="w-4 h-4"></i> Android App Settings
            </button>
            <button
                type="button"
                @click="activeOS = 'ios'"
                :class="activeOS === 'ios' ? 'bg-white dark:bg-zinc-800 text-slate-900 dark:text-zinc-100 font-bold shadow-xs' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-800 dark:hover:text-zinc-300'"
                class="flex-1 py-2 px-4 text-xs font-semibold rounded-xl transition-all flex items-center justify-center gap-2"
            >
                <i data-lucide="apple" class="w-4 h-4"></i> iOS App Settings
            </button>
        </div>

        @foreach($platforms as $p => $meta)
        @php $label = $meta['label']; @endphp
        <!-- ========================================== -->
        <!-- {{ $loop->iteration }}. {{ strtoupper($p) }} SETTINGS FORM                  -->
        <!-- ========================================== -->
        <form x-show="activeOS === '{{ $p }}'" method="POST" action="{{ url('/settings/mobile/' . $p) }}" class="space-y-6" @if($p === 'ios') x-cloak @endif>
            @csrf
            @method('PUT')
            <!-- {{ $label }} General -->
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">{{ $label }} General</h3>
                                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Public links and update information returned to the {{ $label }} app.</p>
                            </div>
                    </div>

    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Privacy Policy Link</label>
                        <input type="url" name="{{ $p }}_privacy_policy" value="{{ setting($p . '_privacy_policy', '') }}" placeholder="https://domain.com/p/privacy-policy" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Terms Of Service Link</label>
                        <input type="url" name="{{ $p }}_terms_of_service" value="{{ setting($p . '_terms_of_service', '') }}" placeholder="https://domain.com/p/terms-of-service" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Rate Us Link</label>
                        <input type="url" name="{{ $p }}_rate_us_link" value="{{ setting($p . '_rate_us_link', '') }}" placeholder="{{ $meta['rate_placeholder'] }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                    </div>

                    <!-- Force Update Toggle -->
                    <div class="md:col-span-2 flex items-center justify-between p-4 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800/80">
                        <div>
                            <span class="block text-xs font-bold text-slate-900 dark:text-zinc-100">Force Update</span>
                            <span class="block text-[10px] text-slate-500 mt-0.5">Require users with a lower {{ $label }} version code to update before entering the app.</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="{{ $p }}_force_update" value="0">
                            <input type="checkbox" name="{{ $p }}_force_update" value="1" @if(setting_bool($p . '_force_update')) checked @endif class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 dark:bg-zinc-800 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>

                    <div class="md:col-span-2 flex items-center justify-between p-4 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800/80">
                        <div>
                            <span class="block text-xs font-bold text-slate-900 dark:text-zinc-100">Chromecast (TV casting)</span>
                            <span class="block text-[10px] text-slate-500 mt-0.5">Show the Cast button in the {{ $label }} player so viewers can play unlocked episodes on a Chromecast or Google TV.</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="{{ $p }}_cast_enabled" value="0">
                            <input type="checkbox" name="{{ $p }}_cast_enabled" value="1" @if(setting_bool($p . '_cast_enabled')) checked @endif class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 dark:bg-zinc-800 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Update Link</label>
                        <input type="url" name="{{ $p }}_update_link" value="{{ setting($p . '_update_link', '') }}" placeholder="{{ $meta['update_placeholder'] }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Version Code</label>
                        <input type="{{ $meta['version_type'] }}" name="{{ $p }}_version_code" value="{{ setting($p . '_version_code', $meta['version_default']) }}" @if($p === 'ios') placeholder="e.g. 1.0.0" @endif class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                    </div>
                </div>
    </div>
</div>

            <!-- API Connection -->
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">API Connection</h3>
                                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Connection details used by the {{ $label }} application.</p>
                            </div>
                    </div>

    <div class="p-6">
        <div class="space-y-6 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">API Base URL</label>
                        <div class="flex gap-2">
                            <input type="text" id="{{ $p }}-api-base" readonly value="{{ setting($p . '_api_base_url') ?: url('/api') }}" class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-500 dark:text-zinc-400" />
                            <button type="button" @click="copyText('{{ $p }}-api-base')" class="px-3.5 bg-slate-100 hover:bg-slate-200 dark:bg-zinc-900 dark:hover:bg-zinc-800 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-400 rounded-xl transition-colors">
                                <i data-lucide="copy" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">API Access Key</label>
                        <div class="flex gap-2">
                            <input type="text" id="{{ $p }}-api-key" name="{{ $p }}_api_key" x-model="{{ $p }}ApiKey" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100" />
                            <button type="button" @click="generateKey('{{ $p }}')" class="px-3.5 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-900/30 dark:hover:bg-indigo-900/50 border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 rounded-xl transition-colors" title="Generate new random key">
                                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                            </button>
                            <button type="button" @click="copyText('{{ $p }}-api-key')" class="px-3.5 bg-slate-100 hover:bg-slate-200 dark:bg-zinc-900 dark:hover:bg-zinc-800 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-400 rounded-xl transition-colors" title="Copy Key">
                                <i data-lucide="copy" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>
    </div>
</div>

            <!-- Form Save Button -->
            <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-zinc-800">
                <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="check" class="w-4 h-4"></i>        <span>Save {{ $label }} Settings</span>
    </button>
            </div>
        </form>
        @endforeach
    </div>
@endsection
