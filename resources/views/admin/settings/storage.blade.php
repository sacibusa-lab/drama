@extends('layouts.admin')
@section('title', 'Storage Settings - ' . $appName)
@section('content')
@php
    $activeProvider = setting('active_storage_provider', 'local');
    if ($activeProvider === 'do_spaces') $activeProvider = 'do';
    $activeProvider = in_array($activeProvider, ['local', 'do', 's3', 'gcs', 'b2', 'bunny'], true) ? $activeProvider : 'local';
    $configuredMb = (int) setting('max_video_upload_size', 512);
    $toMb = function (string $ini): float {
        $v = trim($ini);
        if ($v === '') return 0.0;
        $unit = strtolower(substr($v, -1));
        $num = (float) $v;
        return match ($unit) {
            'g' => $num * 1024,
            'm' => $num,
            'k' => $num / 1024,
            default => $num / (1024 * 1024),
        };
    };
    $uploadMax = (string) ini_get('upload_max_filesize');
    $postMax = (string) ini_get('post_max_size');
    $maxExec = (string) ini_get('max_execution_time');
    $permitted = $toMb($uploadMax) >= $configuredMb && $toMb($postMax) >= $configuredMb;
    $serverSoftware = (string) ($_SERVER['SERVER_SOFTWARE'] ?? php_sapi_name());
    $serverLabel = stripos($serverSoftware, 'nginx') !== false ? 'NGINX' : (stripos($serverSoftware, 'apache') !== false ? 'APACHE' : strtoupper($serverSoftware));
    $iniPath = php_ini_loaded_file() ?: '—';
    $bunnyRegions = [
        'storage.bunnycdn.com' => 'Frankfurt, DE — storage.bunnycdn.com',
        'uk.storage.bunnycdn.com' => 'London, UK — uk.storage.bunnycdn.com',
        'ny.storage.bunnycdn.com' => 'New York, US — ny.storage.bunnycdn.com',
        'la.storage.bunnycdn.com' => 'Los Angeles, US — la.storage.bunnycdn.com',
        'sg.storage.bunnycdn.com' => 'Singapore, SG — sg.storage.bunnycdn.com',
        'se.storage.bunnycdn.com' => 'Stockholm, SE — se.storage.bunnycdn.com',
        'br.storage.bunnycdn.com' => 'São Paulo, BR — br.storage.bunnycdn.com',
        'jh.storage.bunnycdn.com' => 'Johannesburg, ZA — jh.storage.bunnycdn.com',
        'syd.storage.bunnycdn.com' => 'Sydney, AU — syd.storage.bunnycdn.com',
    ];
    $bunnyLegacy = ['' => 'storage.bunnycdn.com', 'uk' => 'uk.storage.bunnycdn.com', 'ny' => 'ny.storage.bunnycdn.com', 'la' => 'la.storage.bunnycdn.com', 'sg' => 'sg.storage.bunnycdn.com', 'se' => 'se.storage.bunnycdn.com', 'br' => 'br.storage.bunnycdn.com', 'jh' => 'jh.storage.bunnycdn.com', 'syd' => 'syd.storage.bunnycdn.com'];
    $bunnyRegion = (string) setting('bunny_region', 'storage.bunnycdn.com');
    if (isset($bunnyLegacy[$bunnyRegion])) $bunnyRegion = $bunnyLegacy[$bunnyRegion];
    if (!isset($bunnyRegions[$bunnyRegion])) $bunnyRegion = 'storage.bunnycdn.com';
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <a href="{{ url('/settings') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">Settings</a>
                    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Storage Sett…</span>
                <span class="hidden sm:inline">Storage Settings</span>
            </span>
            </nav>

    <div x-data="storageConsole()" class="max-w-4xl mx-auto space-y-6">
        <!-- Form wrapper to allow single submit for all changes -->
        <form method="POST" action="{{ url('/settings/storage') }}" class="space-y-6">
            @csrf
            <!-- Header with Save Changes at Top -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Storage Settings</h1>
                    <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure where your media files are stored.</p>
                </div>
                <div>
                    <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs shadow-sm">
        <i data-lucide="save" class="w-4 h-4"></i>        <span>Save Changes</span>
    </button>
                </div>
            </div>

            <!-- System Alerts -->

            <!-- 1. Global Storage Settings Card -->
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Global Storage Settings</h3>
                                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Configure file size limits and the active storage provider.</p>
                            </div>
                    </div>

    <div class="p-6">
        <div class="space-y-6 pt-2">
                    <!-- Max Video size -->
                    <div class="max-w-md">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300">Max Video Upload Size (MB)</label>
                                                            <button
                                    type="button"
                                    @click="showServerLimits = true"
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 hover:underline transition-colors cursor-pointer"
                                >
                                    <i data-lucide="gauge" class="w-3.5 h-3.5"></i>
                                    <span>Check Server Limits</span>
                                </button>
                                                    </div>
                        <input type="number" name="max_video_upload_size" value="{{ setting('max_video_upload_size', '512') }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                        <span class="block text-[10px] text-slate-400 mt-1.5">Specify the maximum allowed file size (in Megabytes) for video uploads.</span>
                    </div>

                    <!-- Direct Upload Endpoint (Cloudflare Bypass) -->
                    <div class="max-w-md">
                        <div class="flex items-center justify-between mb-1.5">
                            <div class="flex items-center gap-2">
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300">Direct Upload Endpoint</label>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold text-amber-600 dark:text-amber-400">Cloudflare Bypass</span>
                            </div>
                            <button
                                type="button"
                                @click="showDirectUploadInfo = true"
                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 hover:underline transition-colors cursor-pointer"
                            >
                                <i data-lucide="help-circle" class="w-3.5 h-3.5"></i>
                                <span>How it works</span>
                            </button>
                        </div>
                        <input
                            type="text"
                            name="direct_upload_endpoint"
                            value="{{ setting('direct_upload_endpoint', '') }}"
                            placeholder="https://upload.yourdomain.com"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-mono text-slate-900 dark:text-zinc-100 placeholder:text-slate-400 focus:outline-none focus:border-indigo-500"
                        />
                        <span class="block text-[10px] text-slate-400 mt-1.5">Enter a DNS-Only (Grey Cloud) subdomain like <strong class="text-indigo-600 dark:text-indigo-400 font-mono">upload.yourdomain.com</strong> to bypass Cloudflare's 100MB proxy limit. Leave empty for default.</span>
                    </div>

                    <!-- Active Provider Picker -->
                    <div class="space-y-3">
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300">Active Storage Provider</label>
                        <input type="hidden" name="active_storage_provider" x-model="activeProvider" />
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 leading-relaxed">
                            New uploads go to the selected storage. Videos uploaded before keep playing from where they were uploaded.
                            A cloud provider is only switched on after a successful connection test.
                            <span class="text-amber-600 dark:text-amber-400">Video protection (signed, per-user links) works for Local Server only.</span>
                        </p>

                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                            <!-- Local Server -->
                            <button
                                type="button"
                                @click="activeProvider = 'local'"
                                :class="activeProvider === 'local' ? 'border-rose-500 ring-1 ring-rose-500 bg-rose-50/5 dark:bg-rose-950/5' : 'border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700'"
                                class="flex flex-col items-center justify-center p-6 rounded-2xl border text-center transition-all group"
                            >
                                <i data-lucide="server" class="w-6 h-6 text-slate-500 dark:text-zinc-400 group-hover:scale-110 transition-transform mb-2" :class="activeProvider === 'local' && 'text-rose-500 dark:text-rose-400'"></i>
                                <span class="text-xs font-semibold text-slate-800 dark:text-zinc-200">Local Server</span>
                            </button>

                            <!-- DigitalOcean -->
                            <button
                                type="button"
                                @click="activeProvider = 'do'"
                                :class="activeProvider === 'do' ? 'border-rose-500 ring-1 ring-rose-500 bg-rose-50/5 dark:bg-rose-950/5' : 'border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700'"
                                class="flex flex-col items-center justify-center p-6 rounded-2xl border text-center transition-all group"
                            >
                                <i data-lucide="cloud" class="w-6 h-6 text-slate-500 dark:text-zinc-400 group-hover:scale-110 transition-transform mb-2" :class="activeProvider === 'do' && 'text-rose-500 dark:text-rose-400'"></i>
                                <span class="text-xs font-semibold text-slate-800 dark:text-zinc-200">DigitalOcean</span>
                            </button>

                            <!-- Amazon S3 -->
                            <button
                                type="button"
                                @click="activeProvider = 's3'"
                                :class="activeProvider === 's3' ? 'border-rose-500 ring-1 ring-rose-500 bg-rose-50/5 dark:bg-rose-950/5' : 'border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700'"
                                class="flex flex-col items-center justify-center p-6 rounded-2xl border text-center transition-all group"
                            >
                                <i data-lucide="cloud-lightning" class="w-6 h-6 text-slate-500 dark:text-zinc-400 group-hover:scale-110 transition-transform mb-2" :class="activeProvider === 's3' && 'text-rose-500 dark:text-rose-400'"></i>
                                <span class="text-xs font-semibold text-slate-800 dark:text-zinc-200">Amazon S3</span>
                            </button>

                            <!-- Google Cloud -->
                            <button
                                type="button"
                                @click="activeProvider = 'gcs'"
                                :class="activeProvider === 'gcs' ? 'border-rose-500 ring-1 ring-rose-500 bg-rose-50/5 dark:bg-rose-950/5' : 'border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700'"
                                class="flex flex-col items-center justify-center p-6 rounded-2xl border text-center transition-all group"
                            >
                                <i data-lucide="cloud-drizzle" class="w-6 h-6 text-slate-500 dark:text-zinc-400 group-hover:scale-110 transition-transform mb-2" :class="activeProvider === 'gcs' && 'text-rose-500 dark:text-rose-400'"></i>
                                <span class="text-xs font-semibold text-slate-800 dark:text-zinc-200">Google Cloud</span>
                            </button>

                            <!-- Backblaze B2 -->
                            <button
                                type="button"
                                @click="activeProvider = 'b2'"
                                :class="activeProvider === 'b2' ? 'border-rose-500 ring-1 ring-rose-500 bg-rose-50/5 dark:bg-rose-950/5' : 'border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700'"
                                class="flex flex-col items-center justify-center p-6 rounded-2xl border text-center transition-all group"
                            >
                                <i data-lucide="cloud-off" class="w-6 h-6 text-slate-500 dark:text-zinc-400 group-hover:scale-110 transition-transform mb-2" :class="activeProvider === 'b2' && 'text-rose-500 dark:text-rose-400'"></i>
                                <span class="text-xs font-semibold text-slate-800 dark:text-zinc-200">Backblaze B2</span>
                            </button>

                            <!-- Bunny.net -->
                            <button
                                type="button"
                                @click="activeProvider = 'bunny'"
                                :class="activeProvider === 'bunny' ? 'border-rose-500 ring-1 ring-rose-500 bg-rose-50/5 dark:bg-rose-950/5' : 'border-slate-200 dark:border-zinc-800 hover:border-slate-300 dark:hover:border-zinc-700'"
                                class="flex flex-col items-center justify-center p-6 rounded-2xl border text-center transition-all group"
                            >
                                <i data-lucide="cloud-rain" class="w-6 h-6 text-slate-500 dark:text-zinc-400 group-hover:scale-110 transition-transform mb-2" :class="activeProvider === 'bunny' && 'text-rose-500 dark:text-rose-400'"></i>
                                <span class="text-xs font-semibold text-slate-800 dark:text-zinc-200">Bunny.net</span>
                            </button>
                        </div>
                    </div>
                </div>
    </div>
</div>

            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Video Protection</h3>
                                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Dynamic rotation to prevent unauthorized hotlinking.</p>
                            </div>
                    </div>

    <div class="p-6">
        <div class="space-y-4 pt-2">
                    <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800/80">
                        <div>
                            <span class="block text-xs font-bold text-slate-900 dark:text-zinc-100">Enable Protection</span>
                            <span class="block text-[10px] text-slate-500 mt-0.5">Only works for uploaded videos (local server).</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="video_protection_enabled" value="0">
                            <input type="checkbox" name="video_protection_enabled" value="1" @if(setting('video_protection_enabled', '1') !== '0') checked @endif class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 dark:bg-zinc-800 peer-focus:outline-hidden rounded-full transition-colors peer-checked:bg-rose-600 dark:peer-checked:bg-rose-600 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] rtl:after:left-auto rtl:after:right-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-transform peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full"></div>
                        </label>
                    </div>

                    <div class="max-w-md">
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Link Rotation Period</label>
                        <select name="video_protection_rotation_minutes" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100">
                            <option value="15" @selected(setting('video_protection_rotation_minutes', '60') === '15')>Every 15 Minutes</option>
                            <option value="60" @selected(setting('video_protection_rotation_minutes', '60') === '60')>Every 1 Hour</option>
                            <option value="360" @selected(setting('video_protection_rotation_minutes', '60') === '360')>Every 6 Hours</option>
                            <option value="720" @selected(setting('video_protection_rotation_minutes', '60') === '720')>Every 12 Hours</option>
                            <option value="1440" @selected(setting('video_protection_rotation_minutes', '60') === '1440')>Every 24 Hours</option>
                        </select>
                        <span class="block text-[10px] text-slate-400 mt-1.5">Expired links will auto-refresh for active users.</span>
                    </div>
                </div>
    </div>
</div>

            <!-- ======================================================= -->
            <!-- 2. ACCORDION PANELS FOR PROVIDERS CREDENTIALS          -->
            <!-- ======================================================= -->
            <div class="space-y-4">

                <!-- DigitalOcean Spaces -->
                <div class="border border-slate-200 dark:border-zinc-800 rounded-2xl bg-white dark:bg-zinc-900 overflow-hidden transition-all shadow-xs">
                    <div
                        type="button"
                        @click="toggleSection('do')"
                        class="flex items-center justify-between px-5 py-4 cursor-pointer hover:bg-slate-50 dark:hover:bg-zinc-800/20 transition-colors select-none"
                    >
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-bold text-slate-800 dark:text-zinc-200">DigitalOcean Spaces Configuration</span>
                            <a href="https://cloud.digitalocean.com/spaces" target="_blank" @click.stop class="text-[10px] text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 flex items-center gap-1">
                                GET KEYS <i data-lucide="external-link" class="w-2.5 h-2.5"></i>
                            </a>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform" :class="openSection === 'do' && 'rotate-180'"></i>
                    </div>

                    <div x-show="openSection === 'do'" x-collapse class="px-5 pb-5 pt-2 border-t border-slate-100 dark:border-zinc-800/60 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Spaces Key</label>
                                <input type="text" name="do_spaces_key" value="{{ setting('do_spaces_key', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Spaces Secret</label>
                                <input type="password" name="do_spaces_secret" value="" autocomplete="new-password" placeholder="•••••••• saved — leave empty to keep it" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Endpoint URL</label>
                                <input type="text" name="do_spaces_endpoint" value="{{ setting('do_spaces_endpoint', '') }}" placeholder="https://ams3.digitaloceanspaces.com" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Region</label>
                                <input type="text" name="do_spaces_region" value="{{ setting('do_spaces_region', '') }}" placeholder="ams3" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Bucket Name</label>
                                <input type="text" name="do_spaces_bucket" value="{{ setting('do_spaces_bucket', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">CDN Edge URL (Optional)</label>
                                <input type="text" name="do_spaces_cdn_url" value="{{ setting('do_spaces_cdn_url', '') }}" placeholder="https://bucket.ams3.cdn.digitaloceanspaces.com" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                        </div>

                        <!-- Test Results and Action -->
                        <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-zinc-800/80">
                            <span class="text-[11px]" :class="testSuccess ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'" x-text="testMessage"></span>
                            <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs" @click="testConnection('do')" :disabled="testing">
                <span><span x-show="!testing">Test Connection</span>
                                <span x-show="testing">Testing...</span></span>
    </button>
                        </div>
                    </div>
                </div>

                <!-- Amazon S3 -->
                <div class="border border-slate-200 dark:border-zinc-800 rounded-2xl bg-white dark:bg-zinc-900 overflow-hidden transition-all shadow-xs">
                    <div
                        type="button"
                        @click="toggleSection('s3')"
                        class="flex items-center justify-between px-5 py-4 cursor-pointer hover:bg-slate-50 dark:hover:bg-zinc-800/20 transition-colors select-none"
                    >
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-bold text-slate-800 dark:text-zinc-200">Amazon S3 Configuration</span>
                            <a href="https://console.aws.amazon.com/s3" target="_blank" @click.stop class="text-[10px] text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 flex items-center gap-1">
                                GET KEYS <i data-lucide="external-link" class="w-2.5 h-2.5"></i>
                            </a>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform" :class="openSection === 's3' && 'rotate-180'"></i>
                    </div>

                    <div x-show="openSection === 's3'" x-collapse class="px-5 pb-5 pt-2 border-t border-slate-100 dark:border-zinc-800/60 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Access Key ID</label>
                                <input type="text" name="s3_key" value="{{ setting('s3_key', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Secret Access Key</label>
                                <input type="password" name="s3_secret" value="" autocomplete="new-password" placeholder="" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Region</label>
                                <input type="text" name="s3_region" value="{{ setting('s3_region', '') }}" placeholder="us-east-1" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Bucket Name</label>
                                <input type="text" name="s3_bucket" value="{{ setting('s3_bucket', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">CloudFront / Custom CDN URL (Optional)</label>
                                <input type="text" name="s3_url" value="{{ setting('s3_url', '') }}" placeholder="https://xxxxxxxx.cloudfront.net" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                        </div>

                        <!-- Test Results and Action -->
                        <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-zinc-800/80">
                            <span class="text-[11px]" :class="testSuccess ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'" x-text="testMessage"></span>
                            <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs" @click="testConnection('s3')" :disabled="testing">
                <span><span x-show="!testing">Test Connection</span>
                                <span x-show="testing">Testing...</span></span>
    </button>
                        </div>
                    </div>
                </div>

                <!-- Google Cloud Storage -->
                <div class="border border-slate-200 dark:border-zinc-800 rounded-2xl bg-white dark:bg-zinc-900 overflow-hidden transition-all shadow-xs">
                    <div
                        type="button"
                        @click="toggleSection('gcs')"
                        class="flex items-center justify-between px-5 py-4 cursor-pointer hover:bg-slate-50 dark:hover:bg-zinc-800/20 transition-colors select-none"
                    >
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-bold text-slate-800 dark:text-zinc-200">Google Cloud Storage (S3 HMAC)</span>
                            <a href="https://console.cloud.google.com/storage" target="_blank" @click.stop class="text-[10px] text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 flex items-center gap-1">
                                GET KEYS <i data-lucide="external-link" class="w-2.5 h-2.5"></i>
                            </a>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform" :class="openSection === 'gcs' && 'rotate-180'"></i>
                    </div>

                    <div x-show="openSection === 'gcs'" x-collapse class="px-5 pb-5 pt-2 border-t border-slate-100 dark:border-zinc-800/60 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Access Key ID</label>
                                <input type="text" name="gcs_key" value="{{ setting('gcs_key', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Secret Access Key</label>
                                <input type="password" name="gcs_secret" value="" autocomplete="new-password" placeholder="" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">GCS Endpoint URL</label>
                                <input type="text" name="gcs_endpoint" value="{{ setting('gcs_endpoint', 'https://storage.googleapis.com') }}" placeholder="https://storage.googleapis.com" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Bucket Name</label>
                                <input type="text" name="gcs_bucket" value="{{ setting('gcs_bucket', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                        </div>

                        <!-- Test Results and Action -->
                        <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-zinc-800/80">
                            <span class="text-[11px]" :class="testSuccess ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'" x-text="testMessage"></span>
                            <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs" @click="testConnection('gcs')" :disabled="testing">
                <span><span x-show="!testing">Test Connection</span>
                                <span x-show="testing">Testing...</span></span>
    </button>
                        </div>
                    </div>
                </div>

                <!-- Backblaze B2 -->
                <div class="border border-slate-200 dark:border-zinc-800 rounded-2xl bg-white dark:bg-zinc-900 overflow-hidden transition-all shadow-xs">
                    <div
                        type="button"
                        @click="toggleSection('b2')"
                        class="flex items-center justify-between px-5 py-4 cursor-pointer hover:bg-slate-50 dark:hover:bg-zinc-800/20 transition-colors select-none"
                    >
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-bold text-slate-800 dark:text-zinc-200">Backblaze B2 (S3 API) Configuration</span>
                            <a href="https://secure.backblaze.com/b2_buckets.htm" target="_blank" @click.stop class="text-[10px] text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 flex items-center gap-1">
                                GET KEYS <i data-lucide="external-link" class="w-2.5 h-2.5"></i>
                            </a>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform" :class="openSection === 'b2' && 'rotate-180'"></i>
                    </div>

                    <div x-show="openSection === 'b2'" x-collapse class="px-5 pb-5 pt-2 border-t border-slate-100 dark:border-zinc-800/60 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Key ID (ApplicationKeyID)</label>
                                <input type="text" name="b2_key" value="{{ setting('b2_key', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Application Key (Secret)</label>
                                <input type="password" name="b2_secret" value="" autocomplete="new-password" placeholder="" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Endpoint URL</label>
                                <input type="text" name="b2_endpoint" value="{{ setting('b2_endpoint', '') }}" placeholder="https://s3.us-west-004.backblazeb2.com" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Region</label>
                                <input type="text" name="b2_region" value="{{ setting('b2_region', '') }}" placeholder="us-west-004" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Bucket Name</label>
                                <input type="text" name="b2_bucket" value="{{ setting('b2_bucket', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Cloudflare / Custom CDN URL (Optional)</label>
                                <input type="text" name="b2_cdn_url" value="{{ setting('b2_cdn_url', '') }}" placeholder="https://cdn.dramereel.com" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                        </div>

                        <!-- Test Results and Action -->
                        <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-zinc-800/80">
                            <span class="text-[11px]" :class="testSuccess ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'" x-text="testMessage"></span>
                            <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs" @click="testConnection('b2')" :disabled="testing">
                <span><span x-show="!testing">Test Connection</span>
                                <span x-show="testing">Testing...</span></span>
    </button>
                        </div>
                    </div>
                </div>

                <!-- Bunny.net Storage & CDN -->
                <div class="border border-slate-200 dark:border-zinc-800 rounded-2xl bg-white dark:bg-zinc-900 overflow-hidden transition-all shadow-xs">
                    <div
                        type="button"
                        @click="toggleSection('bunny')"
                        class="flex items-center justify-between px-5 py-4 cursor-pointer hover:bg-slate-50 dark:hover:bg-zinc-800/20 transition-colors select-none"
                    >
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-bold text-slate-800 dark:text-zinc-200">Bunny.net Storage &amp; CDN Configuration</span>
                            <a href="https://panel.bunny.net/storage" target="_blank" @click.stop class="text-[10px] text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 flex items-center gap-1">
                                GET KEYS <i data-lucide="external-link" class="w-2.5 h-2.5"></i>
                            </a>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform" :class="openSection === 'bunny' && 'rotate-180'"></i>
                    </div>

                    <div x-show="openSection === 'bunny'" x-collapse class="px-5 pb-5 pt-2 border-t border-slate-100 dark:border-zinc-800/60 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Storage Zone Name</label>
                                <input type="text" name="bunny_storage_zone" value="{{ setting('bunny_storage_zone', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Storage Access Password (API Key)</label>
                                <input type="password" name="bunny_api_key" value="" autocomplete="new-password" placeholder="" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Storage Endpoint Region</label>
                                <select name="bunny_region" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100">
                                    @foreach($bunnyRegions as $value => $label)
                                        <option value="{{ $value }}" @selected($bunnyRegion === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase text-slate-600 dark:text-zinc-400 mb-1">Bunny.net Pull Zone CDN URL</label>
                                <input type="text" name="bunny_pull_zone_url" value="{{ setting('bunny_pull_zone_url', '') }}" placeholder="https://dramereel.b-cdn.net" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" />
                            </div>
                        </div>

                        <!-- Test Results and Action -->
                        <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-zinc-800/80">
                            <span class="text-[11px]" :class="testSuccess ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'" x-text="testMessage"></span>
                            <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs" @click="testConnection('bunny')" :disabled="testing">
                <span><span x-show="!testing">Test Connection</span>
                                <span x-show="testing">Testing...</span></span>
    </button>
                        </div>
                    </div>
                </div>

            </div>
        </form>
        <!-- SERVER & PHP UPLOAD LIMITS MODAL -->
        <template x-teleport="body">
            <div
                x-show="showServerLimits"
                x-cloak
                @keydown.escape.window="showServerLimits = false"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
            >
                <div
                    @click.outside="showServerLimits = false"
                    class="w-full max-w-xl bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-5"
                >
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                        <div class="flex items-center gap-2.5">
                            <div class="p-2 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400">
                                <i data-lucide="gauge" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Server &amp; PHP Upload Limits</h3>
                                <p class="text-[11px] text-slate-400">Live server environment status for file uploads</p>
                            </div>
                        </div>
                        <button type="button" @click="showServerLimits = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200 hover:bg-slate-100 dark:hover:bg-zinc-800 transition-colors">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <!-- Status Badge -->
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        <span class="font-medium text-slate-600 dark:text-zinc-300">
                            Configured Limit: <strong class="text-slate-900 dark:text-zinc-100">{{ $configuredMb }} MB</strong>
                        </span>
                        @if($permitted)
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Permitted
                            </span>
                        @else
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">
                                <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> Exceeds server limit
                            </span>
                        @endif
                    </div>

                    <!-- Grid Metrics -->
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                            <span class="text-[10px] font-semibold text-slate-400 uppercase">PHP upload_max_filesize</span>
                            <div class="flex items-center justify-between mt-1">
                                <span class="font-mono font-bold text-sm text-slate-800 dark:text-zinc-200">{{ $uploadMax }}</span>
                                <i data-lucide="{{ $toMb($uploadMax) >= $configuredMb ? 'check-circle' : 'alert-triangle' }}" class="w-4 h-4 {{ $toMb($uploadMax) >= $configuredMb ? 'text-emerald-500' : 'text-rose-500' }}"></i>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                            <span class="text-[10px] font-semibold text-slate-400 uppercase">PHP post_max_size</span>
                            <div class="flex items-center justify-between mt-1">
                                <span class="font-mono font-bold text-sm text-slate-800 dark:text-zinc-200">{{ $postMax }}</span>
                                <i data-lucide="{{ $toMb($postMax) >= $configuredMb ? 'check-circle' : 'alert-triangle' }}" class="w-4 h-4 {{ $toMb($postMax) >= $configuredMb ? 'text-emerald-500' : 'text-rose-500' }}"></i>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                            <span class="text-[10px] font-semibold text-slate-400 uppercase">PHP max_execution_time</span>
                            <div class="flex items-center justify-between mt-1">
                                <span class="font-mono font-bold text-sm text-slate-800 dark:text-zinc-200">{{ $maxExec }}s</span>
                                <i data-lucide="clock" class="w-4 h-4 text-slate-400"></i>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                            <span class="text-[10px] font-semibold text-slate-400 uppercase">Web Server / SAPI</span>
                            <div class="flex items-center justify-between mt-1">
                                <span class="font-mono font-bold text-sm text-slate-800 dark:text-zinc-200 truncate" title="{{ $serverSoftware }}">{{ $serverLabel }}</span>
                                <i data-lucide="server" class="w-4 h-4 text-indigo-500"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Instructions -->
                    <div class="p-3 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-200 dark:border-zinc-800 text-[11px] text-slate-500 dark:text-zinc-400 space-y-1">
                        <div>Loaded PHP INI: <strong class="font-mono text-slate-700 dark:text-zinc-300">{{ $iniPath }}</strong></div>
                        @if(stripos($serverSoftware, 'nginx') !== false)
                        <div>Nginx directive recommendation: <code class="font-mono text-slate-700 dark:text-zinc-300">client_max_body_size {{ $configuredMb }}M;</code></div>
                        @elseif(stripos($serverSoftware, 'apache') !== false)
                        <div>Apache directive recommendation: <code class="font-mono text-slate-700 dark:text-zinc-300">LimitRequestBody {{ $configuredMb * 1024 * 1024 }};</code></div>
                        @endif
                    </div>

                    <div class="flex justify-end pt-1">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs" @click="showServerLimits = false">
                <span>Close</span>
    </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- CLOUDFLARE BYPASS DIRECT UPLOAD INFO MODAL -->
        <template x-teleport="body">
            <div
                x-show="showDirectUploadInfo"
                x-cloak
                @keydown.escape.window="showDirectUploadInfo = false"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
            >
                <div
                    @click.outside="showDirectUploadInfo = false"
                    class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-5"
                >
                    <!-- Header -->
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                        <div class="flex items-center gap-2.5">
                            <div class="p-2 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400">
                                <i data-lucide="cloud-lightning" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Direct Upload Endpoint Setup</h3>
                                <p class="text-[11px] text-slate-400">Bypassing Cloudflare's 100MB upload restriction</p>
                            </div>
                        </div>
                        <button type="button" @click="showDirectUploadInfo = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200 hover:bg-slate-100 dark:hover:bg-zinc-800 transition-colors">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <!-- Description -->
                    <div class="space-y-3.5 text-xs text-slate-600 dark:text-zinc-300 leading-relaxed">
                        <div class="p-3 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-200 dark:border-zinc-800 flex items-start gap-2.5">
                            <i data-lucide="info" class="w-4 h-4 text-slate-400 shrink-0 mt-0.5"></i>
                            <div>
                                <strong class="text-slate-900 dark:text-zinc-100">Why is this needed?</strong>
                                <p class="mt-0.5 text-slate-500 dark:text-zinc-400">
                                    Cloudflare Free &amp; Pro plans enforce a strict <strong>100MB</strong> request limit on proxied (Orange Cloud) domains. Uploads larger than 100MB will be blocked with a <code class="font-mono text-rose-500">413 Request Entity Too Large</code> error before reaching your server.
                                </p>
                            </div>
                        </div>

                        <div>
                            <span class="font-bold text-slate-900 dark:text-zinc-100 block mb-2">Step-by-Step Setup:</span>
                            <ol class="space-y-2.5 list-decimal list-inside text-slate-600 dark:text-zinc-300">
                                <li class="pl-1">
                                    <strong class="text-slate-800 dark:text-zinc-200">Add DNS Subdomain:</strong>
                                    <span class="block pl-5 text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                        In Cloudflare DNS, add an <strong>A record</strong> for <code class="font-mono text-slate-800 dark:text-zinc-200">upload.yourdomain.com</code> pointing to your <strong>Server IP</strong>.
                                    </span>
                                </li>
                                <li class="pl-1">
                                    <strong class="text-slate-800 dark:text-zinc-200">Set to DNS-Only (Grey Cloud):</strong>
                                    <span class="block pl-5 text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                        Switch the proxy status in Cloudflare from Orange Cloud (Proxied) to <strong>Grey Cloud (DNS Only / Unproxied)</strong>.
                                    </span>
                                </li>
                                <li class="pl-1">
                                    <strong class="text-slate-800 dark:text-zinc-200">Server &amp; SSL Configuration:</strong>
                                    <span class="block pl-5 text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                        Make sure your web server (Nginx/Apache) serves your app on this subdomain with a valid SSL certificate (e.g. Let's Encrypt).
                                    </span>
                                </li>
                                <li class="pl-1">
                                    <strong class="text-slate-800 dark:text-zinc-200">Enter &amp; Save Endpoint:</strong>
                                    <span class="block pl-5 text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                        Type <code class="font-mono text-indigo-600 dark:text-indigo-400">https://upload.yourdomain.com</code> in this field and save. All upload forms will stream files directly through this unproxied route!
                                    </span>
                                </li>
                            </ol>
                        </div>
                    </div>

                    <div class="flex justify-end pt-1">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs" @click="showDirectUploadInfo = false">
                <span>Got it</span>
    </button>
                    </div>
                </div>
            </div>
        </template>

    </div>

    <!-- Alpine.js Connection Testing Handler -->
    <script>
        function storageConsole() {
            return {
                activeProvider: @js($activeProvider),
                openSection: 'local', // Keeps track of expanded accordion
                showServerLimits: false,
                showDirectUploadInfo: false,
                testing: false,
                testSuccess: true,
                testMessage: '',

                toggleSection(section) {
                    this.openSection = this.openSection === section ? '' : section;
                    // Reset tests when switching sections
                    this.testMessage = '';
                },

                async testConnection(provider) {
                    this.testing = true;
                    this.testMessage = 'Verifying connection...';
                    this.testSuccess = true;

                    // Compile values of currently expanded provider inputs
                    let formData = new FormData();
                    formData.append('provider', provider);

                    // Append all inputs related to this provider dynamically
                    const inputs = document.querySelectorAll(`[name*="${provider}"]`);
                    inputs.forEach(input => {
                        formData.append(input.name, input.value);
                    });

                    // Append CSRF Token
                    formData.append('_token', '{{ csrf_token() }}');

                    try {
                        const response = await fetch('{{ url('/settings/storage/test') }}', {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();

                        this.testSuccess = data.success;
                        this.testMessage = data.message;
                    } catch (error) {
                        this.testSuccess = false;
                        this.testMessage = 'Network error: ' + error.message;
                    } finally {
                        this.testing = false;
                    }
                }
            }
        }
    </script>
@endsection
