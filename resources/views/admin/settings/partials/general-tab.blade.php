@php
    $currency = setting('currency', 'NGN');
    $currencySymbols = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'TRY' => '₺', 'CAD' => 'C$', 'AUD' => 'A$', 'CHF' => 'Fr', 'JPY' => '¥', 'CNY' => '¥', 'INR' => '₹', 'NGN' => '₦', 'BRL' => 'R$', 'MYR' => 'RM', 'IDR' => 'Rp', 'RUB' => '₽', 'KRW' => '₩', 'SAR' => '﷼', 'EGP' => 'E£'];
    $currencySymbol = $currencySymbols[$currency] ?? $currency;
@endphp
<div x-show="activeTab === 'general'" x-cloak class="space-y-6">

            <!-- DrameReel 1.0.5: Brand colors (solid / gradient) with live preview -->
                        <style>
                .brc{--brc-bg:#fff;--brc-sub:#fafaf9;--brc-line:#e7e5e4;--brc-line2:#d6d3d1;--brc-text:#18181b;--brc-muted:#71717a;--brc-soft:#f4f4f5;--brc-shadow:0 1px 2px rgba(0,0,0,.04);border:1px solid var(--brc-line);background:var(--brc-bg);border-radius:14px;box-shadow:var(--brc-shadow);overflow:hidden;color:var(--brc-text)}
                .dark .brc{--brc-bg:#14141c;--brc-sub:#101017;--brc-line:#24242f;--brc-line2:#34343f;--brc-text:#f4f1ea;--brc-muted:#9a9aa8;--brc-soft:#1c1c26}
                .brc-head{display:flex;align-items:center;gap:14px;padding:16px 20px;cursor:pointer;user-select:none}
                .brc-head:hover{background:var(--brc-sub)}
                .brc-tile{width:40px;height:40px;border-radius:12px;flex-shrink:0;box-shadow:inset 0 0 0 1px rgba(255,255,255,.18),0 4px 14px -6px var(--brc-glow,rgba(0,0,0,.3))}
                .brc-title{font-size:15px;font-weight:600;letter-spacing:-.01em;display:flex;align-items:center;gap:8px}
                .brc-tag{font-size:10.5px;font-weight:500;padding:2px 7px;border-radius:999px;background:var(--brc-soft);color:var(--brc-muted);border:1px solid var(--brc-line)}
                .brc-desc{font-size:12.5px;color:var(--brc-muted);margin-top:2px}
                .brc-chip{display:none;align-items:center;gap:8px;padding:5px 10px;border-radius:999px;border:1px solid var(--brc-line);font:500 11.5px ui-monospace,SFMono-Regular,Menlo,monospace;color:var(--brc-muted);background:var(--brc-sub)}
                @media(min-width:640px){.brc-chip{display:inline-flex}}
                .brc-dot{width:12px;height:12px;border-radius:999px}
                .brc-chev{width:32px;height:32px;border-radius:8px;display:grid;place-items:center;color:var(--brc-muted);transition:transform .2s}
                .brc-body{border-top:1px solid var(--brc-line);display:grid;grid-template-columns:1fr;gap:0}
                @media(min-width:1024px){.brc-body{grid-template-columns:minmax(0,1.25fr) minmax(0,1fr)}}
                .brc-controls{padding:20px;display:flex;flex-direction:column;gap:20px}
                .brc-side{padding:20px;background:var(--brc-sub);border-top:1px solid var(--brc-line)}
                @media(min-width:1024px){.brc-side{border-top:0;border-left:1px solid var(--brc-line)}}
                .brc-label{font-size:12px;font-weight:600;color:var(--brc-text);margin-bottom:8px;display:flex;align-items:center;justify-content:space-between}
                .brc-label small{font-weight:400;color:var(--brc-muted);font-size:11.5px}
                .brc-seg{display:inline-grid;grid-template-columns:1fr 1fr;padding:3px;border-radius:10px;background:var(--brc-soft);border:1px solid var(--brc-line);width:100%;max-width:320px}
                .brc-seg button{height:32px;border-radius:7px;font-size:13px;font-weight:500;color:var(--brc-muted);display:flex;align-items:center;justify-content:center;gap:7px;transition:all .15s}
                .brc-seg button.on{background:var(--brc-bg);color:var(--brc-text);box-shadow:0 1px 2px rgba(0,0,0,.08),0 0 0 1px var(--brc-line)}
                .brc-colors{display:flex;align-items:flex-start;gap:10px;flex-wrap:wrap}
                .brc-field{flex:1;min-width:170px}
                .brc-input{display:flex;align-items:center;height:42px;border:1px solid var(--brc-line);border-radius:10px;background:var(--brc-bg);padding:0 5px;transition:border-color .15s,box-shadow .15s}
                .brc-input:focus-within{border-color:var(--brc-line2);box-shadow:0 0 0 3px color-mix(in srgb,var(--brc-text) 8%,transparent)}
                .brc-input.bad{border-color:#ef4444;box-shadow:0 0 0 3px rgba(239,68,68,.12)}
                .brc-sw{position:relative;width:32px;height:32px;border-radius:8px;flex-shrink:0;overflow:hidden;box-shadow:inset 0 0 0 1px rgba(0,0,0,.12);cursor:pointer}
                .brc-sw input{position:absolute;inset:-8px;width:calc(100% + 16px);height:calc(100% + 16px);opacity:0;cursor:pointer}
                .brc-hash{padding:0 2px 0 10px;color:var(--brc-muted);font:500 13px ui-monospace,SFMono-Regular,Menlo,monospace}
                .brc-hex{flex:1;min-width:0;border:0!important;outline:0!important;box-shadow:none!important;background:transparent;font:500 13px ui-monospace,SFMono-Regular,Menlo,monospace;text-transform:uppercase;color:var(--brc-text);padding:0 4px;height:100%}
                .brc-err{font-size:11.5px;color:#ef4444;margin-top:5px}
                .brc-swap{width:34px;height:42px;border-radius:10px;border:1px solid var(--brc-line);display:grid;place-items:center;color:var(--brc-muted);background:var(--brc-bg);flex-shrink:0}
                .brc-swap:hover{color:var(--brc-text);background:var(--brc-soft)}
                .brc-presets{display:grid;grid-template-columns:repeat(auto-fill,minmax(112px,1fr));gap:8px}
                .brc-pre{position:relative;text-align:start;border:1px solid var(--brc-line);border-radius:11px;padding:6px;background:var(--brc-bg);transition:border-color .15s,transform .15s}
                .brc-pre:hover{border-color:var(--brc-line2);transform:translateY(-1px)}
                .brc-pre.on{border-color:var(--brc-text);box-shadow:0 0 0 1px var(--brc-text)}
                .brc-pre i{display:block;height:30px;border-radius:7px}
                .brc-pre span{display:block;font-size:11.5px;font-weight:500;color:var(--brc-text);padding:6px 2px 1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
                .brc-pre b{position:absolute;top:10px;inset-inline-end:10px;width:18px;height:18px;border-radius:999px;background:#fff;color:#111;display:grid;place-items:center;box-shadow:0 1px 3px rgba(0,0,0,.25)}
                .brc-row{display:flex;align-items:center;gap:14px;border:1px solid var(--brc-line);border-radius:11px;padding:12px 14px;cursor:pointer}
                .brc-row-t{font-size:13px;font-weight:500}
                .brc-row-d{font-size:12px;color:var(--brc-muted);margin-top:1px}
                .brc-switch{position:relative;width:38px;height:22px;border-radius:999px;background:var(--brc-line2);transition:background .2s;flex-shrink:0}
                .brc-switch::after{content:"";position:absolute;top:3px;inset-inline-start:3px;width:16px;height:16px;border-radius:999px;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.25);transition:transform .2s}
                .brc-switch.on{background:var(--brc-text)}
                .brc-switch.on::after{transform:translateX(16px)}
                [dir=rtl] .brc-switch.on::after{transform:translateX(-16px)}
                .dark .brc-switch.on::after{background:#14141c}
                /* Live preview: a small dark page in the brand color */
                .brc-pv{position:relative;border-radius:14px;overflow:hidden;background:#0b0b10;color:#f4f1ea;height:300px;box-shadow:0 1px 0 rgba(255,255,255,.06) inset,0 10px 30px -12px rgba(0,0,0,.45);border:1px solid rgba(0,0,0,.2)}
                .brc-pv-grid{position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.05) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.05) 1px,transparent 1px);background-size:22px 22px;-webkit-mask-image:radial-gradient(ellipse at 50% 0,#000 10%,transparent 75%);mask-image:radial-gradient(ellipse at 50% 0,#000 10%,transparent 75%)}
                .brc-pv-glow{position:absolute;left:50%;top:-120px;width:340px;height:260px;transform:translateX(-50%);border-radius:999px;filter:blur(50px);opacity:.45}
                .brc-pv-nav{position:relative;display:flex;align-items:center;justify-content:space-between;padding:14px 16px}
                .brc-pv-logo{display:flex;align-items:center;gap:7px;font-weight:700;font-size:13px}
                .brc-pv-logo i{width:18px;height:18px;border-radius:6px;display:block}
                .brc-pv-links{display:flex;gap:12px;font-size:11px;color:rgba(255,255,255,.55)}
                .brc-pv-links span:first-child{color:#fff;position:relative}
                .brc-pv-links span:first-child::after{content:"";position:absolute;left:0;right:0;bottom:-5px;height:2px;border-radius:2px;background:var(--brc-pv)}
                .brc-pv-hero{position:relative;padding:18px 16px 0}
                .brc-pv-kicker{display:inline-flex;align-items:center;gap:5px;font-size:10px;font-weight:600;padding:3px 8px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.1)}
                .brc-pv-kicker i{width:6px;height:6px;border-radius:999px;background:var(--brc-pv)}
                .brc-pv-h{font-size:19px;font-weight:700;letter-spacing:-.02em;margin:10px 0 4px;line-height:1.2}
                .brc-pv-h em{font-style:normal;background:var(--brc-pv);-webkit-background-clip:text;background-clip:text;color:transparent}
                .brc-pv-p{font-size:11.5px;color:rgba(255,255,255,.55);max-width:250px;line-height:1.5}
                .brc-pv-btns{display:flex;gap:8px;margin-top:14px}
                .brc-pv-btn{height:30px;padding:0 14px;border-radius:999px;font-size:11.5px;font-weight:600;display:inline-flex;align-items:center;gap:6px;background:var(--brc-pv);color:#fff;box-shadow:0 6px 18px -6px var(--brc-pv-c)}
                .brc-pv-ghost{height:30px;padding:0 12px;border-radius:999px;font-size:11.5px;font-weight:500;display:inline-flex;align-items:center;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12)}
                .brc-pv-bar{position:absolute;left:16px;right:16px;bottom:16px;display:flex;align-items:center;gap:10px;font-size:10.5px;color:rgba(255,255,255,.6)}
                .brc-pv-track{flex:1;height:4px;border-radius:9px;background:rgba(255,255,255,.12);overflow:hidden}
                .brc-pv-track i{display:block;height:100%;width:62%;border-radius:9px;background:var(--brc-pv)}
                .brc-note{display:flex;gap:8px;align-items:flex-start;margin-top:12px;font-size:12px;color:var(--brc-muted);line-height:1.5}
                .brc-note.warn{color:#b45309}
                .dark .brc-note.warn{color:#fbbf24}
                .brc-foot{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 20px;border-top:1px solid var(--brc-line);background:var(--brc-sub)}
                .brc-reset{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:var(--brc-muted);padding:6px 8px;border-radius:8px}
                .brc-reset:hover{color:var(--brc-text);background:var(--brc-soft)}
                .brc-dirty{display:inline-flex;align-items:center;gap:6px;font-size:12px;color:var(--brc-muted)}
                .brc-dirty i{width:7px;height:7px;border-radius:999px;background:#f59e0b}
            </style>

            <form method="POST" action="{{ url('/settings/general') }}" class="brc"
                  x-data="brandColors(@js(['mode' => setting('theme_color_mode', 'gradient'), 'from' => setting('primary_color', '#d9143e'), 'to' => setting('primary_color_to', '#f97316'), 'grid' => setting('website_grid_effect', '1') === '1', 'def' => '#d9143e']))"
                  @submit="onSubmit($event)">
                <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">                <input type="hidden" name="_method" value="PUT">                <input type="hidden" name="theme_color_mode" :value="mode">
                <input type="hidden" name="primary_color" :value="norm(from)">
                <input type="hidden" name="primary_color_to" :value="mode === 'gradient' ? norm(to) : ''">
                <input type="hidden" name="website_grid_effect" :value="grid ? 1 : 0">

                <!-- Header -->
                <div class="brc-head" @click="toggle()">
                    <span class="brc-tile" :style="'background:' + saved.css + ';--brc-glow:' + saved.from"></span>
                    <div style="flex:1;min-width:0">
                        <div class="brc-title">Brand colors <span class="brc-tag">Website &amp; admin panel</span></div>
                        <div class="brc-desc">The main color of buttons, links and highlights. Pick a solid color or a two-color gradient.</div>
                    </div>
                    <span class="brc-chip">
                        <span class="brc-dot" :style="'background:' + saved.css"></span>
                        <span x-text="saved.label"></span>
                    </span>
                    <span class="brc-chev" :style="open ? 'transform:rotate(180deg)' : ''">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                </div>

                <div x-show="open" x-collapse x-cloak>
                    <div class="brc-body">
                        <!-- Controls -->
                        <div class="brc-controls">
                            <div>
                                <div class="brc-label">Style</div>
                                <div class="brc-seg" role="tablist">
                                    <button type="button" :class="mode === 'solid' && 'on'" @click="mode = 'solid'">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="8"/></svg>Solid
                                    </button>
                                    <button type="button" :class="mode === 'gradient' && 'on'" @click="setMode('gradient')">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8"/><path d="M12 4a8 8 0 0 1 0 16Z" fill="currentColor" stroke="none"/></svg>Gradient
                                    </button>
                                </div>
                            </div>

                            <div>
                                <div class="brc-label">Colors <small x-text="mode === 'gradient' ? 'Start → End' : 'One color'"></small></div>
                                <div class="brc-colors">
                                    <div class="brc-field">
                                        <div class="brc-input" :class="!valid(from) && 'bad'">
                                            <label class="brc-sw" :style="'background:' + (valid(from) ? norm(from) : 'transparent')" title="Pick a color">
                                                <input type="color" :value="valid(from) ? norm(from) : '#000000'" @input="from = $event.target.value">
                                            </label>
                                            <span class="brc-hash">#</span>
                                            <input type="text" class="brc-hex" maxlength="7" spellcheck="false" autocomplete="off"
                                                   :value="from.replace('#','')" @input="from = $event.target.value" @blur="if (valid(from)) from = norm(from)" aria-label="Start color">
                                        </div>
                                        <div class="brc-err" x-show="!valid(from)" x-cloak>Use 6 hex digits, e.g. E11D48</div>
                                    </div>
                                    <template x-if="mode === 'gradient'">
                                        <button type="button" class="brc-swap" @click="swap()" title="Swap colors">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7h11l-3-3M17 17H6l3 3"/></svg>
                                        </button>
                                    </template>
                                    <template x-if="mode === 'gradient'">
                                        <div class="brc-field">
                                            <div class="brc-input" :class="!valid(to) && 'bad'">
                                                <label class="brc-sw" :style="'background:' + (valid(to) ? norm(to) : 'transparent')" title="Pick a color">
                                                    <input type="color" :value="valid(to) ? norm(to) : '#000000'" @input="to = $event.target.value">
                                                </label>
                                                <span class="brc-hash">#</span>
                                                <input type="text" class="brc-hex" maxlength="7" spellcheck="false" autocomplete="off"
                                                       :value="to.replace('#','')" @input="to = $event.target.value" @blur="if (valid(to)) to = norm(to)" aria-label="End color">
                                            </div>
                                            <div class="brc-err" x-show="!valid(to)">Use 6 hex digits, e.g. F97316</div>
                                            <div class="brc-err" x-show="valid(to) && norm(to) === norm(from)">Choose an end color different from the start color</div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <div class="brc-label">Presets</div>
                                <div class="brc-presets" x-show="mode === 'gradient'">
                                                                            <button type="button" class="brc-pre" :class="isPreset('#d9143e','#ff5a3c') && 'on'" @click="pick('#d9143e','#ff5a3c')">
                                            <i style="background:linear-gradient(135deg,#d9143e,#ff5a3c)"></i>
                                            <span>Reel Ember</span>
                                            <b x-show="isPreset('#d9143e','#ff5a3c')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#e11d48','#f97316') && 'on'" @click="pick('#e11d48','#f97316')">
                                            <i style="background:linear-gradient(135deg,#e11d48,#f97316)"></i>
                                            <span>Sunset Blaze</span>
                                            <b x-show="isPreset('#e11d48','#f97316')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#ec4899','#8b5cf6') && 'on'" @click="pick('#ec4899','#8b5cf6')">
                                            <i style="background:linear-gradient(135deg,#ec4899,#8b5cf6)"></i>
                                            <span>Neon Cyber</span>
                                            <b x-show="isPreset('#ec4899','#8b5cf6')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#6366f1','#a855f7') && 'on'" @click="pick('#6366f1','#a855f7')">
                                            <i style="background:linear-gradient(135deg,#6366f1,#a855f7)"></i>
                                            <span>Royal Indigo</span>
                                            <b x-show="isPreset('#6366f1','#a855f7')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#06b6d4','#3b82f6') && 'on'" @click="pick('#06b6d4','#3b82f6')">
                                            <i style="background:linear-gradient(135deg,#06b6d4,#3b82f6)"></i>
                                            <span>Ocean Cyan</span>
                                            <b x-show="isPreset('#06b6d4','#3b82f6')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#10b981','#06b6d4') && 'on'" @click="pick('#10b981','#06b6d4')">
                                            <i style="background:linear-gradient(135deg,#10b981,#06b6d4)"></i>
                                            <span>Emerald Aurora</span>
                                            <b x-show="isPreset('#10b981','#06b6d4')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#dc2626','#f59e0b') && 'on'" @click="pick('#dc2626','#f59e0b')">
                                            <i style="background:linear-gradient(135deg,#dc2626,#f59e0b)"></i>
                                            <span>Crimson Gold</span>
                                            <b x-show="isPreset('#dc2626','#f59e0b')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#e11d48','#4f46e5') && 'on'" @click="pick('#e11d48','#4f46e5')">
                                            <i style="background:linear-gradient(135deg,#e11d48,#4f46e5)"></i>
                                            <span>Dark Velvet</span>
                                            <b x-show="isPreset('#e11d48','#4f46e5')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#f43f5e','#fbbf24') && 'on'" @click="pick('#f43f5e','#fbbf24')">
                                            <i style="background:linear-gradient(135deg,#f43f5e,#fbbf24)"></i>
                                            <span>Sunfire</span>
                                            <b x-show="isPreset('#f43f5e','#fbbf24')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                    </div>
                                <div class="brc-presets" x-show="mode === 'solid'">
                                                                            <button type="button" class="brc-pre" :class="isPreset('#d9143e') && 'on'" @click="pick('#d9143e')">
                                            <i style="background:#d9143e"></i>
                                            <span>Reel Crimson (default)</span>
                                            <b x-show="isPreset('#d9143e')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#e11d48') && 'on'" @click="pick('#e11d48')">
                                            <i style="background:#e11d48"></i>
                                            <span>Rose</span>
                                            <b x-show="isPreset('#e11d48')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#6366f1') && 'on'" @click="pick('#6366f1')">
                                            <i style="background:#6366f1"></i>
                                            <span>Indigo</span>
                                            <b x-show="isPreset('#6366f1')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#8b5cf6') && 'on'" @click="pick('#8b5cf6')">
                                            <i style="background:#8b5cf6"></i>
                                            <span>Violet</span>
                                            <b x-show="isPreset('#8b5cf6')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#2563eb') && 'on'" @click="pick('#2563eb')">
                                            <i style="background:#2563eb"></i>
                                            <span>Blue</span>
                                            <b x-show="isPreset('#2563eb')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#0284c7') && 'on'" @click="pick('#0284c7')">
                                            <i style="background:#0284c7"></i>
                                            <span>Sky Blue</span>
                                            <b x-show="isPreset('#0284c7')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#0891b2') && 'on'" @click="pick('#0891b2')">
                                            <i style="background:#0891b2"></i>
                                            <span>Cyan</span>
                                            <b x-show="isPreset('#0891b2')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#059669') && 'on'" @click="pick('#059669')">
                                            <i style="background:#059669"></i>
                                            <span>Emerald</span>
                                            <b x-show="isPreset('#059669')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#d97706') && 'on'" @click="pick('#d97706')">
                                            <i style="background:#d97706"></i>
                                            <span>Amber</span>
                                            <b x-show="isPreset('#d97706')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#ea580c') && 'on'" @click="pick('#ea580c')">
                                            <i style="background:#ea580c"></i>
                                            <span>Orange</span>
                                            <b x-show="isPreset('#ea580c')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#dc2626') && 'on'" @click="pick('#dc2626')">
                                            <i style="background:#dc2626"></i>
                                            <span>Crimson</span>
                                            <b x-show="isPreset('#dc2626')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#db2777') && 'on'" @click="pick('#db2777')">
                                            <i style="background:#db2777"></i>
                                            <span>Pink</span>
                                            <b x-show="isPreset('#db2777')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                            <button type="button" class="brc-pre" :class="isPreset('#7c3aed') && 'on'" @click="pick('#7c3aed')">
                                            <i style="background:#7c3aed"></i>
                                            <span>Purple</span>
                                            <b x-show="isPreset('#7c3aed')"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></b>
                                        </button>
                                                                    </div>
                            </div>

                            <div class="brc-row" @click="grid = !grid" role="switch" :aria-checked="grid.toString()" tabindex="0" @keydown.space.prevent="grid = !grid">
                                <div style="flex:1">
                                    <div class="brc-row-t">Grid &amp; glow background</div>
                                    <div class="brc-row-d">A soft grid and a glow in your brand color behind the public website pages.</div>
                                </div>
                                <span class="brc-switch" :class="grid && 'on'"></span>
                            </div>
                        </div>

                        <!-- Live preview -->
                        <div class="brc-side">
                            <div class="brc-label">Live preview <small>Website</small></div>
                            <div class="brc-pv" :style="'--brc-pv:' + css + ';--brc-pv-c:' + (valid(from) ? norm(from) : '#000')">
                                <div class="brc-pv-glow" x-show="grid" :style="'background:' + css"></div>
                                <div class="brc-pv-grid" x-show="grid"></div>
                                <div class="brc-pv-nav">
                                    <div class="brc-pv-logo"><i :style="'background:' + css"></i>DrameReel</div>
                                    <div class="brc-pv-links"><span>Home</span><span>Ranking</span><span>My list</span></div>
                                </div>
                                <div class="brc-pv-hero">
                                    <span class="brc-pv-kicker"><i></i>New episodes daily</span>
                                    <div class="brc-pv-h">Short dramas,<br><em>big moments.</em></div>
                                    <div class="brc-pv-p">Buttons, links, tabs, progress bars and highlights use this color.</div>
                                    <div class="brc-pv-btns">
                                        <span class="brc-pv-btn"><svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M7 4.5v15l12-7.5z"/></svg>Watch now</span>
                                        <span class="brc-pv-ghost">My list</span>
                                    </div>
                                </div>
                                <div class="brc-pv-bar"><span>EP 4</span><span class="brc-pv-track"><i></i></span><span>12:40</span></div>
                            </div>
                            <div class="brc-note" :class="lowContrast && 'warn'">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
                                <span x-show="lowContrast">White text is hard to read on this color. Pick a darker or stronger color for buttons.</span>
                                <span x-show="!lowContrast">The mobile app keeps its own colors; this setting changes the website and this admin panel.</span>
                            </div>
                        </div>
                    </div>

                    <div class="brc-foot">
                        <div style="display:flex;align-items:center;gap:10px">
                            <button type="button" class="brc-reset" @click="reset()">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                                Reset to default
                            </button>
                            <span class="brc-dirty" x-show="dirty" x-cloak><i></i>Unsaved changes</span>
                        </div>
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs" x-bind:disabled="!canSave">
        <i data-lucide="check" class="w-4 h-4"></i>        <span>Save colors</span>
    </button>
                    </div>
                </div>
            </form>

            <script>
                function brandColors(init) {
                    const HEX = /^#?[0-9a-fA-F]{6}$/;
                    const norm = (v) => '#' + String(v || '').trim().replace(/^#/, '').toLowerCase();
                    const grad = (a, b) => 'linear-gradient(135deg, ' + a + ' 0%, ' + b + ' 100%)';
                    const savedMode = init.mode, savedFrom = norm(init.from), savedTo = norm(init.to), savedGrid = !!init.grid;
                    let open = false;
                    try { open = localStorage.getItem('dr_brand_colors_open') === '1'; } catch (e) {}
                    return {
                        open,
                        mode: savedMode,
                        from: savedFrom,
                        to: savedTo,
                        grid: savedGrid,
                        saved: {
                            from: savedFrom,
                            css: savedMode === 'gradient' ? grad(savedFrom, savedTo) : savedFrom,
                            label: savedMode === 'gradient' ? (savedFrom + ' → ' + savedTo).toUpperCase() : savedFrom.toUpperCase(),
                        },
                        valid(v) { return HEX.test(String(v || '').trim()); },
                        norm,
                        toggle() {
                            this.open = !this.open;
                            try { localStorage.setItem('dr_brand_colors_open', this.open ? '1' : '0'); } catch (e) {}
                        },
                        setMode(m) {
                            this.mode = m;
                            if (m === 'gradient' && (!this.valid(this.to) || norm(this.to) === norm(this.from))) this.to = '#f97316';
                        },
                        pick(a, b) {
                            this.from = norm(a);
                            if (b) { this.mode = 'gradient'; this.to = norm(b); } else { this.mode = 'solid'; }
                        },
                        isPreset(a, b) {
                            if (norm(this.from) !== norm(a)) return false;
                            return b ? (this.mode === 'gradient' && norm(this.to) === norm(b)) : this.mode === 'solid';
                        },
                        swap() { const t = this.from; this.from = this.to; this.to = t; },
                        reset() { this.mode = 'solid'; this.from = norm(init.def); },
                        get css() {
                            const a = this.valid(this.from) ? norm(this.from) : savedFrom;
                            if (this.mode !== 'gradient') return a;
                            const b = this.valid(this.to) ? norm(this.to) : a;
                            return grad(a, b);
                        },
                        get lowContrast() {
                            if (!this.valid(this.from)) return false;
                            const h = norm(this.from).slice(1);
                            const l = [0, 2, 4].map((i) => {
                                const c = parseInt(h.substr(i, 2), 16) / 255;
                                return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
                            });
                            const lum = 0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2];
                            return 1.05 / (lum + 0.05) < 3;
                        },
                        get dirty() {
                            return this.mode !== savedMode || norm(this.from) !== savedFrom || this.grid !== savedGrid
                                || (this.mode === 'gradient' && norm(this.to) !== savedTo);
                        },
                        get canSave() {
                            return this.dirty && this.valid(this.from) && (this.mode === 'solid' || (this.valid(this.to) && norm(this.to) !== norm(this.from)));
                        },
                        onSubmit(e) {
                            if (!this.canSave) { e.preventDefault(); return; }
                            try { localStorage.setItem('dr_brand_colors_open', '1'); } catch (err) {}
                        },
                    };
                }
            </script>

            <!-- DrameReel 1.0.5: General settings in clear sections -->
            <style>
                .gs{border:1px solid var(--brc-line,#e7e5e4);background:#fff;border-radius:14px;overflow:hidden}
                .dark .gs{background:#14141c;border-color:#24242f}
                .gs-sec{display:grid;grid-template-columns:1fr;gap:16px;padding:22px 24px;border-top:1px solid #efedea}
                .dark .gs-sec{border-color:#24242f}
                .gs-sec:first-of-type{border-top:0}
                @media(min-width:1024px){.gs-sec{grid-template-columns:minmax(0,280px) minmax(0,1fr);gap:32px}}
                .gs-h{font-size:14px;font-weight:600;color:#18181b;letter-spacing:-.01em}
                .dark .gs-h{color:#f4f1ea}
                .gs-d{font-size:12.5px;color:#71717a;margin-top:4px;line-height:1.5}
                .dark .gs-d{color:#9a9aa8}
                .gs-grid{display:grid;grid-template-columns:1fr;gap:16px}
                @media(min-width:768px){.gs-grid{grid-template-columns:1fr 1fr}}
                .gs-full{grid-column:1/-1}
                .gs-l{display:block;font-size:12.5px;font-weight:500;color:#27272a;margin-bottom:6px}
                .dark .gs-l{color:#e4e0d6}
                .gs-in{width:100%;height:40px;padding:0 12px;border:1px solid #e4e4e7;border-radius:9px;background:#fff;font-size:13.5px;color:#18181b;transition:border-color .15s,box-shadow .15s}
                .dark .gs-in{background:#101017;border-color:#2e2e3a;color:#f4f1ea}
                .gs-in:focus{outline:0;border-color:#a1a1aa;box-shadow:0 0 0 3px rgba(24,24,27,.08)}
                .gs-in.mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12.5px}
                .gs-hint{font-size:11.5px;color:#a1a1aa;margin-top:6px}
                .gs-hint a{color:inherit;text-decoration:underline}
                .gs-row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 14px;border:1px solid #e4e4e7;border-radius:11px}
                .dark .gs-row{border-color:#2e2e3a}
                .gs-row-t{font-size:13px;font-weight:500;color:#18181b}
                .dark .gs-row-t{color:#f4f1ea}
                .gs-row-d{font-size:12px;color:#71717a;margin-top:1px}
                .gs-warn{border-color:#fcd34d;background:#fffbeb}
                .dark .gs-warn{border-color:#78350f;background:rgba(120,53,15,.18)}
                .gs-file{display:block;width:100%;font-size:12.5px;color:#71717a}
                .gs-file::file-selector-button{height:34px;padding:0 14px;margin-inline-end:12px;border:1px solid #e4e4e7;border-radius:8px;background:#fff;color:#18181b;font-weight:500;font-size:12.5px;cursor:pointer}
                .dark .gs-file::file-selector-button{background:#1c1c26;border-color:#2e2e3a;color:#f4f1ea}
                .gs-media{display:flex;align-items:center;gap:14px;margin-bottom:10px}
                .gs-thumb{height:48px;min-width:48px;max-width:220px;border-radius:10px;border:1px solid #e4e4e7;background:repeating-conic-gradient(#f4f4f5 0 25%,#fff 0 50%) 0 0/12px 12px;display:grid;place-items:center;padding:6px;overflow:hidden}
                .dark .gs-thumb{border-color:#2e2e3a;background:#0b0b10}
                .gs-thumb img{max-height:36px;max-width:200px;object-fit:contain}
                .gs-foot{display:flex;justify-content:flex-end;padding:14px 24px;border-top:1px solid #efedea;background:#fafaf9}
                .dark .gs-foot{border-color:#24242f;background:#101017}
            </style>
            <form method="POST" action="{{ url('/settings/general') }}" enctype="multipart/form-data" class="gs">
                <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">                <input type="hidden" name="_method" value="PUT">
                <!-- Identity -->
                <section class="gs-sec">
                    <div>
                        <div class="gs-h">Identity</div>
                        <div class="gs-d">Name and logo shown in the website header, emails and the admin panel.</div>
                    </div>
                    <div class="gs-grid">
                        <div class="gs-full">
                            <label class="gs-l" for="gs-app-name">Application name</label>
                            <input id="gs-app-name" type="text" name="app_name" class="gs-in" maxlength="120" value="{{ setting('app_name', '') }}" />
                        </div>
                        <div>
                            <label class="gs-l">Site logo</label>
                                                        <input type="file" name="logo" accept="image/*" class="gs-file" />
                                                        <p class="gs-hint">PNG or SVG with a transparent background, about 160 × 40 px.</p>
                        </div>
                        <div>
                            <label class="gs-l">Favicon</label>
                                                            @if(setting('favicon'))
                            <div class="gs-media"><span class="gs-thumb" style="width:48px"><img src="{{ asset(setting('favicon')) }}" alt="" onerror="this.closest('.gs-media').remove()"></span></div>
                            @endif
                                                        <input type="file" name="favicon" accept="image/*" class="gs-file" />
                                                        <p class="gs-hint">Square image. If empty, it is made from the site logo (32 × 32).</p>
                        </div>
                        <div class="gs-row">
                            <div><div class="gs-row-t">Show logo</div><div class="gs-row-d">Display the uploaded logo in the header.</div></div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="show_site_logo" value="0">
                                <input type="checkbox" name="show_site_logo" value="1" @checked(setting('show_site_logo', '1') === '1') class="sr-only dr-settings-toggle-input">
                                <div class="dr-settings-toggle-track"></div>
                            </label>
                        </div>
                        <div class="gs-row">
                            <div><div class="gs-row-t">Hide site name</div><div class="gs-row-d">Show the logo only, without the name next to it.</div></div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="hide_site_name" value="0">
                                <input type="checkbox" name="hide_site_name" value="1" @checked(setting('hide_site_name', '0') === '1') class="sr-only dr-settings-toggle-input">
                                <div class="dr-settings-toggle-track"></div>
                            </label>
                        </div>
                    </div>
                </section>

                <!-- Support -->
                <section class="gs-sec">
                    <div>
                        <div class="gs-h">Support contact</div>
                        <div class="gs-d">Shown to viewers on the website footer, support pages and in the app.</div>
                    </div>
                    <div class="gs-grid">
                        <div>
                            <label class="gs-l" for="gs-email">Support email</label>
                            <input id="gs-email" type="email" name="support_email" class="gs-in" placeholder="support@mail.com" value="{{ setting('support_email', '') }}" />
                                                    </div>
                        <div>
                            <label class="gs-l" for="gs-phone">Support phone <span class="gs-hint" style="margin:0">(optional)</span></label>
                            <input id="gs-phone" type="text" name="support_phone" class="gs-in" placeholder="+18005550199" value="{{ setting('support_phone', '') }}" />
                        </div>
                    </div>
                </section>

                <!-- Defaults -->
                <section class="gs-sec">
                    <div>
                        <div class="gs-h">Region &amp; defaults</div>
                        <div class="gs-d">Time zone for daily rewards, reports and scheduled reminders; currency for prices; coins for new accounts.</div>
                    </div>
                    <div class="gs-grid">
                        <div>
                            <label class="gs-l">Time zone</label>
                            <select name="timezone" class="gs-in">
                                <option value="">--</option>
                                <optgroup label="Global">
                                    <option value="UTC" @selected(setting('timezone', 'UTC') === 'UTC')>UTC (Coordinated Universal Time)</option>
                                </optgroup>
                                <optgroup label="Africa & Middle East">
                                    <option value="Africa/Cairo" >Africa/Cairo (GMT+2)</option>
                                    <option value="Africa/Casablanca" >Africa/Casablanca (GMT+1)</option>
                                    <option value="Africa/Lagos" >Africa/Lagos (GMT+1)</option>
                                    <option value="Africa/Nairobi" >Africa/Nairobi (GMT+3)</option>
                                    <option value="Africa/Johannesburg" >Africa/Johannesburg (GMT+2)</option>
                                    <option value="Asia/Riyadh" >Asia/Riyadh (GMT+3)</option>
                                    <option value="Asia/Dubai" >Asia/Dubai (GMT+4)</option>
                                    <option value="Asia/Amman" >Asia/Amman (GMT+3)</option>
                                    <option value="Asia/Beirut" >Asia/Beirut (GMT+3)</option>
                                    <option value="Asia/Baghdad" >Asia/Baghdad (GMT+3)</option>
                                    <option value="Asia/Tehran" >Asia/Tehran (GMT+3:30)</option>
                                    <option value="Asia/Jerusalem" >Asia/Jerusalem (GMT+3)</option>
                                </optgroup>
                                <optgroup label="Europe">
                                    <option value="Europe/London" >Europe/London (GMT+0 / BST)</option>
                                    <option value="Europe/Dublin" >Europe/Dublin (GMT+0 / IST)</option>
                                    <option value="Europe/Paris" >Europe/Paris (GMT+1 / CEST)</option>
                                    <option value="Europe/Berlin" >Europe/Berlin (GMT+1 / CEST)</option>
                                    <option value="Europe/Madrid" >Europe/Madrid (GMT+1 / CEST)</option>
                                    <option value="Europe/Rome" >Europe/Rome (GMT+1 / CEST)</option>
                                    <option value="Europe/Amsterdam" >Europe/Amsterdam (GMT+1 / CEST)</option>
                                    <option value="Europe/Stockholm" >Europe/Stockholm (GMT+1 / CEST)</option>
                                    <option value="Europe/Moscow" >Europe/Moscow (GMT+3)</option>
                                    <option value="Europe/Istanbul" >Europe/Istanbul (GMT+3)</option>
                                    <option value="Europe/Athens" >Europe/Athens (GMT+2 / EEST)</option>
                                </optgroup>
                                <optgroup label="Americas">
                                    <option value="America/New_York" >America/New_York (EST / EDT)</option>
                                    <option value="America/Chicago" >America/Chicago (CST / CDT)</option>
                                    <option value="America/Denver" >America/Denver (MST / MDT)</option>
                                    <option value="America/Los_Angeles" >America/Los_Angeles (PST / PDT)</option>
                                    <option value="America/Toronto" >America/Toronto (EST / EDT)</option>
                                    <option value="America/Mexico_City" >America/Mexico_City (GMT-6)</option>
                                    <option value="America/Sao_Paulo" >America/Sao_Paulo (GMT-3)</option>
                                    <option value="America/Buenos_Aires" >America/Buenos_Aires (GMT-3)</option>
                                    <option value="America/Caracas" >America/Caracas (GMT-4)</option>
                                </optgroup>
                                <optgroup label="Asia & Pacific">
                                    <option value="Asia/Kolkata" >Asia/Kolkata — India (GMT+5:30)</option>
                                    <option value="Asia/Karachi" >Asia/Karachi — Pakistan (GMT+5)</option>
                                    <option value="Asia/Dhaka" >Asia/Dhaka — Bangladesh (GMT+6)</option>
                                    <option value="Asia/Bangkok" >Asia/Bangkok (GMT+7)</option>
                                    <option value="Asia/Jakarta" >Asia/Jakarta (GMT+7)</option>
                                    <option value="Asia/Singapore" >Asia/Singapore (GMT+8)</option>
                                    <option value="Asia/Kuala_Lumpur" >Asia/Kuala_Lumpur (GMT+8)</option>
                                    <option value="Asia/Manila" >Asia/Manila (GMT+8)</option>
                                    <option value="Asia/Hong_Kong" >Asia/Hong_Kong (GMT+8)</option>
                                    <option value="Asia/Shanghai" >Asia/Shanghai — China (GMT+8)</option>
                                    <option value="Asia/Taipei" >Asia/Taipei (GMT+8)</option>
                                    <option value="Asia/Seoul" >Asia/Seoul — South Korea (GMT+9)</option>
                                    <option value="Asia/Tokyo" >Asia/Tokyo — Japan (GMT+9)</option>
                                    <option value="Australia/Sydney" >Australia/Sydney (GMT+10 / AEDT)</option>
                                    <option value="Australia/Melbourne" >Australia/Melbourne (GMT+10 / AEDT)</option>
                                    <option value="Australia/Perth" >Australia/Perth (GMT+8)</option>
                                    <option value="Pacific/Auckland" >Pacific/Auckland — New Zealand (GMT+12 / NZDT)</option>
                                </optgroup>
                            </select>
                        </div>
                        <div>
                            <label class="gs-l">Default Currency</label>
                            <div class="flex items-center gap-2.5">
                                <span class="px-3 py-2 bg-slate-100 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono font-bold text-slate-800 dark:text-zinc-200">
                                    {{ $currency }} ({{ $currencySymbol }})
                                </span>
                                <a href="{{ url('/') }}/payments/settings" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-1 font-medium">
                                    <span>Manage in Monetization Settings &rarr;</span>
                                </a>
                            </div>
                            <input type="hidden" name="currency" value="{{ $currency }}">
                            <p class="gs-hint">Managed centrally in Monetization Settings for full gateway and pricing sync.</p>
                        </div>
                        <div>
                            <label class="gs-l" for="gs-bonus">Welcome bonus (coins)</label>
                            <input id="gs-bonus" type="number" min="0" max="1000000" name="welcome_bonus_coins" class="gs-in" value="{{ setting('welcome_bonus_coins', '10') }}" />
                            <p class="gs-hint">Given automatically to every new account. 0 = off.</p>
                        </div>
                    </div>
                </section>

                <!-- Player -->
                <section class="gs-sec">
                    <div>
                        <div class="gs-h">Player loading logo</div>
                        <div class="gs-d">Shown with a color-fill animation while a video is loading. Falls back to the site logo.</div>
                    </div>
                    <div>
                                                        @if(setting('player_loading_logo'))
                                                        <div x-data="{ deletePlayerLogo: false }" class="mb-3">
                                    <div x-show="!deletePlayerLogo" class="flex items-center justify-between gap-3 p-3.5 bg-slate-50 dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-800 rounded-xl">
                                        <div class="flex items-center gap-3">
                                            <div class="w-12 h-12 bg-white dark:bg-black rounded-lg p-2 border border-slate-200 dark:border-zinc-800 flex items-center justify-center shadow-xs">
                                                <img src="{{ asset(setting('player_loading_logo')) }}" class="max-h-full max-w-full object-contain" />
                                            </div>
                                            <div>
                                                <span class="text-xs font-bold text-slate-900 dark:text-zinc-100 block">Custom Player Loading Logo</span>
                                                <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-medium">Active during video buffering & load states</span>
                                            </div>
                                        </div>
                                        <button type="button" @click="deletePlayerLogo = true" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold border border-rose-200/70 dark:bg-rose-950/40 dark:border-rose-900/50 dark:text-rose-300 transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                    <div x-show="deletePlayerLogo" x-cloak class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-rose-50 border border-rose-200/70 dark:bg-rose-950/40 dark:border-rose-900/50">
                                        <div class="text-xs font-semibold text-rose-700 dark:text-rose-300">Player loading logo will be removed after saving (falls back to site logo).</div>
                                        <button type="button" @click="deletePlayerLogo = false" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold border border-slate-200 dark:bg-zinc-800 dark:border-zinc-700 dark:text-zinc-200 transition-colors">
                                            Undo
                                        </button>
                                    </div>
                                    <input type="hidden" name="delete_player_loading_logo" x-bind:value="deletePlayerLogo ? '1' : '0'">
                                </div>
                                                        @endif
                                                    <input type="file" name="player_loading_logo" accept=".svg,.png,.webp,.jpg,.jpeg,image/*" class="gs-file" />
                                                <p class="gs-hint">Best result: SVG or transparent PNG without a background.</p>
                    </div>
                </section>

                <!-- Integrations -->
                <section class="gs-sec">
                    <div>
                        <div class="gs-h">TMDB auto-fill</div>
                        <div class="gs-d">Fill series title, story, poster and genres from The Movie Database when you add a series.</div>
                    </div>
                    <div>
                        <label class="gs-l" for="gs-tmdb">TMDB API key (v3)</label>
                        <input id="gs-tmdb" type="text" name="tmdb_api_key" class="gs-in mono" autocomplete="off" spellcheck="false" placeholder="Paste your own TMDB API key" value="{{ setting('tmdb_api_key', '') }}" />
                        <p class="gs-hint">Free key: themoviedb.org → Settings → API. Leave empty to turn auto-fill off.</p>
                    </div>
                </section>

                <!-- Maintenance -->
                <section class="gs-sec">
                    <div>
                        <div class="gs-h">Maintenance</div>
                        <div class="gs-d">Temporarily close the website and the mobile app while you work on the server.</div>
                    </div>
                    <div class="gs-row {{ setting('maintenance_mode', '0') === '1' ? 'gs-warn' : '' }}">
                        <div><div class="gs-row-t">Maintenance mode</div><div class="gs-row-d">Viewers see a maintenance message. Admins and staff can still sign in and use everything.</div></div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="maintenance_mode" value="0">
                            <input type="checkbox" name="maintenance_mode" value="1" @checked(setting('maintenance_mode', '0') === '1') class="sr-only dr-settings-toggle-input">
                            <div class="dr-settings-toggle-track"></div>
                        </label>
                    </div>
                </section>

                <div class="gs-foot">
                    <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="check" class="w-4 h-4"></i>        <span>Save general settings</span>
    </button>
                </div>
            </form>
        </div>
