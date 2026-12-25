@extends('layouts.admin')
@section('title', 'Payment Gateways - ' . $appName)
@section('content')
@php
    $gwCfg = $gateways;
    $gwFlat = [];
    foreach ($gwCfg as $cfg) {
        if (is_array($cfg)) { $gwFlat += $cfg; }
    }
    $gwSecret = fn (string $field) => trim((string) ($gwFlat[$field] ?? '')) !== '';
    $gwVal = fn (string $field) => (string) ($gwFlat[$field] ?? '');
    $gwState = [];
    $gwMissing = [];
    foreach ($required as $key => $fields) {
        $cfg = $gwCfg[$key] ?? [];
        if (empty($cfg['enabled'])) {
            $gwState[$key] = 'off';
            $gwMissing[$key] = [];
            continue;
        }
        $missing = array_values(array_filter($fields, fn ($f) => trim((string) ($cfg[$f] ?? '')) === ''));
        $gwMissing[$key] = $missing;
        $gwState[$key] = $missing ? 'setup' : 'live';
    }
    $gwEnabledCount = count(array_filter($gwState, fn ($s) => $s !== 'off'));
    $gwActiveCount = count(array_filter($gwState, fn ($s) => $s === 'live'));
    $gwSetupCount = count(array_filter($gwState, fn ($s) => $s === 'setup'));
    $gwTotal = count($gwState);
    $gwGroups = [
        'Web checkout' => ['stripe', 'paypal', 'flutterwave', 'razorpay', 'paystack'],
        'In-app stores' => ['google_play', 'app_store'],
    ];
    $gwTabList = array_merge(...array_values($gwGroups));
    $gwPlatTitles = ['web' => 'Web', 'android' => 'Android app', 'ios' => 'iOS app'];
    $gwPlatIcons = ['web' => 'globe', 'android' => 'smartphone', 'ios' => 'apple'];
    $gwMeta = [
        'stripe' => ['name' => 'Stripe', 'logo' => '<img src="' . asset('img/payments/stripe.png') . '" alt="">', 'logo_dark' => false, 'platforms' => ['web', 'android', 'ios']],
        'paypal' => ['name' => 'PayPal', 'logo' => '<img src="' . asset('img/payments/paypal.png') . '" alt="">', 'logo_dark' => false, 'platforms' => ['web', 'android', 'ios']],
        'flutterwave' => ['name' => 'Flutterwave', 'logo' => '<img src="' . asset('img/payments/flutterwave.png') . '" alt="">', 'logo_dark' => false, 'platforms' => ['web', 'android', 'ios']],
        'razorpay' => ['name' => 'Razorpay', 'logo' => '<img src="' . asset('img/payments/razorpay.png') . '" alt="">', 'logo_dark' => false, 'platforms' => ['web', 'android', 'ios']],
        'paystack' => ['name' => 'Paystack', 'logo' => '<img src="' . asset('img/payments/paystack.svg') . '" alt="">', 'logo_dark' => false, 'platforms' => ['web', 'android', 'ios']],
        'google_play' => ['name' => 'Google Play Billing', 'logo' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.6 3.2 13.4 12l-8.8 8.8c-.4-.2-.6-.6-.6-1.1V4.3c0-.5.2-.9.6-1.1Z" fill="#00d26a"/><path d="m16.4 9-3 3 3 3 3.4-1.9c1-.6 1-1.6 0-2.2Z" fill="#ffc107"/><path d="M4.6 3.2c.3-.2.8-.2 1.2 0L16.4 9l-3 3Z" fill="#00b0ff"/><path d="M4.6 20.8 13.4 12l3 3-10.6 5.8c-.4.2-.9.2-1.2 0Z" fill="#ff3d57"/></svg>', 'logo_dark' => false, 'platforms' => ['android']],
        'app_store' => ['name' => 'Apple In-App Purchase', 'logo' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M16.4 12.6c0-2.4 2-3.5 2-3.6-1.1-1.6-2.8-1.8-3.4-1.8-1.4-.2-2.8.8-3.5.8-.7 0-1.8-.8-3-.8-1.5 0-3 .9-3.8 2.3-1.6 2.8-.4 7 1.2 9.3.8 1.1 1.7 2.4 2.9 2.3 1.2 0 1.6-.7 3-.7s1.8.7 3 .7c1.3 0 2.1-1.1 2.8-2.3.9-1.3 1.3-2.6 1.3-2.6s-2.5-1-2.5-3.6ZM14.1 5.6c.6-.8 1.1-1.9 1-3-.9 0-2.1.6-2.7 1.4-.6.7-1.1 1.8-1 2.9 1 .1 2.1-.5 2.7-1.3Z"/></svg>', 'logo_dark' => true, 'platforms' => ['ios']],
    ];
    $psCurrency = $paystackCurrency ?? ['supported' => [], 'checked_at' => null, 'store' => [], 'mismatches' => [], 'labels' => []];
    $psSupported = (array) ($psCurrency['supported'] ?? []);
    $psStore = (array) ($psCurrency['store'] ?? []);
    $psMismatch = (array) ($psCurrency['mismatches'] ?? []);
    $deepLinkScheme = trim((string) ($gwCfg['deep_link']['deep_link_scheme'] ?? '')) ?: 'dramereel';
    $storeWebhookToken = trim((string) setting('store_webhook_token', ''));
    $googlePlayNotifyUrl = url('/api/webhooks/store/google-play') . ($storeWebhookToken !== '' ? '?token=' . $storeWebhookToken : '');
    $gpServiceAccount = trim((string) ($gwFlat['google_play_service_account_json_base64'] ?? ''));
    $gpServiceEmail = '';
    if ($gpServiceAccount !== '') {
        $gpJson = json_decode($gpServiceAccount, true);
        if (!is_array($gpJson)) {
            $gpDecoded = base64_decode($gpServiceAccount, true);
            $gpJson = $gpDecoded ? json_decode($gpDecoded, true) : null;
        }
        $gpServiceEmail = is_array($gpJson) ? (string) ($gpJson['client_email'] ?? '') : '';
    }
    $gpServiceEmailLabel = $gpServiceEmail !== '' ? mask_email($gpServiceEmail) : 'your-service-account@project.iam.gserviceaccount.com';
@endphp
    <nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
        <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
            <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
            <span class="hidden sm:inline">Home</span>
        </a>
    
                <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                                <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                    <span class="sm:hidden">Payment Gate…</span>
                    <span class="hidden sm:inline">Payment Gateways</span>
                </span>
                </nav>

    <div class="pg max-w-6xl" x-data="{ tab: (() => { const t = localStorage.getItem('payments_gateway_tab'); return @js($gwTabList).includes(t) ? t : 'stripe'; })(), go(t) { this.tab = t; localStorage.setItem('payments_gateway_tab', t); } }">
        @if(session('success'))
            <div class="pg-flash pg-flash-ok"><i data-lucide="circle-check"></i><span>{{ session('success') }}</span></div>
        @endif
        @if(session('error'))
            <div class="pg-flash pg-flash-err"><i data-lucide="circle-alert"></i><span>{{ session('error') }}</span></div>
        @endif

        <div class="pg-head">
            <div>
                <h1>Payment Gateways</h1>
                <p>Connect payment providers, choose where each one appears and keep your webhooks in sync.</p>
            </div>
            <div class="pg-kpis">
                <div class="pg-kpi">
                    <span>Enabled</span>
                    <b>{{ $gwEnabledCount }}<em>/ {{ $gwTotal }}</em></b>
                </div>
                <div class="pg-kpi">
                    <span>Active</span>
                    <b class="is-ok">{{ $gwActiveCount }}</b>
                </div>
                <div class="pg-kpi">
                    <span>Needs setup</span>
                    <b class="is-warn">{{ $gwSetupCount }}</b>
                </div>
            </div>
        </div>

        <div class="pg-layout">
            <nav class="pg-nav" aria-label="Gateways">
                @foreach($gwGroups as $groupLabel => $groupKeys)
                    <div class="pg-nav-group">{{ $groupLabel }}</div>
                    @foreach($groupKeys as $key)
                        @php
                            $meta = $gwMeta[$key];
                            $state = $gwState[$key] ?? 'off';
                            $activePlatforms = (array) ($gwCfg[$key]['platforms'] ?? []);
                        @endphp
                        <button type="button" class="pg-nav-item" :class="tab === '{{ $key }}' && 'is-active'" @click="go('{{ $key }}')">
                            <span class="pg-logo pg-logo-sm{{ $meta['logo_dark'] ? ' pg-logo-dark' : '' }}">{!! $meta['logo'] !!}</span>
                            <span class="pg-nav-text"><b>{{ $meta['name'] }}</b>@if($state === 'live')<span class="pg-state is-live"><i></i>Active</span>@elseif($state === 'setup')<span class="pg-state is-setup"><i></i>Needs setup</span>@else<span class="pg-state"><i></i>Disabled</span>@endif</span>
                            <span class="pg-nav-plat">@foreach($meta['platforms'] as $plat)<i data-lucide="{{ $gwPlatIcons[$plat] }}" title="{{ $gwPlatTitles[$plat] }}" class="{{ in_array($plat, $activePlatforms, true) ? 'is-on' : '' }}"></i>@endforeach</span>
                        </button>
                    @endforeach
                @endforeach
            </nav>

            <div class="pg-main">
<form x-show="tab === 'stripe'" x-cloak method="POST" action="/payments/gateways/env" class="pg-panel">
                    @csrf
                    <input type="hidden" name="provider" value="stripe">
                    <div class="pg-panel-head">
                        <span class="pg-logo pg-logo-lg"><img src="{{ url('img/payments/stripe.png') }}" alt=""></span>
                        <div class="pg-panel-title">
                            <div class="pg-title-line"><h2>Stripe</h2>@if(($gwState['stripe'] ?? 'off') === 'live')<span class="pg-state pg-state-pill is-live"><i></i>Active</span>@elseif(($gwState['stripe'] ?? 'off') === 'setup')<span class="pg-state pg-state-pill is-setup"><i></i>Needs setup</span>@else<span class="pg-state pg-state-pill"><i></i>Disabled</span>@endif</div>
                            <p>Cards, Apple Pay and Google Pay on the web checkout.</p>
                        </div>
                        <label class="pg-switch" title="Enable Stripe">
                            <input type="checkbox" name="enabled" value="1" @checked(!empty($gwCfg['stripe']['enabled']))>
                            <span class="pg-switch-track"><span></span></span>
                            <span class="pg-switch-label">Enabled</span>
                        </label>
                    </div>

                    
@if(($gwState['stripe'] ?? 'off') === 'setup')
                        <div class="pg-alert"><i data-lucide="triangle-alert"></i><div><b>Missing required keys</b><span>{{ implode(', ', array_map(fn ($f) => strtoupper($f), $gwMissing['stripe'] ?? [])) }}</span></div></div>
                    @endif
                                        <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Availability</h3><p>Choose where customers can pay with Stripe.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-chips">
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="web" @checked(in_array('web', (array) ($gwCfg['stripe']['platforms'] ?? []), true))>
                                    <span><i data-lucide="globe"></i>Web<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="android" @checked(in_array('android', (array) ($gwCfg['stripe']['platforms'] ?? []), true))>
                                    <span><i data-lucide="smartphone"></i>Android app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="ios" >
                                    <span><i data-lucide="apple"></i>iOS app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                </div>
                            <p class="pg-note"><i data-lucide="info"></i><span>Inside the iOS app Apple only accepts In-App Purchase for coins and VIP, so turning on iOS for this gateway can get the app rejected. Google Play applies a similar rule on Android in most countries.</span></p>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Credentials</h3><p>Saved to your server environment. Leave a secret empty to keep the current value.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-fields grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Secret Key</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="stripe_secret_key" value="{{ $gwVal('stripe_secret_key') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('stripe_secret_key') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Webhook Secret</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="stripe_webhook_secret" value="{{ $gwVal('stripe_webhook_secret') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('stripe_webhook_secret') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        
                                </div>
                            </div>
                        </div>
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Webhook endpoint</h3><p>Add this URL in the provider dashboard so payments are confirmed automatically.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-copy" x-data="{ done: false }">
                                    <code>{{ url('api/webhooks/stripe') }}</code>
                                    <button type="button" @click="navigator.clipboard && navigator.clipboard.writeText('{{ str_replace('/', '\/', url('/api/webhooks/stripe')) }}'); done = true; setTimeout(() => done = false, 1500)">
                                        <i data-lucide="copy" x-show="!done"></i><i data-lucide="check" x-show="done" x-cloak></i><span x-text="done ? 'Copied' : 'Copy'">Copy</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Setup guide</h3><p>Step-by-step: where to find each value.</p></div>
                            <div class="pg-row-body">
                                <details class="pg-guide">
                                    <summary><i data-lucide="book-open"></i><span>Where to get these values</span><i data-lucide="chevron-down" class="pg-guide-chev"></i></summary>
                                    <div class="pg-guide-body">
                                <div class="mt-3 space-y-4 text-xs text-slate-600 dark:text-zinc-400">
                                    <ol class="list-decimal pl-5 space-y-3">
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Open the Stripe Dashboard</div>
                                            <div>
                                                Go to
                                                <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://dashboard.stripe.com/login" target="_blank" rel="noopener">https://dashboard.stripe.com/login</a>
                                                and turn on <b>Test mode</b> (top-right corner) while you test, then switch it off when you go live.
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Copy the Secret Key</div>
                                            <div>
                                                From the left menu open <b>Developers → API keys</b>.
                                                Under <b>Standard keys</b> you will see <b>Secret key</b> (starts with <span class="font-mono">sk_test_</span> in test mode or <span class="font-mono">sk_live_</span> in live mode).
                                                Copy it and paste it into the <b>Secret Key</b> field above.
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Create the Webhook endpoint and copy the Signing secret</div>
                                            <div>
                                                Still under <b>Developers → Webhooks</b> click <b>Add an endpoint</b> and fill:
                                                <ul class="list-disc pl-5 mt-1 space-y-1">
                                                    <li><b>Endpoint URL:</b> <span class="font-mono text-indigo-600 dark:text-indigo-400">{{ url('api/webhooks/stripe') }}</span></li>
                                                    <li><b>Events to send:</b> add at least <b><code>checkout.session.completed</code></b>, <b><code>checkout.session.async_payment_succeeded</code></b>, <b><code>payment_intent.succeeded</code></b>, <b><code>charge.refunded</code></b> and <b><code>customer.subscription.updated</code></b>.</li>
                                                    <li>After saving the endpoint, Stripe shows you a <b>Signing secret</b> (starts with <span class="font-mono">whsec_</span>). Copy it into the <b>Webhook Secret</b> field above.</li>
                                                </ul>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Test mode vs Live mode</div>
                                            <div>
                                                When you switch Stripe Dashboard between Test / Live modes you get <b>completely different</b> keys and webhook secrets.
                                                Always paste the matching pair into this panel and rebuild your mobile app with the correct publishable key.
                                            </div>
                                        </li>
                                    </ol>
                                    <div class="text-[11px] pt-2 border-t border-slate-200 dark:border-zinc-800">
                                        Docs:
                                        <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://docs.stripe.com/keys" target="_blank" rel="noopener">stripe.com/keys</a>
                                        ·
                                        <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://docs.stripe.com/webhooks" target="_blank" rel="noopener">stripe.com/webhooks</a>
                                    </div>
                                </div>
                            
                                    </div>
                                </details>
                            </div>
                        </div>
                    </div>

                    <div class="pg-foot">
                        <span>Changes apply right after saving.</span>
                        <button type="submit" class="pg-btn"><i data-lucide="save"></i>Save Stripe</button>
                    </div>
                </form>

<form x-show="tab === 'paypal'" x-cloak method="POST" action="/payments/gateways/env" class="pg-panel">
                    @csrf
                    <input type="hidden" name="provider" value="paypal">
                    <div class="pg-panel-head">
                        <span class="pg-logo pg-logo-lg"><img src="{{ url('img/payments/paypal.png') }}" alt=""></span>
                        <div class="pg-panel-title">
                            <div class="pg-title-line"><h2>PayPal</h2>@if(($gwState['paypal'] ?? 'off') === 'live')<span class="pg-state pg-state-pill is-live"><i></i>Active</span>@elseif(($gwState['paypal'] ?? 'off') === 'setup')<span class="pg-state pg-state-pill is-setup"><i></i>Needs setup</span>@else<span class="pg-state pg-state-pill"><i></i>Disabled</span>@endif</div>
                            <p>PayPal balance and cards through PayPal Checkout.</p>
                        </div>
                        <label class="pg-switch" title="Enable PayPal">
                            <input type="checkbox" name="enabled" value="1" @checked(!empty($gwCfg['paypal']['enabled']))>
                            <span class="pg-switch-track"><span></span></span>
                            <span class="pg-switch-label">Enabled</span>
                        </label>
                    </div>

                    
@if(($gwState['paypal'] ?? 'off') === 'setup')
                        <div class="pg-alert"><i data-lucide="triangle-alert"></i><div><b>Missing required keys</b><span>{{ implode(', ', array_map(fn ($f) => strtoupper($f), $gwMissing['paypal'] ?? [])) }}</span></div></div>
                    @endif
                                        <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Availability</h3><p>Choose where customers can pay with PayPal.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-chips">
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="web" @checked(in_array('web', (array) ($gwCfg['paypal']['platforms'] ?? []), true))>
                                    <span><i data-lucide="globe"></i>Web<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="android" @checked(in_array('android', (array) ($gwCfg['paypal']['platforms'] ?? []), true))>
                                    <span><i data-lucide="smartphone"></i>Android app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="ios" >
                                    <span><i data-lucide="apple"></i>iOS app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                </div>
                            <p class="pg-note"><i data-lucide="info"></i><span>Inside the iOS app Apple only accepts In-App Purchase for coins and VIP, so turning on iOS for this gateway can get the app rejected. Google Play applies a similar rule on Android in most countries.</span></p>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Credentials</h3><p>Saved to your server environment. Leave a secret empty to keep the current value.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-fields grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Mode</label>
                            <select name="paypal_mode" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none">
                                <option value="sandbox" @selected(($gwFlat['paypal_mode'] ?? 'sandbox') === 'sandbox')>sandbox</option>
                                <option value="live" @selected(($gwFlat['paypal_mode'] ?? 'sandbox') === 'live')>live</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Webhook ID</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="paypal_webhook_id" value="{{ $gwVal('paypal_webhook_id') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('paypal_webhook_id') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Client ID</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="paypal_client_id" value="{{ $gwVal('paypal_client_id') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('paypal_client_id') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Client Secret</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="paypal_client_secret" value="{{ $gwVal('paypal_client_secret') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('paypal_client_secret') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        
                                </div>
                            </div>
                        </div>
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Webhook endpoint</h3><p>Add this URL in the provider dashboard so payments are confirmed automatically.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-copy" x-data="{ done: false }">
                                    <code>{{ url('api/webhooks/paypal') }}</code>
                                    <button type="button" @click="navigator.clipboard && navigator.clipboard.writeText('{{ str_replace('/', '\/', url('/api/webhooks/paypal')) }}'); done = true; setTimeout(() => done = false, 1500)">
                                        <i data-lucide="copy" x-show="!done"></i><i data-lucide="check" x-show="done" x-cloak></i><span x-text="done ? 'Copied' : 'Copy'">Copy</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Setup guide</h3><p>Step-by-step: where to find each value.</p></div>
                            <div class="pg-row-body">
                                <details class="pg-guide">
                                    <summary><i data-lucide="book-open"></i><span>Where to get these values</span><i data-lucide="chevron-down" class="pg-guide-chev"></i></summary>
                                    <div class="pg-guide-body">
                                <div class="mt-3 space-y-4 text-xs text-slate-600 dark:text-zinc-400">
                                    <ol class="list-decimal pl-5 space-y-3">
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Open the PayPal Developer Dashboard</div>
                                            <div>
                                                Go to
                                                <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://developer.paypal.com/dashboard/applications/sandbox" target="_blank" rel="noopener">https://developer.paypal.com/dashboard/applications/sandbox</a>
                                                and log in with your business PayPal account.
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Choose Mode (Sandbox or Live)</div>
                                            <div>
                                                At the top of the page, switch between the <b>Sandbox</b> (testing) and <b>Live</b> (real payments) tabs based on what you set in the <b>Mode</b> dropdown above.
                                                You must create a separate REST API app for each mode.
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Create a REST API app and copy Client ID / Client Secret</div>
                                            <div>
                                                Go to <b>My Apps &amp; Credentials → REST API apps</b> and click <b>Create App</b>.
                                                After the app is created you will see two values on the app page:
                                                <ul class="list-disc pl-5 mt-1 space-y-1">
                                                    <li><b>Client ID</b> → paste it into the <b>Client ID</b> field above.</li>
                                                    <li><b>Secret</b> → click <b>Show</b>, copy it, and paste into the <b>Client Secret</b> field above.</li>
                                                </ul>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Add your website URLs inside the PayPal App</div>
                                            <div>
                                                On the same PayPal App configuration page, scroll down to <b>App Settings → Website</b> and add these two URLs <b>(replace <span class="font-mono bg-slate-200 dark:bg-zinc-800 px-1 rounded">YOUR-DOMAIN.COM</span> with your real domain)</b>:
                                                <ul class="list-disc pl-5 mt-1 space-y-1">
                                                    <li><b>Return URL (success):</b> <span class="font-mono text-indigo-600 dark:text-indigo-400">{{ url('payment-return/paypal/PAYPAL-PAYMENT-ORDER-ULID') }}</span> <span class="text-[11px]">(the app generates this URL automatically for each order — allow any value after <span class="font-mono">/payment-return/paypal/</span> in your PayPal configuration)</span></li>
                                                    <li><b>Cancel URL (user cancels):</b> <span class="font-mono text-indigo-600 dark:text-indigo-400">{{ url('payment-return/paypal/PAYPAL-PAYMENT-ORDER-ULID') }}</span> <span class="text-[11px]">(same — allow any value after <span class="font-mono">/payment-return/paypal/</span>)</span></li>
                                                </ul>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Create the Webhook and copy the Webhook ID</div>
                                            <div>
                                                Still inside the same PayPal App page, scroll down to <b>WEBHOOKS</b> and click <b>Add webhook</b>:
                                                <ul class="list-disc pl-5 mt-1 space-y-1">
                                                    <li><b>Webhook URL:</b> <span class="font-mono text-indigo-600 dark:text-indigo-400">{{ url('api/webhooks/paypal') }}</span></li>
                                                    <li><b>Events to subscribe:</b> enable at least <b><code>PAYMENT.CAPTURE.COMPLETED</code></b>, <b><code>PAYMENT.CAPTURE.DENIED</code></b>, <b><code>PAYMENT.CAPTURE.REFUNDED</code></b> and <b><code>CHECKOUT.ORDER.APPROVED</code></b>.</li>
                                                    <li>After PayPal creates the webhook, copy the <b>Webhook ID</b> (it starts with <span class="font-mono">0UJ</span> or <span class="font-mono">9NE</span>) into the <b>Webhook ID</b> field above.</li>
                                                </ul>
                                            </div>
                                        </li>
                                    </ol>
                                    <div class="text-[11px] pt-2 border-t border-slate-200 dark:border-zinc-800">
                                        Docs:
                                        <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://developer.paypal.com/api/rest/" target="_blank" rel="noopener">paypal.com/rest-api</a>
                                        ·
                                        <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://developer.paypal.com/api/rest/webhooks/" target="_blank" rel="noopener">paypal.com/webhooks</a>
                                    </div>
                                </div>
                            
                                    </div>
                                </details>
                            </div>
                        </div>
                    </div>

                    <div class="pg-foot">
                        <span>Changes apply right after saving.</span>
                        <button type="submit" class="pg-btn"><i data-lucide="save"></i>Save PayPal</button>
                    </div>
                </form>

<form x-show="tab === 'flutterwave'" x-cloak method="POST" action="/payments/gateways/env" class="pg-panel">
                    @csrf
                    <input type="hidden" name="provider" value="flutterwave">
                    <div class="pg-panel-head">
                        <span class="pg-logo pg-logo-lg"><img src="{{ url('img/payments/flutterwave.png') }}" alt=""></span>
                        <div class="pg-panel-title">
                            <div class="pg-title-line"><h2>Flutterwave</h2>@if(($gwState['flutterwave'] ?? 'off') === 'live')<span class="pg-state pg-state-pill is-live"><i></i>Active</span>@elseif(($gwState['flutterwave'] ?? 'off') === 'setup')<span class="pg-state pg-state-pill is-setup"><i></i>Needs setup</span>@else<span class="pg-state pg-state-pill"><i></i>Disabled</span>@endif</div>
                            <p>Cards, mobile money and bank transfers across Africa.</p>
                        </div>
                        <label class="pg-switch" title="Enable Flutterwave">
                            <input type="checkbox" name="enabled" value="1" @checked(!empty($gwCfg['flutterwave']['enabled']))>
                            <span class="pg-switch-track"><span></span></span>
                            <span class="pg-switch-label">Enabled</span>
                        </label>
                    </div>

                    
@if(($gwState['flutterwave'] ?? 'off') === 'setup')
                        <div class="pg-alert"><i data-lucide="triangle-alert"></i><div><b>Missing required keys</b><span>{{ implode(', ', array_map(fn ($f) => strtoupper($f), $gwMissing['flutterwave'] ?? [])) }}</span></div></div>
                    @endif
                                        <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Availability</h3><p>Choose where customers can pay with Flutterwave.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-chips">
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="web" @checked(in_array('web', (array) ($gwCfg['flutterwave']['platforms'] ?? []), true))>
                                    <span><i data-lucide="globe"></i>Web<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="android" @checked(in_array('android', (array) ($gwCfg['flutterwave']['platforms'] ?? []), true))>
                                    <span><i data-lucide="smartphone"></i>Android app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="ios" >
                                    <span><i data-lucide="apple"></i>iOS app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                </div>
                            <p class="pg-note"><i data-lucide="info"></i><span>Inside the iOS app Apple only accepts In-App Purchase for coins and VIP, so turning on iOS for this gateway can get the app rejected. Google Play applies a similar rule on Android in most countries.</span></p>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Credentials</h3><p>Saved to your server environment. Leave a secret empty to keep the current value.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-fields grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Secret Key</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="flutterwave_secret_key" value="{{ $gwVal('flutterwave_secret_key') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('flutterwave_secret_key') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Webhook Hash</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="flutterwave_webhook_hash" value="{{ $gwVal('flutterwave_webhook_hash') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('flutterwave_webhook_hash') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        
                                </div>
                            </div>
                        </div>
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Webhook endpoint</h3><p>Add this URL in the provider dashboard so payments are confirmed automatically.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-copy" x-data="{ done: false }">
                                    <code>{{ url('api/webhooks/flutterwave') }}</code>
                                    <button type="button" @click="navigator.clipboard && navigator.clipboard.writeText('{{ str_replace('/', '\/', url('/api/webhooks/flutterwave')) }}'); done = true; setTimeout(() => done = false, 1500)">
                                        <i data-lucide="copy" x-show="!done"></i><i data-lucide="check" x-show="done" x-cloak></i><span x-text="done ? 'Copied' : 'Copy'">Copy</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Setup guide</h3><p>Step-by-step: where to find each value.</p></div>
                            <div class="pg-row-body">
                                <details class="pg-guide">
                                    <summary><i data-lucide="book-open"></i><span>Where to get these values</span><i data-lucide="chevron-down" class="pg-guide-chev"></i></summary>
                                    <div class="pg-guide-body">
                                <div class="mt-3 space-y-4 text-xs text-slate-600 dark:text-zinc-400">
                                    <ol class="list-decimal pl-5 space-y-3">
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Open the Flutterwave Dashboard</div>
                                            <div>
                                                Go to
                                                <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://dashboard.flutterwave.com/login" target="_blank" rel="noopener">https://dashboard.flutterwave.com/login</a>
                                                and switch between <b>Test mode</b> and <b>Live mode</b> from the top-right toggle.
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Copy the Secret Key</div>
                                            <div>
                                                From the left menu open <b>Settings → API Keys</b>.
                                                Copy the <b>Secret Key</b> (starts with <span class="font-mono">FLWSECK-</span>) into the <b>Secret Key</b> field above.
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Set the Webhook URL + Secret Hash</div>
                                            <div>
                                                Go to <b>Settings → Webhooks</b> and configure:
                                                <ul class="list-disc pl-5 mt-1 space-y-1">
                                                    <li><b>Webhook URL (use the exact URL from below):</b>
                                                        <div class="font-mono text-indigo-600 dark:text-indigo-400 break-all">{{ url('api/webhooks/flutterwave') }}</div>
                                                    </li>
                                                    <li><b>Webhook Secret Hash:</b> type any strong random string in Flutterwave, then copy the exact same value into the <b>Webhook Hash</b> field above (it is used to verify that the webhook is actually sent by Flutterwave).</li>
                                                </ul>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Return / Redirect URLs</div>
                                            <div>
                                                In your Flutterwave payment settings, or inside the mobile checkout parameters (already pre-configured in the app), set the success / failure URLs to the pattern:
                                                <ul class="list-disc pl-5 mt-1 space-y-1">
                                                    <li class="font-mono text-indigo-600 dark:text-indigo-400 break-all">{{ url('payment-return/flutterwave/PAYMENT-ORDER-ULID') }}</li>
                                                </ul>
                                                <div class="text-[11px] mt-1">(the app generates this URL automatically for each order — allow any value after <span class="font-mono">/payment-return/flutterwave/</span> in your Flutterwave redirect configuration)</div>
                                            </div>
                                        </li>
                                    </ol>
                                    <div class="text-[11px] pt-2 border-t border-slate-200 dark:border-zinc-800">
                                        Docs:
                                        <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://developer.flutterwave.com/docs/integrations/standard-payment/" target="_blank" rel="noopener">flutterwave.com/standard</a>
                                        ·
                                        <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://developer.flutterwave.com/docs/integration-guides/webhooks/" target="_blank" rel="noopener">flutterwave.com/webhooks</a>
                                    </div>
                                </div>
                            
                                    </div>
                                </details>
                            </div>
                        </div>
                    </div>

                    <div class="pg-foot">
                        <span>Changes apply right after saving.</span>
                        <button type="submit" class="pg-btn"><i data-lucide="save"></i>Save Flutterwave</button>
                    </div>
                </form>

<form x-show="tab === 'razorpay'" x-cloak method="POST" action="/payments/gateways/env" class="pg-panel">
                    @csrf
                    <input type="hidden" name="provider" value="razorpay">
                    <div class="pg-panel-head">
                        <span class="pg-logo pg-logo-lg"><img src="{{ url('img/payments/razorpay.png') }}" alt=""></span>
                        <div class="pg-panel-title">
                            <div class="pg-title-line"><h2>Razorpay</h2>@if(($gwState['razorpay'] ?? 'off') === 'live')<span class="pg-state pg-state-pill is-live"><i></i>Active</span>@elseif(($gwState['razorpay'] ?? 'off') === 'setup')<span class="pg-state pg-state-pill is-setup"><i></i>Needs setup</span>@else<span class="pg-state pg-state-pill"><i></i>Disabled</span>@endif</div>
                            <p>UPI, cards, net banking and wallets in India.</p>
                        </div>
                        <label class="pg-switch" title="Enable Razorpay">
                            <input type="checkbox" name="enabled" value="1" @checked(!empty($gwCfg['razorpay']['enabled']))>
                            <span class="pg-switch-track"><span></span></span>
                            <span class="pg-switch-label">Enabled</span>
                        </label>
                    </div>

                    
@if(($gwState['razorpay'] ?? 'off') === 'setup')
                        <div class="pg-alert"><i data-lucide="triangle-alert"></i><div><b>Missing required keys</b><span>{{ implode(', ', array_map(fn ($f) => strtoupper($f), $gwMissing['razorpay'] ?? [])) }}</span></div></div>
                    @endif
                                        <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Availability</h3><p>Choose where customers can pay with Razorpay.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-chips">
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="web" @checked(in_array('web', (array) ($gwCfg['razorpay']['platforms'] ?? []), true))>
                                    <span><i data-lucide="globe"></i>Web<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="android" @checked(in_array('android', (array) ($gwCfg['razorpay']['platforms'] ?? []), true))>
                                    <span><i data-lucide="smartphone"></i>Android app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="ios" >
                                    <span><i data-lucide="apple"></i>iOS app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                </div>
                            <p class="pg-note"><i data-lucide="info"></i><span>Inside the iOS app Apple only accepts In-App Purchase for coins and VIP, so turning on iOS for this gateway can get the app rejected. Google Play applies a similar rule on Android in most countries.</span></p>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Credentials</h3><p>Saved to your server environment. Leave a secret empty to keep the current value.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-fields grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Key ID</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="razorpay_key_id" value="{{ $gwVal('razorpay_key_id') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('razorpay_key_id') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Key Secret</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="razorpay_key_secret" value="{{ $gwVal('razorpay_key_secret') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('razorpay_key_secret') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Webhook Secret</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="razorpay_webhook_secret" value="{{ $gwVal('razorpay_webhook_secret') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('razorpay_webhook_secret') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        
                                </div>
                            </div>
                        </div>
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Webhook endpoint</h3><p>Add this URL in the provider dashboard so payments are confirmed automatically.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-copy" x-data="{ done: false }">
                                    <code>{{ url('api/webhooks/razorpay') }}</code>
                                    <button type="button" @click="navigator.clipboard && navigator.clipboard.writeText('{{ str_replace('/', '\/', url('/api/webhooks/razorpay')) }}'); done = true; setTimeout(() => done = false, 1500)">
                                        <i data-lucide="copy" x-show="!done"></i><i data-lucide="check" x-show="done" x-cloak></i><span x-text="done ? 'Copied' : 'Copy'">Copy</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Setup guide</h3><p>Step-by-step: where to find each value.</p></div>
                            <div class="pg-row-body">
                                <details class="pg-guide">
                                    <summary><i data-lucide="book-open"></i><span>Where to get these values</span><i data-lucide="chevron-down" class="pg-guide-chev"></i></summary>
                                    <div class="pg-guide-body">
                                <div class="mt-3 space-y-4 text-xs text-slate-600 dark:text-zinc-400">
                                    <ol class="list-decimal pl-5 space-y-3">
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Open the Razorpay Dashboard</div>
                                            <div>
                                                Go to
                                                <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://dashboard.razorpay.com/login" target="_blank" rel="noopener">https://dashboard.razorpay.com/login</a>
                                                and toggle <b>Test mode</b> from the bottom-left corner while you test, then switch to <b>Live mode</b> when you go live.
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Copy Key ID and Key Secret</div>
                                            <div>
                                                From the left menu go to <b>Account &amp; Settings → Website and app settings → API Keys</b>, then click <b>Generate Key</b>.
                                                <ul class="list-disc pl-5 mt-1 space-y-1">
                                                    <li>Copy <b>Key ID</b> (starts with <span class="font-mono">rzp_test_</span> or <span class="font-mono">rzp_live_</span>) into the <b>Key ID</b> field above.</li>
                                                    <li>Copy <b>Key Secret</b> (shown only once) into the <b>Key Secret</b> field above.</li>
                                                </ul>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Add the Webhook and Webhook Secret</div>
                                            <div>
                                                Still on the left menu open <b>Account &amp; Settings → Website and app settings → Webhooks</b> and click <b>Add New Webhook</b>:
                                                <ul class="list-disc pl-5 mt-1 space-y-1">
                                                    <li><b>Webhook URL:</b>
                                                        <div class="font-mono text-indigo-600 dark:text-indigo-400 break-all">{{ url('api/webhooks/razorpay') }}</div>
                                                    </li>
                                                    <li><b>Secret (Webhook Secret):</b> type any strong random value, copy it, and paste it into the <b>Webhook Secret</b> field above (it is used to verify that the webhook is sent by Razorpay).
                                                    </li>
                                                    <li><b>Active Events:</b> enable at least <b><code>payment.captured</code></b>, <b><code>payment.failed</code></b>, <b><code>refund.processed</code></b> and <b><code>subscription.activated</code></b>.</li>
                                                </ul>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Callback / Redirect URL</div>
                                            <div>
                                                In your Razorpay order / checkout options (pre-configured in the mobile app), set the redirect URL to the pattern:
                                                <div class="font-mono text-indigo-600 dark:text-indigo-400 break-all">{{ url('payment-return/razorpay/PAYMENT-ORDER-ULID') }}</div>
                                                <div class="text-[11px] mt-1">(the app generates this URL automatically for each order — allow any value after <span class="font-mono">/payment-return/razorpay/</span> in your Razorpay callback configuration)</div>
                                            </div>
                                        </li>
                                    </ol>
                                    <div class="text-[11px] pt-2 border-t border-slate-200 dark:border-zinc-800">
                                        Docs:
                                        <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://razorpay.com/docs/api/keys/" target="_blank" rel="noopener">razorpay.com/keys</a>
                                        ·
                                        <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://razorpay.com/docs/payments/payment-gateway/webhook-events/" target="_blank" rel="noopener">razorpay.com/webhooks</a>
                                    </div>
                                </div>
                            
                                    </div>
                                </details>
                            </div>
                        </div>
                    </div>

                    <div class="pg-foot">
                        <span>Changes apply right after saving.</span>
                        <button type="submit" class="pg-btn"><i data-lucide="save"></i>Save Razorpay</button>
                    </div>
                </form>

<form x-show="tab === 'paystack'" x-cloak method="POST" action="/payments/gateways/env" class="pg-panel">
                    @csrf
                    <input type="hidden" name="provider" value="paystack">
                    <div class="pg-panel-head">
                        <span class="pg-logo pg-logo-lg"><img src="{{ url('img/payments/paystack.svg') }}" alt=""></span>
                        <div class="pg-panel-title">
                            <div class="pg-title-line"><h2>Paystack</h2>@if(($gwState['paystack'] ?? 'off') === 'live')<span class="pg-state pg-state-pill is-live"><i></i>Active</span>@elseif(($gwState['paystack'] ?? 'off') === 'setup')<span class="pg-state pg-state-pill is-setup"><i></i>Needs setup</span>@else<span class="pg-state pg-state-pill"><i></i>Disabled</span>@endif</div>
                            <p>Cards, bank transfer, USSD and mobile money through Paystack Checkout.</p>
                        </div>
                        <label class="pg-switch" title="Enable Paystack">
                            <input type="checkbox" name="enabled" value="1" @checked(!empty($gwCfg['paystack']['enabled']))>
                            <span class="pg-switch-track"><span></span></span>
                            <span class="pg-switch-label">Enabled</span>
                        </label>
                    </div>

                    
@if(($gwState['paystack'] ?? 'off') === 'setup')
                        <div class="pg-alert"><i data-lucide="triangle-alert"></i><div><b>Missing required keys</b><span>{{ implode(', ', array_map(fn ($f) => strtoupper($f), $gwMissing['paystack'] ?? [])) }}</span></div></div>
                    @endif
                                        <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Availability</h3><p>Choose where customers can pay with Paystack.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-chips">
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="web" @checked(in_array('web', (array) ($gwCfg['paystack']['platforms'] ?? []), true))>
                                    <span><i data-lucide="globe"></i>Web<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="android" @checked(in_array('android', (array) ($gwCfg['paystack']['platforms'] ?? []), true))>
                                    <span><i data-lucide="smartphone"></i>Android app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="ios" >
                                    <span><i data-lucide="apple"></i>iOS app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                </div>
                            <p class="pg-note"><i data-lucide="info"></i><span>Inside the iOS app Apple only accepts In-App Purchase for coins and VIP, so turning on iOS for this gateway can get the app rejected. Google Play applies a similar rule on Android in most countries.</span></p>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Credentials</h3><p>Saved to your server environment. Leave a secret empty to keep the current value.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-fields grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Secret Key</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="paystack_secret_key" value="{{ $gwVal('paystack_secret_key') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('paystack_secret_key') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Public Key</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="paystack_public_key" value="{{ $gwVal('paystack_public_key') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('paystack_public_key') ? 'Configured' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                        </div>
                        
                                </div>
                            </div>
                        </div>
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Webhook endpoint</h3><p>Add this URL in the provider dashboard so payments are confirmed automatically.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-copy" x-data="{ done: false }">
                                    <code>{{ url('api/webhooks/paystack') }}</code>
                                    <button type="button" @click="navigator.clipboard && navigator.clipboard.writeText('{{ str_replace('/', '\/', url('/api/webhooks/paystack')) }}'); done = true; setTimeout(() => done = false, 1500)">
                                        <i data-lucide="copy" x-show="!done"></i><i data-lucide="check" x-show="done" x-cloak></i><span x-text="done ? 'Copied' : 'Copy'">Copy</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Currency</h3><p>Paystack only charges in the currency enabled on your Paystack account. Packages set to any other currency fail with "Currency not supported by merchant".</p></div>
                            <div class="pg-row-body">
                                <div class="text-xs text-slate-700 dark:text-zinc-300 space-y-1.5">
                                    <div><span class="text-slate-500 dark:text-zinc-400">Store &amp; packages:</span> <b class="font-mono">{{ implode(', ', $psStore) ?: '—' }}</b></div>
                                    @if($psSupported)
                                        <div><span class="text-slate-500 dark:text-zinc-400">Paystack account charges in:</span> <b class="font-mono">{{ implode(', ', $psSupported) }}</b>@if(!empty($psCurrency['checked_at']))<span class="text-[11px] text-slate-400"> · checked {{ \Illuminate\Support\Carbon::parse($psCurrency['checked_at'])->diffForHumans() }}</span>@endif</div>
                                    @else
                                        <div class="text-slate-500 dark:text-zinc-400">Not checked yet — run the check to see which currency your Paystack account can charge in.</div>
                                    @endif
                                </div>
                                @if($psMismatch)
                                    <div class="pg-note" style="color: var(--warn)">
                                        <i data-lucide="triangle-alert"></i>
                                        <span>{{ implode(', ', $psMismatch) }} is not accepted by this Paystack account. Switch the store and every coin/VIP package to {{ $psSupported[0] ?? '' }} to fix checkout — amounts stay the same.</span>
                                    </div>
                                @endif
                                <div class="flex flex-wrap items-center gap-2 mt-4">
                                    <button type="submit" formaction="{{ url('/payments/gateways/paystack/currency-check') }}" formmethod="POST" class="pg-btn pg-btn-ghost"><i data-lucide="refresh-cw"></i>Check Paystack currency</button>
                                    @if($psMismatch && $psSupported)
                                        <button type="submit" name="currency" value="{{ $psSupported[0] }}" formaction="{{ url('/payments/gateways/paystack/currency-apply') }}" formmethod="POST" class="pg-btn"><i data-lucide="arrow-right-left"></i>Switch to {{ $psSupported[0] }}</button>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Setup guide</h3><p>Step-by-step: where to find each value.</p></div>
                            <div class="pg-row-body">
                                <details class="pg-guide">
                                        <summary><i data-lucide="book-open"></i><span>Where to get these values</span><i data-lucide="chevron-down" class="pg-guide-chev"></i></summary>
                                        <div class="pg-guide-body">
                                            <div class="mt-3 space-y-4 text-xs text-slate-600 dark:text-zinc-400">
                                                <ol class="list-decimal pl-5 space-y-3">
                                                    <li>
                                                        <div class="font-semibold text-slate-800 dark:text-zinc-200">Open the Paystack Dashboard</div>
                                                        <div>
                                                            Go to
                                                            <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://dashboard.paystack.com/#/settings/developers" target="_blank" rel="noopener">dashboard.paystack.com</a>
                                                            and sign in. Use
                                                            <b>Test mode</b>
                                                            (toggle at the top of the page) while you test, then switch it off when you go live.
                                                        </div>
                                                    </li>
                                                    <li>
                                                        <div class="font-semibold text-slate-800 dark:text-zinc-200">Copy the Secret Key and Public Key</div>
                                                        <div>
                                                            Open
                                                            <b>Settings &rarr; API Keys &amp; Webhooks</b>. Copy
                                                            <b>Secret Key</b>
                                                            (starts with
                                                            <span class="font-mono">sk_test_</span>
                                                            in test mode or
                                                            <span class="font-mono">sk_live_</span>
                                                            in live mode) and
                                                            <b>Public Key</b>
                                                            (<span class="font-mono">pk_test_</span>
                                                            /
                                                            <span class="font-mono">pk_live_</span>) and paste them into the
                                                            <b>Secret Key</b>
                                                            and
                                                            <b>Public Key</b>
                                                            fields above.
                                                        </div>
                                                    </li>
                                                    <li>
                                                        <div class="font-semibold text-slate-800 dark:text-zinc-200">Add the Webhook URL</div>
                                                        <div>
                                                            Still on
                                                            <b>Settings &rarr; API Keys &amp; Webhooks</b>, click
                                                            <b>Add Webhook URL</b>
                                                            and paste:
                                                            <ul class="list-disc pl-5 mt-1 space-y-1">
                                                                <li><b>Webhook URL:</b> <span class="font-mono text-indigo-600 dark:text-indigo-400">{{ url('api/webhooks/paystack') }}</span></li>
                                                                <li>Paystack signs every request with the HMAC-SHA512 of the payload using your <b>Secret Key</b>, so there is no separate webhook secret to copy.</li>
                                                            </ul>
                                                        </div>
                                                    </li>
                                                    <li>
                                                        <div class="font-semibold text-slate-800 dark:text-zinc-200">Test mode vs Live mode</div>
                                                        <div>
                                                            When you switch the Paystack Dashboard between Test / Live modes you get
                                                            <b>completely different</b>
                                                            keys. Always paste the matching pair into this panel, otherwise payments fail with an invalid key error.
                                                        </div>
                                                    </li>
                                                </ol>
                                                <div class="text-[11px] pt-2 border-t border-slate-200 dark:border-zinc-800">
                                                    Docs:
                                                    <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://paystack.com/docs/payments/accept-payments/" target="_blank" rel="noopener">paystack.com/docs/accept-payments</a>
                                                    ·
                                                    <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://paystack.com/docs/payments/webhooks/" target="_blank" rel="noopener">paystack.com/docs/webhooks</a>
                                                </div>
                                            </div>
                                        </div>
                                    </details>
                            </div>
                        </div>
                    </div>

                    <div class="pg-foot">
                        <span>Changes apply right after saving.</span>
                        <button type="submit" class="pg-btn"><i data-lucide="save"></i>Save Paystack</button>
                    </div>
                </form>

<form x-show="tab === 'google_play'" x-cloak method="POST" action="/payments/gateways/env" class="pg-panel">
                    @csrf
                    <input type="hidden" name="provider" value="google_play">
                    <div class="pg-panel-head">
                        <span class="pg-logo pg-logo-lg"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.6 3.2 13.4 12l-8.8 8.8c-.4-.2-.6-.6-.6-1.1V4.3c0-.5.2-.9.6-1.1Z" fill="#00d26a"/><path d="m16.4 9-3 3 3 3 3.4-1.9c1-.6 1-1.6 0-2.2Z" fill="#ffc107"/><path d="M4.6 3.2c.3-.2.8-.2 1.2 0L16.4 9l-3 3Z" fill="#00b0ff"/><path d="M4.6 20.8 13.4 12l3 3-10.6 5.8c-.4.2-.9.2-1.2 0Z" fill="#ff3d57"/></svg></span>
                        <div class="pg-panel-title">
                            <div class="pg-title-line"><h2>Google Play Billing</h2>@if(($gwState['google_play'] ?? 'off') === 'live')<span class="pg-state pg-state-pill is-live"><i></i>Active</span>@elseif(($gwState['google_play'] ?? 'off') === 'setup')<span class="pg-state pg-state-pill is-setup"><i></i>Needs setup</span>@else<span class="pg-state pg-state-pill"><i></i>Disabled</span>@endif</div>
                            <p>In-app purchases inside the Android app.</p>
                        </div>
                        <label class="pg-switch" title="Enable Google Play Billing">
                            <input type="checkbox" name="enabled" value="1" @checked(!empty($gwCfg['google_play']['enabled']))>
                            <span class="pg-switch-track"><span></span></span>
                            <span class="pg-switch-label">Enabled</span>
                        </label>
                    </div>
                    
@if(($gwState['google_play'] ?? 'off') === 'setup')
                        <div class="pg-alert"><i data-lucide="triangle-alert"></i><div><b>Missing required keys</b><span>{{ implode(', ', array_map(fn ($f) => strtoupper($f), $gwMissing['google_play'] ?? [])) }}</span></div></div>
                    @endif
                                        <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Availability</h3><p>Choose where customers can pay with Google Play Billing.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-chips">
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="android" @checked(in_array('android', (array) ($gwCfg['google_play']['platforms'] ?? []), true))>
                                    <span><i data-lucide="smartphone"></i>Android app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                </div>
                            <p class="pg-note"><i data-lucide="info"></i><span>Google Play Billing only works inside the Android app.</span></p>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Credentials</h3><p>Saved to your server environment. Leave a secret empty to keep the current value.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-fields grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Package Name</label>
                            <input type="text" name="google_play_package_name" value="{{ $gwVal('google_play_package_name') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="com.example.app">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Service Account JSON (or base64)</label>
                            <textarea name="google_play_service_account_json_base64" rows="4" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="Paste JSON or base64 here"></textarea>
                                                        <div class="mt-1 text-[11px] text-slate-500 dark:text-zinc-500">Leave empty to keep the current value.</div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Refund notifications URL (Real-time developer notifications)</label>
                            <input type="text" readonly onclick="this.select()" value="{{ $googlePlayNotifyUrl }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 font-mono">
                            @if($storeWebhookToken === '')
                                <div class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">No webhook token yet — saving the Google Play panel generates one. Requests without the token are rejected.</div>
                            @endif
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-zinc-500">Optional but recommended: when a Google Play purchase is refunded or charged back, the coins are taken back and the VIP plan is removed automatically. Google Cloud &rarr; Pub/Sub: create a topic and a <b>Push</b> subscription to this URL; give <span class="font-mono">{{ $gpServiceEmailLabel }}</span> the Pub/Sub Publisher role on the topic; Play Console &rarr; Monetization setup &rarr; Real-time developer notifications: enter the topic and tick <b>voided purchases</b>. Keep this URL secret.</div>
                        </div>
                        
                                </div>
                            </div>
                        </div>
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Verification endpoint</h3><p>Used by the Android app to verify purchases. Already set in the app.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-copy" x-data="{ done: false }">
                                    <code>{{ url('api/v1/payments/google-play/verify') }}</code>
                                    <button type="button" @click="navigator.clipboard && navigator.clipboard.writeText('{{ str_replace('/', '\/', url('/api/v1/payments/google-play/verify')) }}'); done = true; setTimeout(() => done = false, 1500)">
                                        <i data-lucide="copy" x-show="!done"></i><i data-lucide="check" x-show="done" x-cloak></i><span x-text="done ? 'Copied' : 'Copy'">Copy</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Setup guide</h3><p>Step-by-step: where to find each value.</p></div>
                            <div class="pg-row-body">
                                <details class="pg-guide">
                                    <summary><i data-lucide="book-open"></i><span>Where to get these values</span><i data-lucide="chevron-down" class="pg-guide-chev"></i></summary>
                                    <div class="pg-guide-body">
                                <div class="mt-3 space-y-4 text-xs text-slate-600 dark:text-zinc-400">
                                    <ol class="list-decimal pl-5 space-y-3">
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Step 1 — Package Name (applicationId)</div>
                                            <div>
                                                In your Flutter project open <span class="font-mono">android/app/build.gradle.kts</span> (or <span class="font-mono">build.gradle</span>) and copy the value of <span class="font-mono">applicationId</span> (for example: <span class="font-mono">com.dramereel.app</span>).
                                                Paste it into the <b>Package Name</b> field above.
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Step 2 — Create a Google Cloud project and enable the Android Publisher API</div>
                                            <div>
                                                Go to
                                                <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://console.cloud.google.com/projectselector2/androidpublisher/" target="_blank" rel="noopener">Google Cloud Console → Android Publisher API</a>
                                                , select or create your project, then click <b>Enable</b>.
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Step 3 — Create a Service Account and generate a JSON key</div>
                                            <div>
                                                In Google Cloud Console open <b>IAM &amp; Admin → Service Accounts</b>:
                                                <ul class="list-disc pl-5 mt-1 space-y-1">
                                                    <li>Click <b>Create Service Account</b> and enter any name (example: <span class="font-mono">dramereel-purchases-verifier</span>).</li>
                                                    <li>On the <b>Grant this service account access to project</b> step, assign the role <b>Pub/Sub Publisher</b> <i>(minimum permissions for this panel: <b>Android Device Producer Viewer</b> or higher — you will also link it inside Google Play Console in the next step).</i></li>
                                                    <li>After creating the service account, open the <b>Keys</b> tab, click <b>Add Key → Create new key → JSON → Create</b>. Your browser will download a <span class="font-mono">.json</span> key file.</li>
                                                    <li>Open the downloaded JSON file in any editor, copy the <b>full JSON content</b>, and paste it into the <b>Service Account JSON</b> field above. (You can also paste the base64 of the JSON if you prefer.)</li>
                                                </ul>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Step 4 — Link the service account in Google Play Console</div>
                                            <div>
                                                Open Google Play Console → <b>Users and Permissions</b> and invite the <b>service account email address</b> (it looks like <span class="font-mono">x•••@•••.com</span>).
                                                Assign at least the permissions: <b>View app information</b> and <b>Manage orders and subscriptions</b> (or the <b>View financial data</b> / <b>Order management</b> permissions).
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Step 5 — Create In-App products in Play Console and match them in your Admin panel</div>
                                            <div>
                                                In Google Play Console → <b>Monetize → Products</b> create each coin package and each VIP plan as a <b>One-time product</b> (managed product). On Android a VIP plan is a one-time purchase: buying it again extends the VIP period. Do <b>not</b> create VIP plans as subscriptions on Google Play.
                                                The <b>Product ID</b> you type in Play Console <b>MUST exactly match</b> the <span class="font-mono">code</span> value stored in your coin / membership packages tables in this Admin panel.
                                            </div>
                                        </li>
                                        <li>
                                            <div class="font-semibold text-slate-800 dark:text-zinc-200">Step 6 — Real-Time Developer Notifications (optional but recommended)</div>
                                            <div>
                                                If you want instant cancellation / refund webhooks from Google, enable Real-Time Developer Notifications (Pub/Sub) in Google Play Console → Monetize → Monetization setup and publish a subscriber in Google Cloud that forwards to:
                                                <div class="font-mono text-indigo-600 dark:text-indigo-400 break-all mt-1">{{ url('api/webhooks/google_play') }}</div>
                                            </div>
                                        </li>
                                    </ol>
                                    <div class="text-[11px] pt-2 border-t border-slate-200 dark:border-zinc-800">
                                        Docs:
                                        <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://developers.google.com/android-publisher/getting_started" target="_blank" rel="noopener">android-publisher/getting_started</a>
                                        ·
                                        <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://docs.flutter.dev/packages-and-plugins/in-app-purchases" target="_blank" rel="noopener">flutter.dev/in-app-purchases</a>
                                    </div>
                                </div>
                            
                                    </div>
                                </details>
                            </div>
                        </div>
                    </div>

                    <div class="pg-foot">
                        <span>Changes apply right after saving.</span>
                        <button type="submit" class="pg-btn"><i data-lucide="save"></i>Save Google Play Billing</button>
                    </div>
                </form>

<form x-show="tab === 'app_store'" x-cloak method="POST" action="/payments/gateways/env" class="pg-panel">
                    @csrf
                    <input type="hidden" name="provider" value="app_store">
                    <div class="pg-panel-head">
                        <span class="pg-logo pg-logo-lg pg-logo-dark"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M16.4 12.6c0-2.4 2-3.5 2-3.6-1.1-1.6-2.8-1.8-3.4-1.8-1.4-.2-2.8.8-3.5.8-.7 0-1.8-.8-3-.8-1.5 0-3 .9-3.8 2.3-1.6 2.8-.4 7 1.2 9.3.8 1.1 1.7 2.4 2.9 2.3 1.2 0 1.6-.7 3-.7s1.8.7 3 .7c1.3 0 2.1-1.1 2.8-2.3.9-1.3 1.3-2.6 1.3-2.6s-2.5-1-2.5-3.6ZM14.1 5.6c.6-.8 1.1-1.9 1-3-.9 0-2.1.6-2.7 1.4-.6.7-1.1 1.8-1 2.9 1 .1 2.1-.5 2.7-1.3Z"/></svg></span>
                        <div class="pg-panel-title">
                            <div class="pg-title-line"><h2>Apple In-App Purchase</h2>@if(($gwState['app_store'] ?? 'off') === 'live')<span class="pg-state pg-state-pill is-live"><i></i>Active</span>@elseif(($gwState['app_store'] ?? 'off') === 'setup')<span class="pg-state pg-state-pill is-setup"><i></i>Needs setup</span>@else<span class="pg-state pg-state-pill"><i></i>Disabled</span>@endif</div>
                            <p>In-app purchases inside the iOS app.</p>
                        </div>
                        <label class="pg-switch" title="Enable Apple In-App Purchase">
                            <input type="checkbox" name="enabled" value="1" @checked(!empty($gwCfg['app_store']['enabled']))>
                            <span class="pg-switch-track"><span></span></span>
                            <span class="pg-switch-label">Enabled</span>
                        </label>
                    </div>

                    
@if(($gwState['app_store'] ?? 'off') === 'setup')
                        <div class="pg-alert"><i data-lucide="triangle-alert"></i><div><b>Missing required keys</b><span>{{ implode(', ', array_map(fn ($f) => strtoupper($f), $gwMissing['app_store'] ?? [])) }}</span></div></div>
                    @endif
                                        <div class="pg-rows">
                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Availability</h3><p>Choose where customers can pay with Apple In-App Purchase.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-chips">
                                <label class="pg-chip">
                                    <input type="checkbox" name="platforms[]" value="ios" @checked(in_array('ios', (array) ($gwCfg['app_store']['platforms'] ?? []), true))>
                                    <span><i data-lucide="apple"></i>iOS app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span>
                                </label>
                                </div>
                            <p class="pg-note"><i data-lucide="info"></i><span>Apple In-App Purchase only works inside the iOS app.</span></p>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Credentials</h3><p>Saved to your server environment. Leave a secret empty to keep the current value.</p></div>
                            <div class="pg-row-body">
                                <div class="pg-fields grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">App-Specific Shared Secret</label>
                            <div x-data="{ show: false }" class="relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="app_store_shared_secret" value="{{ $gwVal('app_store_shared_secret') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50 pr-10" placeholder="{{ $gwSecret('app_store_shared_secret') ? 'Configured (hidden)' : 'Not configured' }}" autocomplete="off">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200" title="Show / hide value" aria-label="Show or hide value">
                                    <i data-lucide="eye" x-show="!show"></i>
                                    <i data-lucide="eye-off" x-show="show" x-cloak></i>
                                </button>
                            </div>
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-zinc-500">Required for auto-renewable subscriptions (VIP). Leave empty if you only use consumable coins.</div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">iOS Bundle ID (required)</label>
                            <input type="text" name="app_store_bundle_id" value="{{ $gwVal('app_store_bundle_id') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="com.yourcompany.dramereel">
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-zinc-500">Must match the Bundle Identifier of your iOS app. Receipts from any other app are rejected, so App Store purchases are refused until this is set.</div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">App Store Server Notifications URL (Version 2)</label>
                            <input type="text" readonly onclick="this.select()" value="{{ url('api/webhooks/store/app-store') }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-xs text-slate-900 dark:text-zinc-100 font-mono">
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-zinc-500">Recommended: App Store Connect &rarr; your app &rarr; App Information &rarr; App Store Server Notifications &rarr; Production Server URL (and Sandbox) &rarr; paste this URL and choose <b>Version 2</b>. Refunds take back coins / remove VIP, and auto-renewed VIP plans are extended automatically. Requires the iOS Bundle ID above.</div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Receipt Verification Endpoint (Mobile App)</label>
                            <div class="flex items-center gap-2">
                                <div id="appstore-verify-url" class="flex-1 font-mono text-xs break-all px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-slate-700 dark:text-zinc-300">{{ url('api/v1/payments/app-store/verify') }}</div>
                                <button type="button" onclick="(function(){const t=document.getElementById('appstore-verify-url').innerText;if(!t)return;navigator.clipboard&&navigator.clipboard.writeText(t);})()" class="shrink-0 px-3 py-2.5 text-xs font-bold rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-900/60">Copy</button>
                            </div>
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-zinc-500">Already pre-configured inside the Flutter app.</div>
                        </div>
                        
                                </div>
                            </div>
                        </div>

                        <div class="pg-row">
                            <div class="pg-row-label"><h3>Setup guide</h3><p>Step-by-step: where to find each value.</p></div>
                            <div class="pg-row-body">
                                <details class="pg-guide">
                                    <summary><i data-lucide="book-open"></i><span>Where to get these values</span><i data-lucide="chevron-down" class="pg-guide-chev"></i></summary>
                                    <div class="pg-guide-body">
                                <div class="mt-3 space-y-3 text-xs text-slate-600 dark:text-zinc-400">
                                    <div>
                                        <div class="font-semibold text-slate-800 dark:text-zinc-200">Step 1 — In-App Purchases in App Store Connect</div>
                                        <div>For each coin package and each VIP membership, create a matching In-App Purchase with exactly the same <span class="font-mono">code</span> used in your packages table. Use <b>Consumable</b> for coins and <b>Auto-Renewable Subscription</b> (or Non-Consumable) for VIP.</div>
                                    </div>
                                    <div>
                                        <div class="font-semibold text-slate-800 dark:text-zinc-200">Step 2 — App-Specific Shared Secret</div>
                                        <div>App Store Connect → My Apps → your app → <b>Subscriptions</b> → <b>App-Specific Shared Secret</b> → copy the secret and paste it above.</div>
                                    </div>
                                    <div>
                                        <div class="font-semibold text-slate-800 dark:text-zinc-200">Step 3 — Test with Sandbox Tester</div>
                                        <div>App Store Connect → Users and Access → Sandbox Testers → create test emails → install a dev build → buy with the tester account to verify coins/VIP are added.</div>
                                    </div>
                                    <div class="text-[11px]">
                                        Docs: <a class="text-indigo-600 dark:text-indigo-400 font-semibold" href="https://developer.apple.com/documentation/appstorereceipts/verifyreceipt" target="_blank" rel="noopener">developer.apple.com/verifyreceipt</a>
                                    </div>
                                </div>
                            
                                    </div>
                                </details>
                            </div>
                        </div>
                    </div>

                    <div class="pg-foot">
                        <span>Changes apply right after saving.</span>
                        <button type="submit" class="pg-btn"><i data-lucide="save"></i>Save Apple In-App Purchase</button>
                    </div>
                </form>

<form action="/payments/gateways/env" method="POST" class="pg-panel pg-panel-sm">
                    @csrf
                    <input type="hidden" name="provider" value="deep_link">
                    <div class="pg-row pg-row-solo">
                        <div class="pg-row-label">
                            <h3>App deep link scheme <code class="pg-tag">{{ $deepLinkScheme }}://</code></h3>
                            <p>Web checkout return links open the app with this scheme. Change it only if you changed the URL scheme in AndroidManifest.xml / Info.plist.</p>
                        </div>
                        <div class="pg-row-body pg-inline">
                            <input type="text" name="deep_link_scheme" value="{{ $deepLinkScheme }}" class="pg-input font-mono" placeholder="dramereel">
                            <button type="submit" class="pg-btn pg-btn-ghost">Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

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
    </style>
@endsection
