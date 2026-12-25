@php
    $mediationWeights = ['admob' => 0, 'applovin' => 0, 'unity' => 0, 'ironsource' => 0];
    $rawWeights = (string) setting('ad_mediation_weights', 'admob:50,applovin:30,unity:20,ironsource:0');
    if (trim($rawWeights) === '') {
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
@endphp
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

                    <form method="POST" action="{{ url('/') }}/settings/ads" class="space-y-6">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">                        <input type="hidden" name="_method" value="PUT">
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
                                        <option value="disabled">Disabled (No display ads on website)</option>
                                        <option value="adsense">Google AdSense (Automated ads & tags)</option>
                                        <option value="custom">Custom Network Scripts (Targeted slot placements)</option>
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
                                        <input type="text" name="adsense_publisher_id" value="{{ setting('adsense_publisher_id', '') }}" placeholder="ca-pub-XXXXXXXXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Auto Ads script tag <span class="text-slate-400 font-normal">(optional: if empty, the script is built from the Publisher ID)</span></label>
                                        <textarea name="adsense_code" rows="3" placeholder="<script async src=...></script>" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">{{ setting('adsense_code', '') }}</textarea>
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
                                        <!-- Placement 1: Above Header -->
                                        <div class="p-4 bg-slate-50/60 dark:bg-zinc-950/40 border border-slate-200 dark:border-zinc-800 rounded-xl space-y-3">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <i data-lucide="arrow-up-to-line" class="w-3.5 h-3.5 text-indigo-500"></i>
                                                    <span class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Above Header</span>
                                                </div>
                                                <select name="web_ad_above_header_status" class="px-2 py-1 text-xs bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                    <option value="disabled" @selected(! setting_enabled('web_ad_above_header_status'))>Disabled</option>
                                                    <option value="enabled" >Enabled</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-medium text-slate-500 dark:text-zinc-400 mb-1">Snippet Code</label>
                                                <textarea name="web_ad_above_header_code" rows="3" placeholder="HTML / JS code snippet..." class="w-full px-3 py-2 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">{{ setting('web_ad_above_header_code', '') }}</textarea>
                                            </div>
                                        </div>

                                        <!-- Placement 2: Below Header -->
                                        <div class="p-4 bg-slate-50/60 dark:bg-zinc-950/40 border border-slate-200 dark:border-zinc-800 rounded-xl space-y-3">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <i data-lucide="arrow-down-to-line" class="w-3.5 h-3.5 text-indigo-500"></i>
                                                    <span class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Below Header</span>
                                                </div>
                                                <select name="web_ad_below_header_status" class="px-2 py-1 text-xs bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                    <option value="disabled" @selected(! setting_enabled('web_ad_below_header_status'))>Disabled</option>
                                                    <option value="enabled" >Enabled</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-medium text-slate-500 dark:text-zinc-400 mb-1">Snippet Code</label>
                                                <textarea name="web_ad_below_header_code" rows="3" placeholder="HTML / JS code snippet..." class="w-full px-3 py-2 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">{{ setting('web_ad_below_header_code', '') }}</textarea>
                                            </div>
                                        </div>

                                        <!-- Placement 3: Below Player -->
                                        <div class="p-4 bg-slate-50/60 dark:bg-zinc-950/40 border border-slate-200 dark:border-zinc-800 rounded-xl space-y-3">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <i data-lucide="play-circle" class="w-3.5 h-3.5 text-indigo-500"></i>
                                                    <span class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Below Player & Episodes</span>
                                                </div>
                                                <select name="web_ad_below_player_status" class="px-2 py-1 text-xs bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                    <option value="disabled" @selected(! setting_enabled('web_ad_below_player_status'))>Disabled</option>
                                                    <option value="enabled" >Enabled</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-medium text-slate-500 dark:text-zinc-400 mb-1">Snippet Code</label>
                                                <textarea name="web_ad_below_player_code" rows="3" placeholder="HTML / JS code snippet..." class="w-full px-3 py-2 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">{{ setting('web_ad_below_player_code', '') }}</textarea>
                                            </div>
                                        </div>

                                        <!-- Placement 4: Above Footer -->
                                        <div class="p-4 bg-slate-50/60 dark:bg-zinc-950/40 border border-slate-200 dark:border-zinc-800 rounded-xl space-y-3">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <i data-lucide="layout" class="w-3.5 h-3.5 text-indigo-500"></i>
                                                    <span class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Above Footer</span>
                                                </div>
                                                <select name="web_ad_above_footer_status" class="px-2 py-1 text-xs bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                    <option value="disabled" @selected(! setting_enabled('web_ad_above_footer_status'))>Disabled</option>
                                                    <option value="enabled" >Enabled</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-medium text-slate-500 dark:text-zinc-400 mb-1">Snippet Code</label>
                                                <textarea name="web_ad_above_footer_code" rows="3" placeholder="HTML / JS code snippet..." class="w-full px-3 py-2 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">{{ setting('web_ad_above_footer_code', '') }}</textarea>
                                            </div>
                                        </div>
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
                                            <select name="custom_web_ads_status" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                <option value="disabled" >Disabled</option>
                                                <option value="enabled" >Enabled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Header Script Tag</label>
                                            <textarea name="custom_web_ads_header_script" rows="3" placeholder="<script>...</script>" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">{{ setting('custom_web_ads_header_script', '') }}</textarea>
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Banner Embed Code</label>
                                            <textarea name="custom_web_ads_banner_code" rows="3" placeholder="<iframe ...> or <div>...</div>" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">{{ setting('custom_web_ads_banner_code', '') }}</textarea>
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
                                        <select name="web_vast_status" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                            <option value="disabled" >Disabled</option>
                                            <option value="enabled" @selected(setting_enabled('web_vast_status'))>Enabled</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="md:col-span-3">
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">VAST XML Tag URL</label>
                                        <input type="url" name="web_vast_url" value="{{ setting('web_vast_url', 'https://pubads.g.doubleclick.net/gampad/ads?iu=/21775744923/external/single_preroll_skippable&sz=640x480&ciu_szs=300x250%2C728x90&gdfp_req=1&output=vast&unviewed_position_start=1&env=vp&correlator=') }}" placeholder="https://ad-network.com/vast.xml" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">Supports IAB standard VAST 2.0 / 3.0 / 4.0 XML tags containing linear video ad creatives</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Skip Countdown (Seconds)</label>
                                        <input type="number" min="0" max="120" name="web_vast_skip_seconds" value="{{ setting('web_vast_skip_seconds', '5') }}" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">Number of seconds before "Skip Ad" appears (0 = unskippable)</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Ad Frequency (Episodes)</label>
                                        <input type="number" min="1" max="50" name="web_vast_frequency" value="{{ setting('web_vast_frequency', '2') }}" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">1 = plays on every episode, 2 = every 2 episodes, etc.</p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                    <p class="text-[11px] text-slate-400 dark:text-zinc-500 max-w-xl">Works with any VAST 2/3/4 tag (Adcash, Adsterra, Monetag, Aniview, GAM…): wrapper chains (<code>VASTAdTagURI</code>) are followed, <code>[TIMESTAMP]</code>/<code>[CACHEBUSTING]</code>/<code>[IP]</code>/<code>[UA]</code>/<code>[DOMAIN]</code>/<code>[PAGEURL]</code>/<code>[COUNTRY]</code> macros are filled in, impression + quartile + click trackers are fired, and tags without CORS headers are fetched through the site's own <code>/ads/vast-proxy</code>.</p>
                                    <button type="submit" formaction="{{ url('/settings/ads/test-vast') }}" formmethod="POST" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-200 dark:border-zinc-700 text-xs font-semibold text-slate-700 dark:text-zinc-200 hover:bg-slate-50 dark:hover:bg-zinc-900 whitespace-nowrap">
                                        <i data-lucide="activity" class="w-3.5 h-3.5"></i><span>Test VAST tag</span>
                                    </button>
                                </div>
                            </div>

                            <!-- VIP ad-free + rewarded unlock -->
                            <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100 dark:border-zinc-800">
                                    <div class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold text-xs">
                                        <i data-lucide="crown" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">VIP members &amp; rewarded web unlock</h5>
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500">Hide every ad for VIP members and sell "Go VIP — remove ads" to everyone else</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="flex items-center justify-between p-3 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800">
                                        <div>
                                            <span class="block text-xs font-semibold text-slate-800 dark:text-zinc-200">VIP members see no ads</span>
                                            <span class="block text-[10px] text-slate-500">Slots, VAST, popunder and network scripts are skipped for active VIPs.</span>
                                        </div>
                                        <select name="vip_ad_free" class="px-2.5 py-1.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                            <option value="1" @selected(setting_bool('vip_ad_free', true))>Yes</option>
                                            <option value="0" @selected(!setting_bool('vip_ad_free', true))>No</option>
                                        </select>
                                    </div>
                                    <div class="flex items-center justify-between p-3 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800">
                                        <div>
                                            <span class="block text-xs font-semibold text-slate-800 dark:text-zinc-200">Show "Go VIP — remove ads" banner</span>
                                            <span class="block text-[10px] text-slate-500">House promo shown to non-VIP viewers.</span>
                                        </div>
                                        <select name="ad_free_upsell_enabled" class="px-2.5 py-1.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                            <option value="1" @selected(setting_bool('ad_free_upsell_enabled', true))>Enabled</option>
                                            <option value="0" @selected(!setting_bool('ad_free_upsell_enabled', true))>Disabled</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">VIP upsell text</label>
                                        <input type="text" name="ad_free_upsell_text" maxlength="160" value="{{ setting('ad_free_upsell_text', 'Go VIP — remove all ads and watch every episode uninterrupted.') }}" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Upsell button label</label>
                                        <input type="text" name="ad_free_upsell_button" maxlength="40" value="{{ setting('ad_free_upsell_button', 'Go VIP') }}" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                    </div>
                                    <div class="flex items-center justify-between p-3 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800">
                                        <div>
                                            <span class="block text-xs font-semibold text-slate-800 dark:text-zinc-200">Rewarded web ad unlocks</span>
                                            <span class="block text-[10px] text-slate-500">Locked episodes can be unlocked by watching a VAST ad (needs the VAST card below).</span>
                                        </div>
                                        <select name="web_ad_unlock_enabled" class="px-2.5 py-1.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                            <option value="1" @selected(setting_bool('web_ad_unlock_enabled', true))>Enabled</option>
                                            <option value="0" @selected(!setting_bool('web_ad_unlock_enabled', true))>Disabled</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Minimum ad watch time (seconds)</label>
                                        <input type="number" min="5" max="120" name="web_ad_min_seconds" value="{{ (int) setting('web_ad_min_seconds', 15) }}" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">A web unlock is only accepted after this many seconds on the ad ticket.</p>
                                    </div>
                                </div>
                            </div>

                            <!-- External ad networks -->
                            <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100 dark:border-zinc-800">
                                    <div class="w-7 h-7 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 flex items-center justify-center font-bold text-xs">
                                        <i data-lucide="network" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Ad networks (Adsterra, Monetag, Ezoic, popunder)</h5>
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500">Paste the network's script — it loads on every public page for non-VIP visitors</p>
                                    </div>
                                </div>
                                @foreach(['adsterra' => 'Adsterra', 'monetag' => 'Monetag', 'ezoic' => 'Ezoic'] as $__netKey => $__netLabel)
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-start">
                                    <div class="flex items-center justify-between md:col-span-1 p-3 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800">
                                        <span class="text-xs font-semibold text-slate-800 dark:text-zinc-200">{{ $__netLabel }}</span>
                                        <select name="adnet_{{ $__netKey }}_status" class="px-2 py-1 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                            <option value="disabled" @selected(!setting_enabled('adnet_{{ $__netKey }}_status'))>Off</option>
                                            <option value="enabled" @selected(setting_enabled('adnet_{{ $__netKey }}_status'))>On</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-3">
                                        <textarea name="adnet_{{ $__netKey }}_code" rows="2" placeholder="<script src=&quot;//network.example/script.js&quot;></script>" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">{{ setting('adnet_' . $__netKey . '_code', '') }}</textarea>
                                    </div>
                                </div>
                                @endforeach
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-start pt-2 border-t border-slate-100 dark:border-zinc-800">
                                    <div class="flex items-center justify-between md:col-span-1 p-3 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800">
                                        <span class="text-xs font-semibold text-slate-800 dark:text-zinc-200">Popunder</span>
                                        <select name="adnet_popunder_status" class="px-2 py-1 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                            <option value="disabled" @selected(!setting_enabled('adnet_popunder_status'))>Off</option>
                                            <option value="enabled" @selected(setting_enabled('adnet_popunder_status'))>On</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-3">
                                        <textarea name="adnet_popunder_code" rows="2" placeholder="<script>...popunder network script...</script>" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">{{ setting('adnet_popunder_code', '') }}</textarea>
                                        <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">Injected at most once per browser session — keeps popunders from firing on every page view.</p>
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
                                            <option value="disabled" >Disabled (No ads in mobile app)</option>
                                            <option value="enabled" @selected(setting_enabled('app_ads_enabled'))>Enabled (Serve ads via selected provider)</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-zinc-300 mb-1.5">Primary Provider</label>
                                        <select name="app_ad_provider" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                            <option value="mediation" @selected(((string) setting('app_ad_provider', 'mediation')) === 'mediation')>Mediation (several networks)</option>
                                            <option value="vast" >VAST video tag (rewarded unlocks)</option>
                                            <option value="admob" >Google AdMob</option>
                                            <option value="applovin" >AppLovin MAX</option>
                                            <option value="unity" >Unity Ads</option>
                                            <option value="ironsource" >IronSource LevelPlay</option>
                                            <option value="meta" >Meta Audience Network (through AdMob mediation)</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 dark:text-zinc-300 mb-1.5">Ad format for rewards</label>
                                        <select name="app_ad_type" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                            <option value="rewarded" >Rewarded Video (Coins upon completion)</option>
                                            <option value="interstitial" @selected(((string) setting('app_ad_type', 'interstitial')) === 'interstitial')>Interstitial Only (Standard full-screen)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 p-3 rounded-xl text-xs border bg-indigo-50/50 text-indigo-700 border-indigo-100 dark:bg-indigo-950/20 dark:text-indigo-300 dark:border-indigo-900/50">
                                    <i data-lucide="info" class="w-4 h-4 shrink-0 text-indigo-500"></i>
                                    <span>
                                                                                    Mediation: the app tries the enabled networks in the order set in the Mediation tab and falls back to the next one.
                                                                                Where and how often ads appear is set in <a href="{{ url('/') }}/payments/ad-placements" class="underline font-medium">Monetization &rarr; Ad Placements</a>.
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

                            <!-- SUB-TAB 1: ANDROID ADS -->
                            <div x-show="adsPlatform === 'android'" class="space-y-4">
                                <!-- Google AdMob (Android) -->
                                <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-xs">
                                                G
                                            </div>
                                            <div>
                                                <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Google AdMob</h5>
                                                <p class="text-[11px] text-slate-400 dark:text-zinc-500">Android SDK parameters and unit identifiers</p>
                                            </div>
                                        </div>
                                        <div class="w-32">
                                            <select name="admob_status_android" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                <option value="disabled" @selected(! setting_enabled('admob_status_android'))>Disabled</option>
                                                <option value="enabled" >Enabled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Application ID</label>
                                            <input type="text" name="admob_app_id_android" value="{{ setting('admob_app_id_android', '') }}" placeholder="ca-app-pub-XXXXXXXXXXXXXXXX~XXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                            <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-1">Also put this App ID in <code>Mobile/android/app/src/main/AndroidManifest.xml</code> (com.google.android.gms.ads.APPLICATION_ID) before building the app. The app cannot read it from here at start-up.</p>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Banner Unit ID</label>
                                            <input type="text" name="admob_banner_id_android" value="{{ setting('admob_banner_id_android', 'ca-app-pub-3940256099942544/9214589741') }}" placeholder="ca-app-pub-XXXXXXXXXXXXXXXX/XXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Interstitial Unit ID</label>
                                            <input type="text" name="admob_interstitial_id_android" value="{{ setting('admob_interstitial_id_android', 'ca-app-pub-3940256099942544/1033173712') }}" placeholder="ca-app-pub-XXXXXXXXXXXXXXXX/XXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Rewarded Video Unit ID</label>
                                            <input type="text" name="admob_rewarded_id_android" value="{{ setting('admob_rewarded_id_android', 'ca-app-pub-3940256099942544/5224354917') }}" placeholder="ca-app-pub-XXXXXXXXXXXXXXXX/XXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                    </div>
                                </div>

                                <!-- AppLovin MAX (Android) -->
                                <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 flex items-center justify-center font-bold text-xs">
                                                AL
                                            </div>
                                            <div>
                                                <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">AppLovin MAX</h5>
                                                <p class="text-[11px] text-slate-400 dark:text-zinc-500">MAX mediation SDK key and ad unit IDs</p>
                                            </div>
                                        </div>
                                        <div class="w-32">
                                            <select name="applovin_status_android" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                <option value="disabled" @selected(! setting_enabled('applovin_status_android'))>Disabled</option>
                                                <option value="enabled" >Enabled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">SDK Key</label>
                                            <input type="text" name="applovin_sdk_key_android" value="{{ setting('applovin_sdk_key_android', '') }}" placeholder="AppLovin SDK Key" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Banner Unit ID</label>
                                            <input type="text" name="applovin_banner_id_android" value="{{ setting('applovin_banner_id_android', '') }}" placeholder="AppLovin Banner ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Interstitial Unit ID</label>
                                            <input type="text" name="applovin_interstitial_id_android" value="{{ setting('applovin_interstitial_id_android', '') }}" placeholder="AppLovin Interstitial ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Rewarded Video Unit ID</label>
                                            <input type="text" name="applovin_rewarded_id_android" value="{{ setting('applovin_rewarded_id_android', '') }}" placeholder="AppLovin Rewarded ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                    </div>
                                </div>

                                <!-- Unity Ads (Android) -->
                                <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-zinc-900 dark:text-zinc-100 flex items-center justify-center font-bold text-xs">
                                                U
                                            </div>
                                            <div>
                                                <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Unity Ads</h5>
                                                <p class="text-[11px] text-slate-400 dark:text-zinc-500">Monetization game ID and placement IDs</p>
                                            </div>
                                        </div>
                                        <div class="w-32">
                                            <select name="unity_status_android" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                <option value="disabled" @selected(! setting_enabled('unity_status_android'))>Disabled</option>
                                                <option value="enabled" >Enabled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Game ID</label>
                                            <input type="text" name="unity_game_id_android" value="{{ setting('unity_game_id_android', '800112275') }}" placeholder="Unity Game ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Banner Placement ID</label>
                                            <input type="text" name="unity_banner_id_android" value="{{ setting('unity_banner_id_android', 'Banner_Android') }}" placeholder="Banner placement" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Interstitial Placement ID</label>
                                            <input type="text" name="unity_interstitial_id_android" value="{{ setting('unity_interstitial_id_android', 'Interstitial_Android') }}" placeholder="Interstitial placement" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Rewarded Placement ID</label>
                                            <input type="text" name="unity_rewarded_id_android" value="{{ setting('unity_rewarded_id_android', 'Rewarded_Android') }}" placeholder="Rewarded placement" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                    </div>
                                </div>

                                <!-- IronSource LevelPlay (Android) -->
                                <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-cyan-50 dark:bg-cyan-950/40 text-cyan-600 dark:text-cyan-400 flex items-center justify-center font-bold text-xs">
                                                IS
                                            </div>
                                            <div>
                                                <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">IronSource LevelPlay</h5>
                                                <p class="text-[11px] text-slate-400 dark:text-zinc-500">LevelPlay mediation App Key and ad placements</p>
                                            </div>
                                        </div>
                                        <div class="w-32">
                                            <select name="ironsource_status_android" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                <option value="disabled" @selected(! setting_enabled('ironsource_status_android'))>Disabled</option>
                                                <option value="enabled" >Enabled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">App Key</label>
                                            <input type="text" name="ironsource_app_key_android" value="{{ setting('ironsource_app_key_android', '') }}" placeholder="IronSource App Key" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Banner Unit ID</label>
                                            <input type="text" name="ironsource_banner_id_android" value="{{ setting('ironsource_banner_id_android', '') }}" placeholder="Banner Unit ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Interstitial Unit ID</label>
                                            <input type="text" name="ironsource_interstitial_id_android" value="{{ setting('ironsource_interstitial_id_android', '') }}" placeholder="Interstitial Unit ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Rewarded Video Unit ID</label>
                                            <input type="text" name="ironsource_rewarded_id_android" value="{{ setting('ironsource_rewarded_id_android', '') }}" placeholder="Rewarded Unit ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- SUB-TAB 2: IOS ADS -->
                            <div x-show="adsPlatform === 'ios'" class="space-y-4">
                                <!-- Google AdMob (iOS) -->
                                <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-xs">
                                                G
                                            </div>
                                            <div>
                                                <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Google AdMob</h5>
                                                <p class="text-[11px] text-slate-400 dark:text-zinc-500">iOS SDK parameters and unit identifiers</p>
                                            </div>
                                        </div>
                                        <div class="w-32">
                                            <select name="admob_status_ios" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                <option value="disabled" @selected(! setting_enabled('admob_status_ios'))>Disabled</option>
                                                <option value="enabled" >Enabled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Application ID</label>
                                            <input type="text" name="admob_app_id_ios" value="{{ setting('admob_app_id_ios', '') }}" placeholder="ca-app-pub-XXXXXXXXXXXXXXXX~XXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                            <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-1">Also put this App ID in <code>Mobile/ios/Runner/Info.plist</code> (GADApplicationIdentifier) before building the app. The app cannot read it from here at start-up.</p>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Banner Unit ID</label>
                                            <input type="text" name="admob_banner_id_ios" value="{{ setting('admob_banner_id_ios', '') }}" placeholder="ca-app-pub-XXXXXXXXXXXXXXXX/XXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Interstitial Unit ID</label>
                                            <input type="text" name="admob_interstitial_id_ios" value="{{ setting('admob_interstitial_id_ios', '') }}" placeholder="ca-app-pub-XXXXXXXXXXXXXXXX/XXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Rewarded Video Unit ID</label>
                                            <input type="text" name="admob_rewarded_id_ios" value="{{ setting('admob_rewarded_id_ios', '') }}" placeholder="ca-app-pub-XXXXXXXXXXXXXXXX/XXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                    </div>
                                </div>

                                <!-- AppLovin MAX (iOS) -->
                                <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 flex items-center justify-center font-bold text-xs">
                                                AL
                                            </div>
                                            <div>
                                                <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">AppLovin MAX</h5>
                                                <p class="text-[11px] text-slate-400 dark:text-zinc-500">MAX mediation SDK key and ad unit IDs</p>
                                            </div>
                                        </div>
                                        <div class="w-32">
                                            <select name="applovin_status_ios" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                <option value="disabled" @selected(! setting_enabled('applovin_status_ios'))>Disabled</option>
                                                <option value="enabled" >Enabled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">SDK Key</label>
                                            <input type="text" name="applovin_sdk_key_ios" value="{{ setting('applovin_sdk_key_ios', '') }}" placeholder="AppLovin SDK Key" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Banner Unit ID</label>
                                            <input type="text" name="applovin_banner_id_ios" value="{{ setting('applovin_banner_id_ios', '') }}" placeholder="AppLovin Banner ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Interstitial Unit ID</label>
                                            <input type="text" name="applovin_interstitial_id_ios" value="{{ setting('applovin_interstitial_id_ios', '') }}" placeholder="AppLovin Interstitial ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Rewarded Video Unit ID</label>
                                            <input type="text" name="applovin_rewarded_id_ios" value="{{ setting('applovin_rewarded_id_ios', '') }}" placeholder="AppLovin Rewarded ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                    </div>
                                </div>

                                <!-- Unity Ads (iOS) -->
                                <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-zinc-900 dark:text-zinc-100 flex items-center justify-center font-bold text-xs">
                                                U
                                            </div>
                                            <div>
                                                <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">Unity Ads</h5>
                                                <p class="text-[11px] text-slate-400 dark:text-zinc-500">Monetization game ID and placement IDs</p>
                                            </div>
                                        </div>
                                        <div class="w-32">
                                            <select name="unity_status_ios" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                <option value="disabled" @selected(! setting_enabled('unity_status_ios'))>Disabled</option>
                                                <option value="enabled" >Enabled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Game ID</label>
                                            <input type="text" name="unity_game_id_ios" value="{{ setting('unity_game_id_ios', '') }}" placeholder="Unity Game ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Banner Placement ID</label>
                                            <input type="text" name="unity_banner_id_ios" value="{{ setting('unity_banner_id_ios', '') }}" placeholder="Banner placement" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Interstitial Placement ID</label>
                                            <input type="text" name="unity_interstitial_id_ios" value="{{ setting('unity_interstitial_id_ios', '') }}" placeholder="Interstitial placement" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Rewarded Placement ID</label>
                                            <input type="text" name="unity_rewarded_id_ios" value="{{ setting('unity_rewarded_id_ios', '') }}" placeholder="Rewarded placement" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                    </div>
                                </div>

                                <!-- IronSource LevelPlay (iOS) -->
                                <div class="p-5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl space-y-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-zinc-800">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-cyan-50 dark:bg-cyan-950/40 text-cyan-600 dark:text-cyan-400 flex items-center justify-center font-bold text-xs">
                                                IS
                                            </div>
                                            <div>
                                                <h5 class="text-xs font-semibold text-slate-900 dark:text-zinc-100">IronSource LevelPlay</h5>
                                                <p class="text-[11px] text-slate-400 dark:text-zinc-500">LevelPlay mediation App Key and ad placements</p>
                                            </div>
                                        </div>
                                        <div class="w-32">
                                            <select name="ironsource_status_ios" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                <option value="disabled" @selected(! setting_enabled('ironsource_status_ios'))>Disabled</option>
                                                <option value="enabled" >Enabled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">App Key</label>
                                            <input type="text" name="ironsource_app_key_ios" value="{{ setting('ironsource_app_key_ios', '') }}" placeholder="IronSource App Key" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Banner Unit ID</label>
                                            <input type="text" name="ironsource_banner_id_ios" value="{{ setting('ironsource_banner_id_ios', '') }}" placeholder="Banner Unit ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Interstitial Unit ID</label>
                                            <input type="text" name="ironsource_interstitial_id_ios" value="{{ setting('ironsource_interstitial_id_ios', '') }}" placeholder="Interstitial Unit ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Rewarded Video Unit ID</label>
                                            <input type="text" name="ironsource_rewarded_id_ios" value="{{ setting('ironsource_rewarded_id_ios', '') }}" placeholder="Rewarded Unit ID" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                        </div>
                                    </div>
                                </div>
                            </div>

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
                                            <select name="app_vast_status" class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-medium text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                <option value="disabled" >Disabled</option>
                                                <option value="enabled" @selected(setting_enabled('app_vast_status'))>Enabled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div class="md:col-span-3">
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Mobile VAST Tag URL</label>
                                            <input type="url" name="app_vast_url" value="{{ setting('app_vast_url', 'https://pubads.g.doubleclick.net/gampad/ads?iu=/21775744923/external/single_preroll_skippable&sz=640x480&ciu_szs=300x250%2C728x90&gdfp_req=1&output=vast&unviewed_position_start=1&env=vp&correlator=') }}" placeholder="https://ad-network.com/mobile-vast.xml" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                            <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">XML endpoint containing video creatives, tracking pixels, and click-through URLs</p>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 dark:text-zinc-400 mb-1">Skip Countdown (Seconds)</label>
                                            <input type="number" min="0" max="120" name="app_vast_skip_seconds" value="{{ setting('app_vast_skip_seconds', '5') }}" class="w-full px-3 py-2 bg-slate-50/70 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                            <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">Seconds required before user can skip the video ad (0 = unskippable)</p>
                                        </div>
<div class="md:col-span-2 flex items-start gap-2 p-3 rounded-xl bg-slate-50 dark:bg-zinc-950/40 border border-slate-200 dark:border-zinc-800 text-[11.5px] text-slate-600 dark:text-zinc-400">
                                            <span>When the app plays VAST ads (before an episode, between episodes, rewarded unlocks) and how often is set in <a href="{{ url('/') }}/payments/ad-placements" class="underline font-medium">Monetization &rarr; Ad Placements</a> (format <i>VAST</i>).</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- SUB-TAB 3: MEDIATION (DrameReel 1.0.5: weights per network, really used by the app) -->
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
                                                                                    <div class="med-row">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="med-logo" style="background:#2563eb">G</span>
                                                    <div class="min-w-0">
                                                        <div class="text-[13px] font-medium text-slate-900 dark:text-zinc-100 truncate">AdMob</div>
                                                        <div class="flex gap-1 mt-0.5">
                                                            <span class="med-chip {{ setting_enabled('admob_status_android') ? 'on' : '' }}">{{ setting_enabled('admob_status_android') ? 'Android on' : 'Android off' }}</span>
                                                            <span class="med-chip {{ setting_enabled('admob_status_ios') ? 'on' : '' }}">{{ setting_enabled('admob_status_ios') ? 'iOS on' : 'iOS off' }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-3">
                                                    <input type="range" min="0" max="100" step="5" x-model.number="w.admob" class="flex-1">
                                                    <span class="text-[11px] text-slate-500 w-10 text-end" x-text="share('admob') + '%'"></span>
                                                </div>
                                                <input type="number" min="0" max="100" class="med-num" x-model.number="w.admob" aria-label="AdMob weight">
                                            </div>
                                                                                    <div class="med-row">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="med-logo" style="background:#ea580c">AL</span>
                                                    <div class="min-w-0">
                                                        <div class="text-[13px] font-medium text-slate-900 dark:text-zinc-100 truncate">AppLovin MAX</div>
                                                        <div class="flex gap-1 mt-0.5">
                                                            <span class="med-chip {{ setting_enabled('applovin_status_android') ? 'on' : '' }}">{{ setting_enabled('applovin_status_android') ? 'Android on' : 'Android off' }}</span>
                                                            <span class="med-chip {{ setting_enabled('applovin_status_ios') ? 'on' : '' }}">{{ setting_enabled('applovin_status_ios') ? 'iOS on' : 'iOS off' }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-3">
                                                    <input type="range" min="0" max="100" step="5" x-model.number="w.applovin" class="flex-1">
                                                    <span class="text-[11px] text-slate-500 w-10 text-end" x-text="share('applovin') + '%'"></span>
                                                </div>
                                                <input type="number" min="0" max="100" class="med-num" x-model.number="w.applovin" aria-label="AppLovin MAX weight">
                                            </div>
                                                                                    <div class="med-row">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="med-logo" style="background:#18181b">U</span>
                                                    <div class="min-w-0">
                                                        <div class="text-[13px] font-medium text-slate-900 dark:text-zinc-100 truncate">Unity Ads</div>
                                                        <div class="flex gap-1 mt-0.5">
                                                            <span class="med-chip {{ setting_enabled('unity_status_android') ? 'on' : '' }}">{{ setting_enabled('unity_status_android') ? 'Android on' : 'Android off' }}</span>
                                                            <span class="med-chip {{ setting_enabled('unity_status_ios') ? 'on' : '' }}">{{ setting_enabled('unity_status_ios') ? 'iOS on' : 'iOS off' }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-3">
                                                    <input type="range" min="0" max="100" step="5" x-model.number="w.unity" class="flex-1">
                                                    <span class="text-[11px] text-slate-500 w-10 text-end" x-text="share('unity') + '%'"></span>
                                                </div>
                                                <input type="number" min="0" max="100" class="med-num" x-model.number="w.unity" aria-label="Unity Ads weight">
                                            </div>
                                                                                    <div class="med-row">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="med-logo" style="background:#0891b2">IS</span>
                                                    <div class="min-w-0">
                                                        <div class="text-[13px] font-medium text-slate-900 dark:text-zinc-100 truncate">IronSource LevelPlay</div>
                                                        <div class="flex gap-1 mt-0.5">
                                                            <span class="med-chip {{ setting_enabled('ironsource_status_android') ? 'on' : '' }}">{{ setting_enabled('ironsource_status_android') ? 'Android on' : 'Android off' }}</span>
                                                            <span class="med-chip {{ setting_enabled('ironsource_status_ios') ? 'on' : '' }}">{{ setting_enabled('ironsource_status_ios') ? 'iOS on' : 'iOS off' }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-3">
                                                    <input type="range" min="0" max="100" step="5" x-model.number="w.ironsource" class="flex-1">
                                                    <span class="text-[11px] text-slate-500 w-10 text-end" x-text="share('ironsource') + '%'"></span>
                                                </div>
                                                <input type="number" min="0" max="100" class="med-num" x-model.number="w.ironsource" aria-label="IronSource LevelPlay weight">
                                            </div>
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
                            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="check" class="w-4 h-4"></i>        <span>Save Ads Settings</span>
    </button>
                        </div>
                    </form>
                </div>
    </div>
</div>
        </div>
