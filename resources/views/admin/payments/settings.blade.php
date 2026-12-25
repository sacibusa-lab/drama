@extends('layouts.admin')
@section('title', 'Monetization Settings - ' . $appName)
@section('content')
@php
    $currencyGroups = [
        'Global Currencies' => array_slice($currencies, 0, 16, true),
        'Arab Currencies' => array_slice($currencies, 16, null, true),
    ];
@endphp
                <nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Monetization…</span>
                <span class="hidden sm:inline">Monetization Settings</span>
            </span>
            </nav>

    
    <form method="POST" action="{{ url('/payments/settings') }}" class="pg max-w-5xl"
          x-data="{
              coinEnabled: {{ setting_bool('coin_system_enabled', true) ? 'true' : 'false' }},
              unlockMethod: '{{ setting('episode_unlock_method', 'coins_ads') }}',
              webProvider: '{{ setting('web_ad_provider', 'adsense') }}',
              webType: '{{ setting('web_ad_type', 'rewarded') }}',
              selectedCurrency: '{{ setting('store_currency', 'NGN') }}',
              currencyInfo: JSON.parse('{\u0022USD\u0022:{\u0022symbol\u0022:\u0022$\u0022,\u0022name\u0022:\u0022US Dollar\u0022,\u0022label\u0022:\u0022USD ($) - US Dollar\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022EUR\u0022:{\u0022symbol\u0022:\u0022€\u0022,\u0022name\u0022:\u0022Euro\u0022,\u0022label\u0022:\u0022EUR (€) - Euro\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022GBP\u0022:{\u0022symbol\u0022:\u0022£\u0022,\u0022name\u0022:\u0022British Pound\u0022,\u0022label\u0022:\u0022GBP (£) - British Pound\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022TRY\u0022:{\u0022symbol\u0022:\u0022₺\u0022,\u0022name\u0022:\u0022Turkish Lira\u0022,\u0022label\u0022:\u0022TRY (₺) - Turkish Lira\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022CAD\u0022:{\u0022symbol\u0022:\u0022C$\u0022,\u0022name\u0022:\u0022Canadian Dollar\u0022,\u0022label\u0022:\u0022CAD (C$) - Canadian Dollar\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022AUD\u0022:{\u0022symbol\u0022:\u0022A$\u0022,\u0022name\u0022:\u0022Australian Dollar\u0022,\u0022label\u0022:\u0022AUD (A$) - Australian Dollar\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022CHF\u0022:{\u0022symbol\u0022:\u0022Fr\u0022,\u0022name\u0022:\u0022Swiss Franc\u0022,\u0022label\u0022:\u0022CHF (Fr) - Swiss Franc\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022JPY\u0022:{\u0022symbol\u0022:\u0022¥\u0022,\u0022name\u0022:\u0022Japanese Yen\u0022,\u0022label\u0022:\u0022JPY (¥) - Japanese Yen\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022CNY\u0022:{\u0022symbol\u0022:\u0022¥\u0022,\u0022name\u0022:\u0022Chinese Yuan\u0022,\u0022label\u0022:\u0022CNY (¥) - Chinese Yuan\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022INR\u0022:{\u0022symbol\u0022:\u0022₹\u0022,\u0022name\u0022:\u0022Indian Rupee\u0022,\u0022label\u0022:\u0022INR (₹) - Indian Rupee\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022NGN\u0022:{\u0022symbol\u0022:\u0022₦\u0022,\u0022name\u0022:\u0022Nigerian Naira\u0022,\u0022label\u0022:\u0022NGN (₦) - Nigerian Naira\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022BRL\u0022:{\u0022symbol\u0022:\u0022R$\u0022,\u0022name\u0022:\u0022Brazilian Real\u0022,\u0022label\u0022:\u0022BRL (R$) - Brazilian Real\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022MYR\u0022:{\u0022symbol\u0022:\u0022RM\u0022,\u0022name\u0022:\u0022Malaysian Ringgit\u0022,\u0022label\u0022:\u0022MYR (RM) - Malaysian Ringgit\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022IDR\u0022:{\u0022symbol\u0022:\u0022Rp\u0022,\u0022name\u0022:\u0022Indonesian Rupiah\u0022,\u0022label\u0022:\u0022IDR (Rp) - Indonesian Rupiah\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022RUB\u0022:{\u0022symbol\u0022:\u0022₽\u0022,\u0022name\u0022:\u0022Russian Ruble\u0022,\u0022label\u0022:\u0022RUB (₽) - Russian Ruble\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022KRW\u0022:{\u0022symbol\u0022:\u0022₩\u0022,\u0022name\u0022:\u0022South Korean Won\u0022,\u0022label\u0022:\u0022KRW (₩) - South Korean Won\u0022,\u0022group\u0022:\u0022Global Currencies\u0022},\u0022SAR\u0022:{\u0022symbol\u0022:\u0022﷼\u0022,\u0022name\u0022:\u0022Saudi Riyal\u0022,\u0022label\u0022:\u0022SAR (﷼) - Saudi Riyal\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022EGP\u0022:{\u0022symbol\u0022:\u0022E£\u0022,\u0022name\u0022:\u0022Egyptian Pound\u0022,\u0022label\u0022:\u0022EGP (E£) - Egyptian Pound\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022AED\u0022:{\u0022symbol\u0022:\u0022AED\u0022,\u0022name\u0022:\u0022UAE Dirham\u0022,\u0022label\u0022:\u0022AED (AED) - UAE Dirham\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022KWD\u0022:{\u0022symbol\u0022:\u0022KWD\u0022,\u0022name\u0022:\u0022Kuwaiti Dinar\u0022,\u0022label\u0022:\u0022KWD (KWD) - Kuwaiti Dinar\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022QAR\u0022:{\u0022symbol\u0022:\u0022QAR\u0022,\u0022name\u0022:\u0022Qatari Riyal\u0022,\u0022label\u0022:\u0022QAR (QAR) - Qatari Riyal\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022BHD\u0022:{\u0022symbol\u0022:\u0022BHD\u0022,\u0022name\u0022:\u0022Bahraini Dinar\u0022,\u0022label\u0022:\u0022BHD (BHD) - Bahraini Dinar\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022OMR\u0022:{\u0022symbol\u0022:\u0022OMR\u0022,\u0022name\u0022:\u0022Omani Rial\u0022,\u0022label\u0022:\u0022OMR (OMR) - Omani Rial\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022JOD\u0022:{\u0022symbol\u0022:\u0022JOD\u0022,\u0022name\u0022:\u0022Jordanian Dinar\u0022,\u0022label\u0022:\u0022JOD (JOD) - Jordanian Dinar\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022IQD\u0022:{\u0022symbol\u0022:\u0022IQD\u0022,\u0022name\u0022:\u0022Iraqi Dinar\u0022,\u0022label\u0022:\u0022IQD (IQD) - Iraqi Dinar\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022MAD\u0022:{\u0022symbol\u0022:\u0022MAD\u0022,\u0022name\u0022:\u0022Moroccan Dirham\u0022,\u0022label\u0022:\u0022MAD (MAD) - Moroccan Dirham\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022DZD\u0022:{\u0022symbol\u0022:\u0022DZD\u0022,\u0022name\u0022:\u0022Algerian Dinar\u0022,\u0022label\u0022:\u0022DZD (DZD) - Algerian Dinar\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022TND\u0022:{\u0022symbol\u0022:\u0022TND\u0022,\u0022name\u0022:\u0022Tunisian Dinar\u0022,\u0022label\u0022:\u0022TND (TND) - Tunisian Dinar\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022LYD\u0022:{\u0022symbol\u0022:\u0022LYD\u0022,\u0022name\u0022:\u0022Libyan Dinar\u0022,\u0022label\u0022:\u0022LYD (LYD) - Libyan Dinar\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022LBP\u0022:{\u0022symbol\u0022:\u0022LBP\u0022,\u0022name\u0022:\u0022Lebanese Pound\u0022,\u0022label\u0022:\u0022LBP (LBP) - Lebanese Pound\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022YER\u0022:{\u0022symbol\u0022:\u0022YER\u0022,\u0022name\u0022:\u0022Yemeni Rial\u0022,\u0022label\u0022:\u0022YER (YER) - Yemeni Rial\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022SDG\u0022:{\u0022symbol\u0022:\u0022SDG\u0022,\u0022name\u0022:\u0022Sudanese Pound\u0022,\u0022label\u0022:\u0022SDG (SDG) - Sudanese Pound\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022},\u0022MRU\u0022:{\u0022symbol\u0022:\u0022MRU\u0022,\u0022name\u0022:\u0022Mauritanian Ouguiya\u0022,\u0022label\u0022:\u0022MRU (MRU) - Mauritanian Ouguiya\u0022,\u0022group\u0022:\u0022Arab Currencies\u0022}}'),
              open: (() => { let o = {}; try { o = JSON.parse(localStorage.getItem('ms_open') || '{}'); } catch (e) {} if (!Object.keys(o).length) o = { currency: true, coins: true }; [].forEach(s => o[s] = true); return o; })(),
              toggle(k) { this.open[k] = !this.open[k]; try { localStorage.setItem('ms_open', JSON.stringify(this.open)); } catch (e) {} },
              copied: false,
              copy(url) { navigator.clipboard && navigator.clipboard.writeText(url); this.copied = true; setTimeout(() => this.copied = false, 1600); }
          }">
        @csrf        @method('PUT')
                
        
        <div class="pg-head">
            <div>
                <h1>Monetization</h1>
                <p>Currency, coin economy, episode prices, rewarded ads and ad fraud protection for web and the apps.</p>
            </div>
            <div class="pg-kpis">
                <div class="pg-kpi"><span>Coin economy</span><b :class="coinEnabled ? 'is-ok' : ''" x-text="coinEnabled ? 'On' : 'Off'">On</b></div>
                <div class="pg-kpi"><span>Currency</span><b x-text="selectedCurrency">USD</b></div>
                <div class="pg-kpi"><span>Episode price</span><b>20<em>coins</em></b></div>
            </div>
        </div>

        <div class="ms-list">
            
            <section class="pg-panel ms-sec" :class="open.currency && 'is-open'">
                <button type="button" class="ms-sec-head" @click="toggle('currency')" :aria-expanded="!!open.currency">
                    <span class="ms-tile" style="--c1:#34d399;--c2:#059669"><i data-lucide="badge-dollar-sign"></i></span>
                    <span class="ms-sec-text"><b>Store currency</b><span>Prices, coin packs, checkout and invoices</span></span>
                    <span class="ms-sec-val" x-text="(currencyInfo[selectedCurrency]?.symbol || '') + ' ' + selectedCurrency"></span>
                    <i data-lucide="chevron-down" class="ms-chev"></i>
                </button>
                <div x-show="open.currency" x-collapse x-cloak>
                    <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Currency</h3><p>Changing it updates the symbol everywhere: app purchases, web checkout and invoices.</p></div>
                            <div class="pg-row-body ms-currency">
                                <select id="store_currency" name="store_currency" x-model="selectedCurrency" class="pg-input ms-select" required>
@foreach($currencyGroups as $groupLabel => $groupCurrencies)
<optgroup label="{{ $groupLabel }}">
@foreach($groupCurrencies as $code => $label)
<option value="{{ $code }}" {{ setting('store_currency', 'NGN') === $code ? 'selected' : '' }}>{{ $label }}</option>
@endforeach
</optgroup>
@endforeach
</select>
                                <div class="ms-preview">
                                    <span>Preview</span>
                                    <b><em x-text="currencyInfo[selectedCurrency]?.symbol || '$'"></em>19.99 <small x-text="selectedCurrency"></small></b>
                                </div>
                                                            </div>
                        </div>
                    </div>
                </div>
            </section>

            
            <section class="pg-panel ms-sec" :class="open.coins && 'is-open'">
                <button type="button" class="ms-sec-head" @click="toggle('coins')" :aria-expanded="!!open.coins">
                    <span class="ms-tile" style="--c1:#fcd34d;--c2:#f59e0b"><i data-lucide="coins"></i></span>
                    <span class="ms-sec-text"><b>Coin economy</b><span>Unlock episodes with coins, ads or VIP</span></span>
                    <span class="ms-sec-val"><span class="pg-state" :class="coinEnabled ? 'is-live' : 'is-off'"><i></i><span x-text="coinEnabled ? 'On' : 'Off'"></span></span></span>
                    <i data-lucide="chevron-down" class="ms-chev"></i>
                </button>
                <div x-show="open.coins" x-collapse x-cloak>
                    <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Coin system</h3><p>Viewers spend coins (or watch ads) to unlock locked episodes. Off: wallet pages and coin unlocks are closed.</p></div>
                            <div class="pg-row-body">
                                <input type="hidden" name="coin_system_enabled" value="0">
                                <label class="pg-switch">
                                    <input type="checkbox" name="coin_system_enabled" value="1" x-model="coinEnabled" @checked(setting_bool('coin_system_enabled', true))>
                                    <span class="pg-switch-track"><span></span></span>
                                    <span class="pg-switch-label" x-text="coinEnabled ? 'Enabled' : 'Disabled'"></span>
                                </label>
                            </div>
                        </div>
                        <div class="pg-row" :class="!coinEnabled && 'ms-dim'">
                            <div class="pg-row-label"><h3>Episode price</h3><p>Coins taken when a viewer unlocks a premium episode (a series can override it).</p></div>
                            <div class="pg-row-body">
                                <div class="ms-num">
                                    <i data-lucide="coins"></i>
                                    <input id="episode_unlock_cost" name="episode_unlock_cost" type="number" min="0" max="1000000" value="{{ (int) setting('episode_unlock_cost', 20) }}" required>
                                    <span>coins</span>
                                </div>
                                                            </div>
                        </div>
                        <div class="pg-row" :class="!coinEnabled && 'ms-dim'">
                            <div class="pg-row-label"><h3>Unlock method</h3><p>Coins only, or let viewers watch a rewarded ad instead.</p></div>
                            <div class="pg-row-body">
                                <input type="hidden" name="episode_unlock_method" :value="unlockMethod">
                                <div class="ms-seg" role="radiogroup">
                                    <button type="button" role="radio" :aria-checked="unlockMethod === 'coins'" :class="unlockMethod === 'coins' && 'is-on'" @click="unlockMethod = 'coins'"><i data-lucide="coins"></i>Coins only</button>
                                    <button type="button" role="radio" :aria-checked="unlockMethod === 'coins_ads'" :class="unlockMethod === 'coins_ads' && 'is-on'" @click="unlockMethod = 'coins_ads'"><i data-lucide="square-play"></i>Coins + ads</button>
                                </div>
                                                            </div>
                        </div>
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>VIP watches free</h3><p>Active VIP members open every locked episode without coins or ads.</p></div>
                            <div class="pg-row-body">
                                <input type="hidden" name="episode_unlock_allow_vip" value="0">
                                <label class="pg-switch">
                                    <input type="checkbox" name="episode_unlock_allow_vip" value="1" @checked(setting_bool('episode_unlock_allow_vip', true))>
                                    <span class="pg-switch-track"><span></span></span>
                                    <span class="pg-switch-label"><i data-lucide="crown" class="ms-inline-ic"></i>VIP</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            
            <section class="pg-panel ms-sec" :class="open.ads && 'is-open'">
                <button type="button" class="ms-sec-head" @click="toggle('ads')" :aria-expanded="!!open.ads">
                    <span class="ms-tile" style="--c1:#5ac8fa;--c2:#0a84ff"><i data-lucide="square-play"></i></span>
                    <span class="ms-sec-text"><b>Rewarded ads</b><span>Daily limit for episodes unlocked by ads</span></span>
                    <span class="ms-sec-val" x-text="unlockMethod === 'coins_ads' ? '{{ (int) setting('daily_ad_unlock_limit', 3) }} / day' : 'Not used'"></span>
                    <i data-lucide="chevron-down" class="ms-chev"></i>
                </button>
                <div x-show="open.ads" x-collapse x-cloak>
                    <div x-show="unlockMethod !== 'coins_ads'" class="ms-note"><i data-lucide="info"></i><span>Ads are offered only when the unlock method is <b>Coins + ads</b>.</span></div>
                    <div class="pg-rows">
                        <div class="pg-row" :class="unlockMethod !== 'coins_ads' && 'ms-dim'">
                            <div class="pg-row-label"><h3>Daily ad unlocks</h3><p>Episodes each viewer can unlock per day by watching ads. 0 turns ad unlocks off.</p></div>
                            <div class="pg-row-body">
                                <div class="ms-num">
                                    <i data-lucide="square-play"></i>
                                    <input id="daily_ad_unlock_limit" name="daily_ad_unlock_limit" type="number" min="0" max="100" value="{{ (int) setting('daily_ad_unlock_limit', 3) }}" required>
                                    <span>per day</span>
                                </div>
                                                            </div>
                        </div>
                    </div>
                </div>
            </section>

            
            <section class="pg-panel ms-sec" :class="open.ssv && 'is-open'">
                <button type="button" class="ms-sec-head" @click="toggle('ssv')" :aria-expanded="!!open.ssv">
                    <span class="ms-tile" style="--c1:#ff7a8a;--c2:#e11d48"><i data-lucide="shield-check"></i></span>
                    <span class="ms-sec-text"><b>Ad fraud protection</b><span>Google AdMob server-side verification (SSV)</span></span>
                    <span class="ms-sec-val">Off</span>
                    <i data-lucide="chevron-down" class="ms-chev"></i>
                </button>
                <div x-show="open.ssv" x-collapse x-cloak>
                    <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Require SSV</h3><p>A reward is credited only after AdMob confirms the view to this server.</p></div>
                            <div class="pg-row-body">
                                <input type="hidden" name="ad_ssv_required" value="0">
                                <label class="pg-switch">
                                    <input type="checkbox" name="ad_ssv_required" value="1" @checked(setting_bool('ad_ssv_required'))>
                                    <span class="pg-switch-track"><span></span></span>
                                    <span class="pg-switch-label">Required</span>
                                </label>
                            </div>
                        </div>
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Callback URL</h3><p>Paste it in your AdMob rewarded ad unit (Server-side verification).</p></div>
                            <div class="pg-row-body">
                                <div class="pg-copy">
                                    <code>{{ url('/api/v1/ads/admob/ssv') }}</code>
                                    <button type="button" @click="copy('{{ str_replace('/', '\/', url('/api/v1/ads/admob/ssv')) }}')"><i data-lucide="copy" x-show="!copied"></i><i data-lucide="check" x-show="copied" x-cloak></i><span x-text="copied ? 'Copied' : 'Copy'">Copy</span></button>
                                </div>
                                <ul class="ms-check">
                                    <li>Viewers need app version <b>1.0.5</b> or newer.</li>
                                    <li>VAST, AppLovin and Unity ads cannot be verified by AdMob, so they will not unlock episodes while SSV is required.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            
            <section class="pg-panel ms-sec" :class="open.web && 'is-open'">
                <button type="button" class="ms-sec-head" @click="toggle('web')" :aria-expanded="!!open.web">
                    <span class="ms-tile" style="--c1:#bf7bff;--c2:#7c3aed"><i data-lucide="monitor-play"></i></span>
                    <span class="ms-sec-text"><b>Web ads</b><span>Ads shown on the website</span></span>
                    <span class="ms-sec-val" x-text="{ adsense: 'AdSense', custom: 'Custom', none: 'Off' }[webProvider] || ''"></span>
                    <i data-lucide="chevron-down" class="ms-chev"></i>
                </button>
                <div x-show="open.web" x-collapse x-cloak>
                    <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Provider</h3><p>Ad network used in desktop and mobile browsers.</p></div>
                            <div class="pg-row-body">
                                <input type="hidden" name="web_ad_provider" :value="webProvider">
                                <div class="ms-seg">
                                    <button type="button" :class="webProvider === 'adsense' && 'is-on'" @click="webProvider = 'adsense'">Google AdSense</button>
                                    <button type="button" :class="webProvider === 'custom' && 'is-on'" @click="webProvider = 'custom'">Custom</button>
                                    <button type="button" :class="webProvider === 'none' && 'is-on'" @click="webProvider = 'none'">Off</button>
                                </div>
                                                            </div>
                        </div>
                        <div class="pg-row" :class="webProvider === 'none' && 'ms-dim'">
                            <div class="pg-row-label"><h3>Format</h3><p>What web viewers watch to unlock.</p></div>
                            <div class="pg-row-body">
                                <input type="hidden" name="web_ad_type" :value="webType">
                                <div class="ms-seg">
                                    <button type="button" :class="webType === 'rewarded' && 'is-on'" @click="webType = 'rewarded'">Rewarded video</button>
                                    <button type="button" :class="webType === 'interstitial' && 'is-on'" @click="webType = 'interstitial'">Full page</button>
                                </div>
                                                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        
        <div class="ms-save">
            <span><i data-lucide="info"></i>Changes apply right away on the website and in the apps.</span>
            <button type="submit" class="pg-btn"><i data-lucide="save"></i>Save changes</button>
        </div>
    </form>

    <style>
        .pg { --bg: #ffffff; --bg2: #fafafa; --bg3: #f4f4f5; --line: #e4e4e7; --line2: #f0f0f2; --tx: #09090b; --tx2: #52525b; --tx3: #a1a1aa; --acc: #4f46e5; --acc-soft: rgba(79, 70, 229, .08); --ok: #16a34a; --warn: #d97706; --off: #a1a1aa; color: var(--tx); }
        .dark .pg { --bg: #09090b; --bg2: #0f0f12; --bg3: #18181b; --line: #27272a; --line2: #1c1c20; --tx: #fafafa; --tx2: #a1a1aa; --tx3: #71717a; --acc: #818cf8; --acc-soft: rgba(129, 140, 248, .12); --ok: #4ade80; --warn: #fbbf24; --off: #52525b; }
        .pg [x-cloak] { display: none !important; }
        .pg i[data-lucide], .pg svg.lucide { width: 16px; height: 16px; flex-shrink: 0; }

        .pg-flash { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-radius: 12px; font-size: 13px; margin-bottom: 18px; }
        .pg-flash-ok { background: rgba(22, 163, 74, .08); color: var(--ok); }
        .pg-flash-err { background: rgba(225, 29, 72, .08); color: #e11d48; }

        .pg-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 24px; }
        .pg-head h1 { font-size: 24px; font-weight: 700; letter-spacing: -.02em; }
        .pg-head p { margin-top: 4px; font-size: 13px; color: var(--tx2); }
        .pg-kpis { display: flex; background: var(--bg); border: 1px solid var(--line); border-radius: 14px; overflow: hidden; }
        .pg-kpi { padding: 10px 18px; min-width: 104px; }
        .pg-kpi + .pg-kpi { border-inline-start: 1px solid var(--line); }
        .pg-kpi span { display: block; font-size: 11.5px; color: var(--tx2); }
        .pg-kpi b { display: block; margin-top: 2px; font-size: 20px; font-weight: 700; letter-spacing: -.02em; }
        .pg-kpi b em { font-style: normal; font-size: 13px; font-weight: 500; color: var(--tx3); margin-inline-start: 2px; }
        .pg-kpi b.is-ok { color: var(--ok); }
        .pg-kpi b.is-warn { color: var(--warn); }

        .pg-layout { display: grid; grid-template-columns: 272px minmax(0, 1fr); gap: 20px; align-items: start; }
        @media (max-width: 1023px) { .pg-layout { grid-template-columns: minmax(0, 1fr); } }

        .pg-nav { position: sticky; top: 84px; background: var(--bg); border: 1px solid var(--line); border-radius: 16px; padding: 8px; }
        .pg-nav-group { padding: 10px 10px 6px; font-size: 11px; font-weight: 600; color: var(--tx3); }
        .pg-nav-item { width: 100%; display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 11px; text-align: start; transition: background .15s; }
        .pg-nav-item:hover { background: var(--bg3); }
        .pg-nav-item.is-active { background: var(--acc-soft); }
        .pg-nav-item.is-active .pg-nav-text b { color: var(--acc); }
        .pg-nav-text { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 1px; }
        .pg-nav-text b { font-size: 13.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pg-nav-plat { display: flex; gap: 4px; }
        .pg-nav-plat i[data-lucide], .pg-nav-plat svg { width: 13px !important; height: 13px !important; color: var(--line); }
        .pg-nav-plat .is-on { color: var(--tx2) !important; }
        @media (max-width: 1023px) {
            .pg-nav { position: static; display: flex; overflow-x: auto; gap: 4px; }
            .pg-nav-group { display: none; }
            .pg-nav-item { width: auto; flex-shrink: 0; }
            .pg-nav-plat { display: none; }
        }

        .pg-logo { display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; background: #fff; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; }
        .pg-logo img { width: 72%; height: 72%; object-fit: contain; }
        .pg-logo svg { width: 58%; height: 58%; }
        .pg-logo-dark { background: #000; border-color: #000; }
        .pg-logo-sm { width: 34px; height: 34px; border-radius: 9px; }
        .pg-logo-lg { width: 52px; height: 52px; border-radius: 14px; }

        .pg-state { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: var(--tx2); }
        .pg-state i { width: 7px; height: 7px; border-radius: 999px; background: var(--off); }
        .pg-state.is-live i { background: var(--ok); box-shadow: 0 0 0 3px rgba(22, 163, 74, .15); }
        .pg-state.is-setup i { background: var(--warn); box-shadow: 0 0 0 3px rgba(217, 119, 6, .15); }
        .pg-state-pill { padding: 3px 10px 3px 8px; border-radius: 999px; background: var(--bg3); font-weight: 500; }
        .pg-state-pill.is-live { color: var(--ok); background: rgba(22, 163, 74, .1); }
        .pg-state-pill.is-setup { color: var(--warn); background: rgba(217, 119, 6, .1); }

        .pg-main { display: flex; flex-direction: column; gap: 20px; min-width: 0; }
        .pg-panel { background: var(--bg); border: 1px solid var(--line); border-radius: 16px; overflow: hidden; }
        .pg-panel-head { display: flex; align-items: center; gap: 16px; padding: 22px 24px; }
        .pg-panel-title { flex: 1; min-width: 0; }
        .pg-title-line { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .pg-title-line h2 { font-size: 18px; font-weight: 700; letter-spacing: -.01em; }
        .pg-panel-title p { margin-top: 3px; font-size: 13px; color: var(--tx2); }

        .pg-switch { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; user-select: none; }
        .pg-switch input { position: absolute; opacity: 0; pointer-events: none; }
        .pg-switch-track { position: relative; width: 44px; height: 26px; border-radius: 999px; background: var(--line); transition: background .2s; }
        .pg-switch-track span { position: absolute; top: 3px; inset-inline-start: 3px; width: 20px; height: 20px; border-radius: 999px; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .25); transition: transform .22s cubic-bezier(.34, 1.4, .64, 1); }
        .pg-switch input:checked + .pg-switch-track { background: var(--ok); }
        .pg-switch input:checked + .pg-switch-track span { transform: translateX(18px); }
        [dir="rtl"] .pg-switch input:checked + .pg-switch-track span { transform: translateX(-18px); }
        .pg-switch input:focus-visible + .pg-switch-track { outline: 2px solid var(--acc); outline-offset: 2px; }
        .pg-switch-label { font-size: 13px; font-weight: 500; color: var(--tx2); }

        .pg-alert { display: flex; gap: 10px; margin: 0 24px 18px; padding: 12px 14px; border-radius: 12px; background: rgba(217, 119, 6, .08); color: var(--warn); font-size: 12.5px; }
        .pg-alert b { display: block; font-weight: 600; }
        .pg-alert span { display: block; margin-top: 2px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11.5px; color: var(--tx2); word-break: break-all; }

        .pg-rows { border-top: 1px solid var(--line); }
        .pg-row { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 24px; padding: 22px 24px; }
        .pg-row + .pg-row { border-top: 1px solid var(--line2); }
        .pg-row-label h3 { font-size: 13.5px; font-weight: 600; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .pg-row-label p { margin-top: 4px; font-size: 12.5px; line-height: 1.5; color: var(--tx2); }
        .pg-row-body { min-width: 0; }
        @media (max-width: 767px) { .pg-row { grid-template-columns: minmax(0, 1fr); gap: 12px; } }

        .pg-chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .pg-chip input { position: absolute; opacity: 0; pointer-events: none; }
        .pg-chip > span { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 12px; border-radius: 10px; border: 1px solid var(--line); background: var(--bg); font-size: 13px; font-weight: 500; color: var(--tx2); cursor: pointer; transition: all .15s; }
        .pg-chip > span:hover { border-color: var(--tx3); }
        .pg-chip-check { width: 14px; height: 14px; display: none; }
        .pg-chip input:checked + span { border-color: var(--acc); background: var(--acc-soft); color: var(--acc); }
        .pg-chip input:checked + span .pg-chip-check { display: block; }
        .pg-chip input:focus-visible + span { outline: 2px solid var(--acc); outline-offset: 2px; }
        .pg-note { display: flex; gap: 8px; margin-top: 12px; font-size: 12px; line-height: 1.55; color: var(--tx2); }
        .pg-note i[data-lucide], .pg-note svg { width: 14px !important; height: 14px !important; margin-top: 2px; color: var(--tx3); }

        .pg-fields label.block { text-transform: none !important; font-size: 12.5px !important; font-weight: 500 !important; color: var(--tx) !important; letter-spacing: 0; }
        .pg-fields input:not([type=checkbox]), .pg-fields textarea, .pg-fields select, .pg-input { width: 100%; background: var(--bg) !important; border: 1px solid var(--line) !important; border-radius: 10px !important; color: var(--tx) !important; box-shadow: 0 1px 2px rgba(0, 0, 0, .04); transition: border-color .15s, box-shadow .15s; }
        .pg-input { height: 40px; padding: 0 12px; font-size: 13px; }
        .pg-fields input[readonly], .pg-fields #appstore-verify-url { background: var(--bg2) !important; }
        .pg-fields input:focus, .pg-fields textarea:focus, .pg-fields select:focus, .pg-input:focus { outline: none; border-color: var(--acc) !important; box-shadow: 0 0 0 3px var(--acc-soft) !important; }
        .pg-fields .text-\[11px\] { color: var(--tx2) !important; line-height: 1.55; }

        .pg-copy { display: flex; align-items: center; gap: 8px; padding: 6px 6px 6px 12px; border: 1px solid var(--line); border-radius: 10px; background: var(--bg2); }
        .pg-copy code { flex: 1; min-width: 0; font-size: 12px; color: var(--tx); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pg-copy button { display: inline-flex; align-items: center; gap: 6px; height: 30px; padding: 0 10px; border-radius: 8px; background: var(--bg); border: 1px solid var(--line); font-size: 12px; font-weight: 500; color: var(--tx); }
        .pg-copy button:hover { background: var(--bg3); }
        .pg-copy i[data-lucide], .pg-copy svg { width: 13px !important; height: 13px !important; }

        .pg-guide { border: 1px solid var(--line); border-radius: 12px; background: var(--bg2); }
        .pg-guide summary { display: flex; align-items: center; gap: 10px; padding: 12px 14px; cursor: pointer; list-style: none; font-size: 13px; font-weight: 500; }
        .pg-guide summary::-webkit-details-marker { display: none; }
        .pg-guide summary span { flex: 1; }
        .pg-guide summary i[data-lucide], .pg-guide summary svg { color: var(--tx2); }
        .pg-guide-chev { transition: transform .2s; }
        .pg-guide[open] .pg-guide-chev { transform: rotate(180deg); }
        .pg-guide-body { padding: 4px 16px 16px; border-top: 1px solid var(--line); }
        .pg-guide-body > div { margin-top: 12px !important; }
        .pg-guide-body a, .pg-guide-body .text-indigo-600 { color: var(--acc) !important; font-weight: 600; }
        .pg-guide-body a:hover { text-decoration: underline; }

        .pg-foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 24px; background: var(--bg2); border-top: 1px solid var(--line); font-size: 12.5px; color: var(--tx2); }
        .pg-btn { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 16px; border-radius: 10px; background: var(--tx); color: var(--bg); font-size: 13px; font-weight: 600; transition: opacity .15s, transform .1s; }
        .pg-btn:hover { opacity: .88; }
        .pg-btn:active { transform: scale(.98); }
        .pg-btn i[data-lucide], .pg-btn svg { width: 15px !important; height: 15px !important; }
        .pg-btn-ghost { background: var(--bg); color: var(--tx); border: 1px solid var(--line); }
        .pg-btn-ghost:hover { background: var(--bg3); opacity: 1; }

        .pg-panel-sm .pg-row-solo { padding: 20px 24px; }
        .pg-inline { display: flex; align-items: center; gap: 8px; }
        .pg-tag { font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 6px; background: var(--acc-soft); color: var(--acc); }

        .ms-list { display: flex; flex-direction: column; gap: 12px; }
        .ms-sec-head { width: 100%; display: flex; align-items: center; gap: 14px; padding: 16px 20px; text-align: start; transition: background .15s; }
        .ms-sec-head:hover { background: var(--bg2); }
        .ms-tile { width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; color: #fff; background: linear-gradient(180deg, var(--c1), var(--c2)); box-shadow: 0 4px 10px -4px var(--c2); }
        .ms-tile i[data-lucide], .ms-tile svg { width: 18px !important; height: 18px !important; }
        .ms-sec-text { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
        .ms-sec-text b { font-size: 14.5px; font-weight: 600; }
        .ms-sec-text > span { font-size: 12.5px; color: var(--tx2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ms-sec-val { font-size: 12.5px; font-weight: 500; color: var(--tx2); white-space: nowrap; }
        .ms-chev { color: var(--tx3); transition: transform .25s cubic-bezier(.4, 0, .2, 1); }
        .ms-sec.is-open .ms-chev { transform: rotate(180deg); }
        .ms-sec.is-open .ms-sec-head { background: transparent; }
        @media (max-width: 640px) { .ms-sec-val { display: none; } }
        .ms-dim { opacity: .5; }
        .ms-select { height: 40px; }
        .ms-currency { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 12px; align-items: center; }
        .ms-preview { display: flex; flex-direction: column; padding: 6px 14px; border-radius: 10px; background: var(--bg2); border: 1px solid var(--line); min-width: 130px; }
        .ms-preview span { font-size: 11px; color: var(--tx3); }
        .ms-preview b { font-size: 18px; font-weight: 700; letter-spacing: -.02em; }
        .ms-preview em { font-style: normal; color: var(--acc); margin-inline-end: 1px; }
        .ms-preview small { font-size: 11px; font-weight: 600; color: var(--tx3); }
        .ms-num { display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 12px; border: 1px solid var(--line); border-radius: 10px; background: var(--bg); min-width: 220px; transition: border-color .15s, box-shadow .15s; }
        .ms-num:focus-within { border-color: var(--acc); box-shadow: 0 0 0 3px var(--acc-soft); }
        .ms-num i[data-lucide], .ms-num svg { width: 15px !important; height: 15px !important; color: var(--tx3); }
        .ms-num input { flex: 1; min-width: 0; border: 0 !important; outline: 0; background: transparent; font-size: 14px; font-weight: 600; color: var(--tx); box-shadow: none !important; padding: 0; }
        .ms-num span { font-size: 12.5px; color: var(--tx3); }
        .ms-seg { display: inline-flex; flex-wrap: wrap; gap: 2px; padding: 3px; border-radius: 11px; background: var(--bg3); }
        .ms-seg button { display: inline-flex; align-items: center; gap: 7px; height: 34px; padding: 0 14px; border-radius: 8px; font-size: 13px; font-weight: 500; color: var(--tx2); transition: all .18s; }
        .ms-seg button:hover { color: var(--tx); }
        .ms-seg button.is-on { background: var(--bg); color: var(--tx); font-weight: 600; box-shadow: 0 1px 3px rgba(0, 0, 0, .12), 0 0 0 1px var(--line); }
        .dark .pg .ms-seg button.is-on { background: #27272a; }
        .ms-seg i[data-lucide], .ms-seg svg { width: 15px !important; height: 15px !important; }
        .ms-sec .pg-switch-label { display: inline-flex; align-items: center; }
        .ms-inline-ic { width: 14px !important; height: 14px !important; color: #f59e0b; margin-inline-end: 4px; vertical-align: -2px; }
        .ms-err { margin-top: 6px; font-size: 12px; color: #e11d48; }
        .ms-note { display: flex; gap: 8px; margin: 0 24px 14px; padding: 10px 12px; border-radius: 10px; background: var(--bg2); font-size: 12.5px; color: var(--tx2); }
        .ms-note i[data-lucide], .ms-note svg { width: 15px !important; height: 15px !important; margin-top: 1px; color: var(--tx3); }
        .ms-check { margin-top: 12px; padding-inline-start: 18px; list-style: disc; font-size: 12px; line-height: 1.6; color: var(--tx2); }
        .ms-save { position: sticky; bottom: 16px; z-index: 10; margin-top: 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 12px 12px 18px; border-radius: 14px; background: color-mix(in srgb, var(--bg) 82%, transparent); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid var(--line); box-shadow: 0 12px 30px -12px rgba(0, 0, 0, .25); font-size: 12.5px; color: var(--tx2); }
        .ms-save > span { display: inline-flex; align-items: center; gap: 8px; }
        .ms-save > span i[data-lucide], .ms-save > span svg { width: 15px !important; height: 15px !important; color: var(--tx3); }
        @media (max-width: 640px) { .ms-save > span { display: none; } .ms-save { justify-content: flex-end; } .ms-currency { grid-template-columns: 1fr; } }
    </style>
            
@endsection
