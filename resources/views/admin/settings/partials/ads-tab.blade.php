@php
    $slotSelectClass = 'px-2 py-1 text-xs bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500';
    $cardSelectClass = 'w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500';
    $fieldClass = 'w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500';
    $vastDefaultUrl = 'https://pubads.g.doubleclick.net/gampad/ads?iu=/21775744923/external/single_preroll_skippable&sz=640x480&ciu_szs=300x250%2C728x90&gdfp_req=1&output=vast&unviewed_position_start=1&env=vp&correlator=';
    $statusOptions = function (string $key, bool $default = false): string {
        $on = setting_enabled($key, $default);
        return '<option value="disabled"' . ($on ? '' : ' selected') . '>Disabled</option><option value="enabled"' . ($on ? ' selected' : '') . '>Enabled</option>';
    };
    $webSlots = [
        'web_ad_above_header' => ['label' => 'Above Header', 'icon' => 'arrow-up-to-line'],
        'web_ad_below_header' => ['label' => 'Below Header', 'icon' => 'arrow-down-to-line'],
        'web_ad_below_player' => ['label' => 'Below Player & Episodes', 'icon' => 'play-circle'],
        'web_ad_above_footer' => ['label' => 'Above Footer', 'icon' => 'layout'],
    ];
    $platformNetworks = [
        'admob' => [
            'title' => 'Google AdMob',
            'desc' => ['android' => 'Android SDK parameters and unit identifiers', 'ios' => 'iOS SDK parameters and unit identifiers'],
            'badge' => 'G',
            'badgeClass' => 'bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400',
            'fields' => [
                ['suffix' => 'app_id', 'label' => 'Application ID', 'placeholder' => 'ca-app-pub-XXXXXXXXXXXXXXXX~XXXXXXXXXX', 'span' => true, 'hint' => true],
                ['suffix' => 'banner_id', 'label' => 'Banner Unit ID', 'placeholder' => 'ca-app-pub-XXXXXXXXXXXXXXXX/XXXXXXXXXX', 'span' => false, 'defaults' => ['android' => 'ca-app-pub-3940256099942544/9214589741']],
                ['suffix' => 'interstitial_id', 'label' => 'Interstitial Unit ID', 'placeholder' => 'ca-app-pub-XXXXXXXXXXXXXXXX/XXXXXXXXXX', 'span' => false, 'defaults' => ['android' => 'ca-app-pub-3940256099942544/1033173712']],
                ['suffix' => 'rewarded_id', 'label' => 'Rewarded Video Unit ID', 'placeholder' => 'ca-app-pub-XXXXXXXXXXXXXXXX/XXXXXXXXXX', 'span' => true, 'defaults' => ['android' => 'ca-app-pub-3940256099942544/5224354917']],
            ],
        ],
        'applovin' => [
            'title' => 'AppLovin MAX',
            'desc' => ['android' => 'MAX mediation SDK key and ad unit IDs', 'ios' => 'MAX mediation SDK key and ad unit IDs'],
            'badge' => 'AL',
            'badgeClass' => 'bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400',
            'fields' => [
                ['suffix' => 'sdk_key', 'label' => 'SDK Key', 'placeholder' => 'AppLovin SDK Key', 'span' => true],
                ['suffix' => 'banner_id', 'label' => 'Banner Unit ID', 'placeholder' => 'AppLovin Banner ID', 'span' => false],
                ['suffix' => 'interstitial_id', 'label' => 'Interstitial Unit ID', 'placeholder' => 'AppLovin Interstitial ID', 'span' => false],
                ['suffix' => 'rewarded_id', 'label' => 'Rewarded Video Unit ID', 'placeholder' => 'AppLovin Rewarded ID', 'span' => true],
            ],
        ],
        'unity' => [
            'title' => 'Unity Ads',
            'desc' => ['android' => 'Monetization game ID and placement IDs', 'ios' => 'Monetization game ID and placement IDs'],
            'badge' => 'U',
            'badgeClass' => 'bg-zinc-100 dark:bg-zinc-800 text-zinc-900 dark:text-zinc-100',
            'fields' => [
                ['suffix' => 'game_id', 'label' => 'Game ID', 'placeholder' => 'Unity Game ID', 'span' => true, 'defaults' => ['android' => '800112275']],
                ['suffix' => 'banner_id', 'label' => 'Banner Placement ID', 'placeholder' => 'Banner placement', 'span' => false, 'defaults' => ['android' => 'Banner_Android']],
                ['suffix' => 'interstitial_id', 'label' => 'Interstitial Placement ID', 'placeholder' => 'Interstitial placement', 'span' => false, 'defaults' => ['android' => 'Interstitial_Android']],
                ['suffix' => 'rewarded_id', 'label' => 'Rewarded Placement ID', 'placeholder' => 'Rewarded placement', 'span' => true, 'defaults' => ['android' => 'Rewarded_Android']],
            ],
        ],
        'ironsource' => [
            'title' => 'IronSource LevelPlay',
            'desc' => ['android' => 'LevelPlay mediation App Key and ad placements', 'ios' => 'LevelPlay mediation App Key and ad placements'],
            'badge' => 'IS',
            'badgeClass' => 'bg-cyan-50 dark:bg-cyan-950/40 text-cyan-600 dark:text-cyan-400',
            'fields' => [
                ['suffix' => 'app_key', 'label' => 'App Key', 'placeholder' => 'IronSource App Key', 'span' => true],
                ['suffix' => 'banner_id', 'label' => 'Banner Unit ID', 'placeholder' => 'Banner Unit ID', 'span' => false],
                ['suffix' => 'interstitial_id', 'label' => 'Interstitial Unit ID', 'placeholder' => 'Interstitial Unit ID', 'span' => false],
                ['suffix' => 'rewarded_id', 'label' => 'Rewarded Video Unit ID', 'placeholder' => 'Rewarded Unit ID', 'span' => true],
            ],
        ],
    ];
    $mediationWeights = ['admob' => 0, 'applovin' => 0, 'unity' => 0, 'ironsource' => 0];
    $rawWeights = (string) setting('ad_mediation_weights', '');
    if ($rawWeights === '') {
        $mediationWeights = ['admob' => 50, 'applovin' => 30, 'unity' => 20, 'ironsource' => 0];
    } else {
        $decodedWeights = json_decode($rawWeights, true);
        if (is_array($decodedWeights)) {
            foreach ($mediationWeights as $k => $_) if (isset($decodedWeights[$k])) $mediationWeights[$k] = max(0, min(100, (int) $decodedWeights[$k]));
        } else {
            foreach (explode(',', $rawWeights) as $pair) {
                [$k, $v] = array_pad(explode(':', $pair, 2), 2, '0');
                $k = trim((string) $k);
                if (array_key_exists($k, $mediationWeights)) $mediationWeights[$k] = max(0, min(100, (int) $v));
            }
        }
    }
    $mediationMode = setting('ad_mediation_mode', 'priority') === 'rotation' ? 'rotation' : 'priority';
    $mediationNetworks = [
        'admob' => ['label' => 'AdMob', 'logo' => 'G', 'style' => 'background:#2563eb', 'aria' => 'AdMob weight'],
        'applovin' => ['label' => 'AppLovin MAX', 'logo' => 'AL', 'style' => 'background:#ea580c', 'aria' => 'AppLovin MAX weight'],
        'unity' => ['label' => 'Unity Ads', 'logo' => 'U', 'style' => 'background:#18181b', 'aria' => 'Unity Ads weight'],
        'ironsource' => ['label' => 'IronSource LevelPlay', 'logo' => 'IS', 'style' => 'background:#0891b2', 'aria' => 'IronSource LevelPlay weight'],
    ];
@endphp

<!-- Ads Tab -->
<div x-show="activeTab === 'ads'" x-cloak class="space-y-6">
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Ads Management</h3>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Manage website display ads placements and mobile application SDK ad mediation networks.</p>
            </div>
        </div>

        <div class="p-6">
            <div class="space-y-6">
                <!-- Sub-tabs navigation inside Ads Management -->
                <div class="flex items-center gap-2 border-b border-slate-200 dark:border-zinc-800 pb-px mb-4">
                    <button type="button" @click="adsSubTab = 'web'" :class="{ 'border-indigo-600 text-indigo-600 dark:text-indigo-400 font-bold': adsSubTab === 'web' }" class="px-4 py-2.5 text-xs font-semibold border-b-2 border-transparent text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 transition-all flex items-center gap-2 whitespace-nowrap">
                        <i data-lucide="monitor" class="w-4 h-4"></i> Web Ads Placements
                    </button>
                    <button type="button" @click="adsSubTab = 'mobile'" :class="{ 'border-indigo-600 text-indigo-600 dark:text-indigo-400 font-bold': adsSubTab === 'mobile' }" class="px-4 py-2.5 text-xs font-semibold border-b-2 border-transparent text-slate-500 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-100 transition-all flex items-center gap-2 whitespace-nowrap">
                        <i data-lucide="smartphone" class="w-4 h-4"></i> Mobile App Ads
                    </button>
                </div>

                <form method="POST" action="{{ url('/settings/ads') }}" class="space-y-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_return_tab" value="ads" />
                    <input type="hidden" name="_ads_subtab" :value="adsSubTab" />
                    <input type="hidden" name="_ads_platform" :value="adsPlatform" />

                    <!-- WEB ADS PLATFORMS -->
                    <div x-show="adsSubTab === 'web'" class="space-y-6">

                        <!-- Web Ads Mode Switcher Selector -->
                        <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-3">
                            <div class="flex items-center gap-2.5 pb-2 border-b border-slate-100 dark:border-zinc-800">
                                <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                    <i data-lucide="globe" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-semibold text-slate-900 dark:text-zinc-100">Web Advertising Strategy</h4>
                                    <p class="text-xs text-slate-500 dark:text-zinc-400">Configure banner and script ad delivery for the web application</p>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-zinc-300 mb-1.5">Integration Mode</label>
                                <select name="web_ads_mode" x-model="webAdsMode" class="w-full px-3.5 py-2.5 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                    <option value="disabled" @selected(setting('web_ads_mode', 'disabled') === 'disabled')>Disabled (No display ads on website)</option>
                                    <option value="adsense" @selected(setting('web_ads_mode', 'disabled') === 'adsense')>Google AdSense (Automated ads &amp; tags)</option>
                                    <option value="custom" @selected(setting('web_ads_mode', 'disabled') === 'custom')>Custom Network Scripts (Targeted slot placements)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Google AdSense Settings -->
                        <div x-show="webAdsMode === 'adsense'" class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4" x-cloak>
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-xs">
                                        G
                                    </div>
                                    <div>
                                        <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Google AdSense</h5>
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500">Google Auto ads on every public page (not for VIP members)</p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">On while this mode is selected</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Publisher ID</label>
                                    <input type="text" name="adsense_publisher_id" value="{{ setting('adsense_publisher_id', '') }}" placeholder="ca-pub-XXXXXXXXXXXXXXXX" class="{{ $fieldClass }}" />
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Auto Ads script tag <span class="text-slate-400 font-normal">(optional: if empty, the script is built from the Publisher ID)</span></label>
                                    <textarea name="adsense_code" rows="3" placeholder="<script async src=...></script>" class="{{ $fieldClass }}">{{ setting('adsense_code', '') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Custom Ad Networks Settings -->
                        <div x-show="webAdsMode === 'custom'" class="space-y-4" x-cloak>
                            <!-- Placements -->
                            <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100 dark:border-zinc-800">
                                    <div class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                        <i data-lucide="layout-grid" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Layout Placement Slots</h5>
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500">Inject custom banners or scripts at specific web layout slots</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    @foreach($webSlots as $prefix => $slot)
                                    <div class="p-4 bg-slate-50/60 dark:bg-zinc-950/40 border border-slate-200 dark:border-zinc-800 rounded-xl space-y-3">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-2">
                                                <i data-lucide="{{ $slot['icon'] }}" class="w-3.5 h-3.5 text-indigo-500"></i>
                                                <span class="text-xs font-semibold text-slate-900 dark:text-zinc-100">{{ $slot['label'] }}</span>
                                            </div>
                                            <select name="{{ $prefix }}_status" class="{{ $slotSelectClass }}">{!! $statusOptions($prefix . '_status') !!}</select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-slate-500 dark:text-zinc-400 mb-1">Snippet Code</label>
                                            <textarea name="{{ $prefix }}_code" rows="3" placeholder="HTML / JS code snippet..." class="{{ $fieldClass }}">{{ setting($prefix . '_code', '') }}</textarea>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Custom Scripts -->
                            <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                            <i data-lucide="code" class="w-4 h-4"></i>
                                        </div>
                                        <div>
                                            <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Global Third-Party Scripts</h5>
                                            <p class="text-[11px] text-slate-400 dark:text-zinc-500">Header injection scripts (e.g. Popunder, PropellerAds)</p>
                                        </div>
                                    </div>
                                    <div class="w-32">
                                        <select name="custom_web_ads_status" class="{{ $cardSelectClass }}">{!! $statusOptions('custom_web_ads_status') !!}</select>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Header Script Tag</label>
                                        <textarea name="custom_web_ads_header_script" rows="3" placeholder="<script>...</script>" class="{{ $fieldClass }}">{{ setting('custom_web_ads_header_script', '') }}</textarea>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Banner Embed Code</label>
                                        <textarea name="custom_web_ads_banner_code" rows="3" placeholder="<iframe ...> or <div>...</div>" class="{{ $fieldClass }}">{{ setting('custom_web_ads_banner_code', '') }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- VAST Video Player In-Stream Ads (Web Player) -->
                        <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-xs">
                                        <i data-lucide="play-square" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">VAST Video Player Ads (Web In-Stream)</h5>
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500">Preroll video ads delivered directly inside the web drama video player</p>
                                    </div>
                                </div>
                                <div class="w-32">
                                    <select name="web_vast_status" class="{{ $cardSelectClass }}">{!! $statusOptions('web_vast_status', true) !!}</select>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="md:col-span-3">
                                    <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">VAST XML Tag URL</label>
                                    <input type="url" name="web_vast_url" value="{{ setting('web_vast_url', $vastDefaultUrl) }}" placeholder="https://ad-network.com/vast.xml" class="{{ $fieldClass }}" />
                                    <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">Supports IAB standard VAST 2.0 / 3.0 / 4.0 XML tags containing linear video ad creatives</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Skip Countdown (Seconds)</label>
                                    <input type="number" min="0" max="120" name="web_vast_skip_seconds" value="{{ setting('web_vast_skip_seconds', '5') }}" class="{{ $fieldClass }}" />
                                    <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">Number of seconds before "Skip Ad" appears (0 = unskippable)</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Ad Frequency (Episodes)</label>
                                    <input type="number" min="1" max="50" name="web_vast_frequency" value="{{ setting('web_vast_frequency', '2') }}" class="{{ $fieldClass }}" />
                                    <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">1 = plays on every episode, 2 = every 2 episodes, etc.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Disabled Info State -->
                        <div x-show="webAdsMode === 'disabled'" class="p-8 bg-slate-50/50 dark:bg-zinc-950/20 border border-dashed border-slate-200 dark:border-zinc-800 rounded-2xl text-center text-slate-500 dark:text-zinc-400 text-xs flex flex-col items-center justify-center gap-2" x-cloak>
                            <i data-lucide="eye-off" class="w-8 h-8 text-slate-400 dark:text-zinc-600 mb-1"></i>
                            <span class="font-bold text-slate-700 dark:text-zinc-300">Web Ads are currently Disabled</span>
                            <p class="max-w-md text-[11px] text-slate-400 dark:text-zinc-500">
                                No AdSense or custom ad scripts are added to the website. Select Google AdSense or Custom Network Scripts above to start. VAST video ads in the web player are set separately (card above).
                            </p>
                        </div>
                    </div>

                    <!-- MOBILE ADS TAB -->
                    <div x-show="adsSubTab === 'mobile'" class="space-y-6">

                        <!-- Master Mobile Configuration Card -->
                        <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                        <i data-lucide="sliders" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-semibold text-slate-900 dark:text-zinc-100">Global Configuration</h4>
                                        <p class="text-xs text-slate-500 dark:text-zinc-400">Master controls for mobile application advertising and provider selection</p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Active
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-zinc-300 mb-1.5">Advertising Status</label>
                                    <select name="app_ads_enabled" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                        <option value="disabled" @selected(!setting_enabled('app_ads_enabled', true))>Disabled (No ads in mobile app)</option>
                                        <option value="enabled" @selected(setting_enabled('app_ads_enabled', true))>Enabled (Serve ads via selected provider)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-zinc-300 mb-1.5">Primary Provider</label>
                                    <select name="app_ad_provider" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                        @foreach(['mediation' => 'Mediation (several networks)', 'vast' => 'VAST video tag (rewarded unlocks)', 'admob' => 'Google AdMob', 'applovin' => 'AppLovin MAX', 'unity' => 'Unity Ads', 'ironsource' => 'IronSource LevelPlay', 'meta' => 'Meta Audience Network (through AdMob mediation)'] as $value => $label)
                                        <option value="{{ $value }}" @selected(setting('app_ad_provider', 'mediation') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-zinc-300 mb-1.5">Ad format for rewards</label>
                                    <select name="app_ad_type" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                        <option value="rewarded" @selected(setting('app_ad_type', 'interstitial') === 'rewarded')>Rewarded Video (Coins upon completion)</option>
                                        <option value="interstitial" @selected(setting('app_ad_type', 'interstitial') === 'interstitial')>Interstitial Only (Standard full-screen)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 p-3 rounded-xl text-xs border bg-indigo-50/50 text-indigo-700 border-indigo-100 dark:bg-indigo-950/20 dark:text-indigo-300 dark:border-indigo-900/50">
                                <i data-lucide="info" class="w-4 h-4 shrink-0 text-indigo-500"></i>
                                <span>
                                    Mediation: the app tries the enabled networks in the order set in the Mediation tab and falls back to the next one.
                                    Where and how often ads appear is set in <a href="{{ url('/payments/ad-placements') }}" class="underline font-medium">Monetization &rarr; Ad Placements</a>.
                                </span>
                            </div>
                        </div>

                        <!-- Platform Segmented Navigation -->
                        <div class="flex items-center justify-between pt-2">
                            <div class="inline-flex p-1 bg-slate-100 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl gap-1">
                                <button type="button" @click="adsPlatform = 'android'" :class="adsPlatform === 'android' ? 'bg-white dark:bg-zinc-800 text-slate-900 dark:text-zinc-100 shadow-sm font-semibold' : 'text-slate-600 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-200 font-medium'" class="px-3.5 py-1.5 text-xs rounded-lg transition-all flex items-center gap-2">
                                    <i data-lucide="smartphone" class="w-3.5 h-3.5"></i>
                                    <span>Android SDK</span>
                                </button>
                                <button type="button" @click="adsPlatform = 'ios'" :class="adsPlatform === 'ios' ? 'bg-white dark:bg-zinc-800 text-slate-900 dark:text-zinc-100 shadow-sm font-semibold' : 'text-slate-600 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-200 font-medium'" class="px-3.5 py-1.5 text-xs rounded-lg transition-all flex items-center gap-2">
                                    <i data-lucide="apple" class="w-3.5 h-3.5"></i>
                                    <span>iOS SDK</span>
                                </button>
                                <button type="button" @click="adsPlatform = 'vast'" :class="adsPlatform === 'vast' ? 'bg-white dark:bg-zinc-800 text-slate-900 dark:text-zinc-100 shadow-sm font-semibold' : 'text-slate-600 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-200 font-medium'" class="px-3.5 py-1.5 text-xs rounded-lg transition-all flex items-center gap-2">
                                    <i data-lucide="play-square" class="w-3.5 h-3.5"></i>
                                    <span>VAST Video Ads</span>
                                </button>
                                <button type="button" @click="adsPlatform = 'mediation'" :class="adsPlatform === 'mediation' ? 'bg-white dark:bg-zinc-800 text-slate-900 dark:text-zinc-100 shadow-sm font-semibold' : 'text-slate-600 dark:text-zinc-400 hover:text-slate-900 dark:hover:text-zinc-200 font-medium'" class="px-3.5 py-1.5 text-xs rounded-lg transition-all flex items-center gap-2">
                                    <i data-lucide="git-merge" class="w-3.5 h-3.5"></i>
                                    <span>Mediation & Waterfall</span>
                                </button>
                            </div>
                        </div>

                        @foreach(['android' => 'ANDROID ADS', 'ios' => 'IOS ADS'] as $plat => $platHeading)
                        <!-- SUB-TAB {{ $platHeading }} -->
                        <div x-show="adsPlatform === '{{ $plat }}'" class="space-y-4">
                            @foreach($platformNetworks as $net => $cfg)
                            <!-- {{ $cfg['title'] }} ({{ $plat }}) -->
                            <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-lg {{ $cfg['badgeClass'] }} flex items-center justify-center font-bold text-xs">
                                            {{ $cfg['badge'] }}
                                        </div>
                                        <div>
                                            <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">{{ $cfg['title'] }}</h5>
                                            <p class="text-[11px] text-slate-400 dark:text-zinc-500">{{ $cfg['desc'][$plat] }}</p>
                                        </div>
                                    </div>
                                    <div class="w-32">
                                        <select name="{{ $net }}_status_{{ $plat }}" class="{{ $cardSelectClass }}">{!! $statusOptions($net . '_status_' . $plat) !!}</select>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    @foreach($cfg['fields'] as $field)
                                    @php $key = $net . '_' . $field['suffix'] . '_' . $plat; @endphp
                                    <div class="{{ !empty($field['span']) ? 'md:col-span-2' : '' }}">
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">{{ $field['label'] }}</label>
                                        <input type="text" name="{{ $key }}" value="{{ setting($key, $field['defaults'][$plat] ?? '') }}" placeholder="{{ $field['placeholder'] }}" class="{{ $fieldClass }}" />
                                        @if(!empty($field['hint']))
                                        <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-1">Also put this App ID in <code>{{ $plat === 'ios' ? 'Mobile/ios/Runner/Info.plist' : 'Mobile/android/app/src/main/AndroidManifest.xml' }}</code> ({{ $plat === 'ios' ? 'GADApplicationIdentifier' : 'com.google.android.gms.ads.APPLICATION_ID' }}) before building the app. The app cannot read it from here at start-up.</p>
                                        @endif
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endforeach

                        <!-- SUB-TAB: VAST VIDEO ADS (MOBILE) -->
                        <div x-show="adsPlatform === 'vast'" class="space-y-4">
                            <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-xs">
                                            <i data-lucide="play-square" class="w-4 h-4"></i>
                                        </div>
                                        <div>
                                            <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">VAST In-Stream Video Ads (Mobile Player)</h5>
                                            <p class="text-[11px] text-slate-400 dark:text-zinc-500">Direct VAST video tag for in-app preroll and rewarded video playback</p>
                                        </div>
                                    </div>
                                    <div class="w-32">
                                        <select name="app_vast_status" class="{{ $cardSelectClass }}">{!! $statusOptions('app_vast_status', true) !!}</select>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="md:col-span-3">
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Mobile VAST Tag URL</label>
                                        <input type="url" name="app_vast_url" value="{{ setting('app_vast_url', $vastDefaultUrl) }}" placeholder="https://ad-network.com/mobile-vast.xml" class="{{ $fieldClass }}" />
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">XML endpoint containing video creatives, tracking pixels, and click-through URLs</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Skip Countdown (Seconds)</label>
                                        <input type="number" min="0" max="120" name="app_vast_skip_seconds" value="{{ setting('app_vast_skip_seconds', '5') }}" class="{{ $fieldClass }}" />
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">Seconds required before user can skip the video ad (0 = unskippable)</p>
                                    </div>
                                    <div class="md:col-span-2 flex items-start gap-2 p-3 rounded-xl bg-slate-50 dark:bg-zinc-950/40 border border-slate-200 dark:border-zinc-800 text-[11.5px] text-slate-600 dark:text-zinc-400">
                                        <span>When the app plays VAST ads (before an episode, between episodes, rewarded unlocks) and how often is set in <a href="{{ url('/payments/ad-placements') }}" class="underline font-medium">Monetization &rarr; Ad Placements</a> (format <i>VAST</i>).</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SUB-TAB: MEDIATION -->
                        <style>
                            .med-row{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,2fr) 64px;align-items:center;gap:16px;padding:12px 0;border-top:1px solid #f1f1f3}
                            .dark .med-row{border-color:#24242f}
                            .med-row:first-child{border-top:0}
                            .med-logo{width:30px;height:30px;border-radius:8px;display:grid;place-items:center;font-size:11px;font-weight:700;color:#fff;flex-shrink:0}
                            .med-chip{font-size:10.5px;padding:1px 6px;border-radius:999px;border:1px solid #e4e4e7;color:#a1a1aa}
                            .med-chip.on{border-color:#a7f3d0;background:#ecfdf5;color:#047857}
                            .dark .med-chip{border-color:#2e2e3a}
                            .dark .med-chip.on{border-color:#065f46;background:rgba(6,95,70,.25);color:#6ee7b7}
                            .med-bar{height:8px;border-radius:99px;background:#f1f1f3;overflow:hidden}
                            .dark .med-bar{background:#24242f}
                            .med-bar i{display:block;height:100%;border-radius:99px;transition:width .2s}
                            .med-num{width:64px;height:34px;border:1px solid #e4e4e7;border-radius:8px;text-align:center;font:500 13px ui-monospace,monospace;background:transparent}
                            .dark .med-num{border-color:#2e2e3a;color:#f4f1ea}
                            .med-seg{display:inline-grid;grid-template-columns:1fr 1fr;padding:3px;border-radius:10px;background:#f4f4f5;border:1px solid #e4e4e7;width:100%}
                            .dark .med-seg{background:#1c1c26;border-color:#2e2e3a}
                            .med-seg button{padding:8px 10px;border-radius:7px;text-align:start}
                            .med-seg button.on{background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.08)}
                            .dark .med-seg button.on{background:#0b0b10}
                            .med-seg b{display:block;font-size:12.5px;font-weight:600}
                            .med-seg span{display:block;font-size:11px;color:#71717a;margin-top:1px}
                        </style>
                        <div x-show="adsPlatform === 'mediation'" class="space-y-4"
                             x-data="{ mode: @js($mediationMode), w: @js($mediationWeights),
                                       get total() { return Object.values(this.w).reduce((a, b) => a + (parseInt(b) || 0), 0); },
                                       share(n) { return this.total ? Math.round((parseInt(this.w[n]) || 0) * 100 / this.total) : 0; },
                                       get order() { return Object.keys(this.w).filter(n => (parseInt(this.w[n]) || 0) > 0).sort((a, b) => this.w[b] - this.w[a]); },
                                       get packed() { return Object.keys(this.w).map(n => n + ':' + Math.max(0, Math.min(100, parseInt(this.w[n]) || 0))).join(','); } }">
                            <input type="hidden" name="ad_mediation_mode" :value="mode">
                            <input type="hidden" name="ad_mediation_weights" :value="packed">

                            <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-5">
                                <div class="flex items-start justify-between gap-4 pb-3 border-b border-slate-100 dark:border-zinc-800">
                                    <div>
                                        <h5 class="text-sm font-semibold text-slate-900 dark:text-zinc-100">Mediation</h5>
                                        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Used when <b>Primary Provider</b> is <i>Mediation</i>. The app tries the networks in this order and falls back to the next one when an ad does not load. Same setup for Android and iOS.</p>
                                    </div>
                                </div>

                                <div>
                                    <div class="text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-2">How the first network is chosen</div>
                                    <div class="med-seg">
                                        <button type="button" :class="mode === 'priority' && 'on'" @click="mode = 'priority'"><b class="text-slate-900 dark:text-zinc-100">Priority</b><span>Always start with the highest weight</span></button>
                                        <button type="button" :class="mode === 'rotation' && 'on'" @click="mode = 'rotation'"><b class="text-slate-900 dark:text-zinc-100">Rotation</b><span>Share requests by weight</span></button>
                                    </div>
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <div class="text-xs font-semibold text-slate-700 dark:text-zinc-300">Weights</div>
                                        <div class="text-[11px] text-slate-400">0 = not used · 0–100</div>
                                    </div>
                                    @foreach($mediationNetworks as $net => $meta)
                                    <div class="med-row">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="med-logo" style="{{ $meta['style'] }}">{{ $meta['logo'] }}</span>
                                            <div class="min-w-0">
                                                <div class="text-[13px] font-medium text-slate-900 dark:text-zinc-100 truncate">{{ $meta['label'] }}</div>
                                                <div class="flex gap-1 mt-0.5">
                                                    <span class="med-chip {{ setting_enabled($net . '_status_android') ? 'on' : '' }}">Android {{ setting_enabled($net . '_status_android') ? 'on' : 'off' }}</span>
                                                    <span class="med-chip {{ setting_enabled($net . '_status_ios') ? 'on' : '' }}">iOS {{ setting_enabled($net . '_status_ios') ? 'on' : 'off' }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <input type="range" min="0" max="100" step="5" x-model.number="w.{{ $net }}" class="flex-1">
                                            <span class="text-[11px] text-slate-500 w-10 text-end" x-text="share('{{ $net }}') + '%'"></span>
                                        </div>
                                        <input type="number" min="0" max="100" class="med-num" x-model.number="w.{{ $net }}" aria-label="{{ $meta['aria'] }}">
                                    </div>
                                    @endforeach
                                </div>

                                <div class="flex items-start gap-2 p-3 rounded-xl bg-slate-50 dark:bg-zinc-950/40 border border-slate-200 dark:border-zinc-800 text-xs text-slate-600 dark:text-zinc-400">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 mt-px"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
                                    <span>
                                        <template x-if="order.length === 0"><span class="text-amber-700 dark:text-amber-300">All weights are 0: no network is used in Mediation mode.</span></template>
                                        <template x-if="order.length > 0"><span>Order: <b class="text-slate-900 dark:text-zinc-100" x-text="order.join(' → ')"></b><span x-show="mode === 'rotation'"> (first network drawn by weight on each request)</span>. A network must also be <b>enabled</b> with its IDs in the Android / iOS tabs.</span></template>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-zinc-800">
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-100 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                            <i data-lucide="check" class="w-4 h-4"></i> <span>Save Ads Settings</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
