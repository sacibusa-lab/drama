@extends('layouts.admin')
@section('title', 'Payment Gateways - ' . $appName)
@section('content')
<style>@include('layouts.partials.pg-style')</style>
@php
    $providers = [
        'paystack' => ['name' => 'Paystack', 'desc' => 'Cards, bank transfer, USSD and mobile money via Paystack.', 'img' => asset('img/payments/paystack.svg')],
        'stripe' => ['name' => 'Stripe', 'desc' => 'Cards, Apple Pay and Google Pay on the web checkout.', 'img' => asset('img/payments/stripe.png')],
        'paypal' => ['name' => 'PayPal', 'desc' => 'PayPal checkout for web and the mobile apps.', 'img' => asset('img/payments/paypal.png')],
        'flutterwave' => ['name' => 'Flutterwave', 'desc' => 'Cards, mobile money and bank payments in Africa.', 'img' => asset('img/payments/flutterwave.png')],
        'razorpay' => ['name' => 'Razorpay', 'desc' => 'Cards, UPI, netbanking and wallets in India.', 'img' => asset('img/payments/razorpay.png')],
        'google_play' => ['name' => 'Google Play Billing', 'desc' => 'In-app purchases for Android subscriptions and coin packs.', 'img' => null],
        'app_store' => ['name' => 'Apple In-App Purchase', 'desc' => 'In-app purchases for iOS subscriptions and coin packs.', 'img' => null],
    ];
@endphp
<div class="pg" x-data="{ tab: 'paystack', go(t) { this.tab = t; } }">
    <div class="pg-head">
        <div><div class="text-[11px] text-slate-400 font-medium mb-1">Home / Payment Gateways</div><h1>Payment Gateways</h1><p>Choose where customers can pay for coins and VIP, and save each provider's credentials.</p></div>
        <div class="pg-kpis">
            <div class="pg-kpi"><span>Web checkout</span><b>{{ collect(['paystack','stripe','paypal','flutterwave','razorpay'])->filter(fn ($k) => !empty($gateways[$k]['enabled']))->count() }} active</b></div>
            <div class="pg-kpi"><span>In-app stores</span><b>{{ collect(['google_play','app_store'])->filter(fn ($k) => !empty($gateways[$k]['enabled']))->count() }} active</b></div>
        </div>
    </div>
    <div class="pg-layout">
        <nav class="pg-nav" aria-label="Gateways">
            <div class="pg-nav-group">Web checkout</div>
            @foreach(['paystack','stripe','paypal','flutterwave','razorpay'] as $key)
            @php $g = $gateways[$key] ?? []; $enabled = !empty($g['enabled']); $ready = ($key === 'paystack') ? ($enabled && !empty($g['paystack_secret_key'])) : $enabled; @endphp
            <button type="button" class="pg-nav-item" :class="tab === '{{ $key }}' && 'is-active'" @click="go('{{ $key }}')">
                <span class="pg-logo pg-logo-sm"><img src="{{ $providers[$key]['img'] }}" alt=""></span>
                <span class="pg-nav-text"><b>{{ $providers[$key]['name'] }}</b><span class="pg-state {{ $ready ? 'is-live' : 'is-setup' }}"><i></i>{{ $ready ? 'Active' : 'Needs setup' }}</span></span>
                <span class="pg-nav-plat">
                    <i data-lucide="globe" title="Web" class="{{ in_array('web', $g['platforms'] ?? [], true) ? 'is-on' : '' }}"></i>
                    <i data-lucide="smartphone" title="Android app" class="{{ in_array('android', $g['platforms'] ?? [], true) ? 'is-on' : '' }}"></i>
                    <i data-lucide="apple" title="iOS app" class="{{ in_array('ios', $g['platforms'] ?? [], true) ? 'is-on' : '' }}"></i>
                </span>
            </button>
            @endforeach
            <div class="pg-nav-group">In-app stores</div>
            @foreach(['google_play','app_store'] as $key)
            @php $g = $gateways[$key] ?? []; $enabled = !empty($g['enabled']); @endphp
            <button type="button" class="pg-nav-item" :class="tab === '{{ $key }}' && 'is-active'" @click="go('{{ $key }}')">
                <span class="pg-logo pg-logo-sm">
                    @if($key === 'google_play')
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.6 3.2 13.4 12l-8.8 8.8c-.4-.2-.6-.6-.6-1.1V4.3c0-.5.2-.9.6-1.1Z" fill="#00d26a"/><path d="m16.4 9-3 3 3 3 3.4-1.9c1-.6 1-1.6 0-2.2Z" fill="#ffc107"/><path d="M4.6 3.2c.3-.2.8-.2 1.2 0L16.4 9l-3 3Z" fill="#00b0ff"/><path d="M4.6 20.8 13.4 12l3 3-10.6 5.8c-.4.2-.9.2-1.2 0Z" fill="#ff3d57"/></svg>
                    @else
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M16.4 12.6c0-2.4 2-3.5 2-3.6-1.1-1.6-2.8-1.8-3.4-1.8-1.4-.2-2.8.8-3.5.8-.7 0-1.8-.8-3-.8-1.5 0-3 .9-3.8 2.3-1.6 2.8-.4 7 1.2 9.3.8 1.1 1.7 2.4 2.9 2.3 1.2 0 1.6-.7 3-.7s1.8.7 3 .7c1.3 0 2.1-1.1 2.8-2.3.9-1.3 1.3-2.6 1.3-2.6s-2.5-1-2.5-3.6ZM14.1 5.6c.6-.8 1.1-1.9 1-3-.9 0-2.1.6-2.7 1.4-.6.7-1.1 1.8-1 2.9 1 .1 2.1-.5 2.7-1.3Z"/></svg>
                    @endif
                </span>
                <span class="pg-nav-text"><b>{{ $providers[$key]['name'] }}</b><span class="pg-state {{ $ready ? 'is-live' : 'is-setup' }}"><i></i>{{ $ready ? 'Active' : 'Needs setup' }}</span></span>
                <span class="pg-nav-plat"><i data-lucide="{{ $key === 'google_play' ? 'smartphone' : 'apple' }}" class="is-on"></i></span>
            </button>
            @endforeach
        </nav>

        <div class="pg-main">
            @php
                $standard = [
                    'paystack' => ['desc' => $providers['paystack']['desc'], 'fields' => [
                        ['label' => 'Secret Key', 'name' => 'paystack_secret_key'],
                        ['label' => 'Public Key', 'name' => 'paystack_public_key'],
                    ], 'webhook' => url('/api/webhooks/paystack')],
                    'stripe' => ['desc' => $providers['stripe']['desc'], 'fields' => [
                        ['label' => 'Secret Key', 'name' => 'stripe_secret_key'],
                        ['label' => 'Webhook Secret', 'name' => 'stripe_webhook_secret'],
                    ], 'webhook' => url('/api/webhooks/stripe')],
                    'paypal' => ['desc' => $providers['paypal']['desc'], 'fields' => [
                        ['label' => 'Webhook ID', 'name' => 'paypal_webhook_id'],
                        ['label' => 'Client ID', 'name' => 'paypal_client_id'],
                        ['label' => 'Client Secret', 'name' => 'paypal_client_secret'],
                    ], 'webhook' => url('/api/webhooks/paypal'), 'mode' => true],
                    'flutterwave' => ['desc' => $providers['flutterwave']['desc'], 'fields' => [
                        ['label' => 'Secret Key', 'name' => 'flutterwave_secret_key'],
                        ['label' => 'Webhook Hash', 'name' => 'flutterwave_webhook_hash'],
                    ], 'webhook' => url('/api/webhooks/flutterwave')],
                    'razorpay' => ['desc' => $providers['razorpay']['desc'], 'fields' => [
                        ['label' => 'Key ID', 'name' => 'razorpay_key_id'],
                        ['label' => 'Key Secret', 'name' => 'razorpay_key_secret'],
                        ['label' => 'Webhook Secret', 'name' => 'razorpay_webhook_secret'],
                    ], 'webhook' => url('/api/webhooks/razorpay')],
                ];
            @endphp
            @foreach($standard as $key => $meta)
            @php $g = $gateways[$key] ?? []; $enabled = !empty($g['enabled']); $ready = ($key === 'paystack') ? ($enabled && !empty($g['paystack_secret_key'])) : $enabled; $name = $providers[$key]['name']; @endphp
            <form x-show="tab === '{{ $key }}'" x-cloak method="POST" action="{{ url('/payments/gateways/env') }}" class="pg-panel">@csrf
                <input type="hidden" name="provider" value="{{ $key }}">
                <div class="pg-panel-head">
                    <span class="pg-logo pg-logo-lg"><img src="{{ $providers[$key]['img'] }}" alt=""></span>
                    <div class="pg-panel-title"><div class="pg-title-line"><h2>{{ $name }}</h2><span class="pg-state pg-state-pill {{ $ready ? 'is-live' : 'is-setup' }}"><i></i>{{ $ready ? 'Active' : 'Needs setup' }}</span></div><p>{{ $meta['desc'] }}</p></div>
                    <label class="pg-switch" title="Enable {{ $name }}"><input type="checkbox" name="enabled" value="1" {{ $enabled ? 'checked' : '' }}><span class="pg-switch-track"><span></span></span><span class="pg-switch-label">Enabled</span></label>
                </div>
                <div class="pg-rows">
                    <div class="pg-row"><div class="pg-row-label"><h3>Availability</h3><p>Choose where customers can pay with {{ $name }}.</p></div><div class="pg-row-body"><div class="pg-chips">
                        @foreach(['web' => ['globe', 'Web'], 'android' => ['smartphone', 'Android app'], 'ios' => ['apple', 'iOS app']] as $plat => [$icon, $plabel])
                        <label class="pg-chip"><input type="checkbox" name="platforms[]" value="{{ $plat }}" {{ in_array($plat, $g['platforms'] ?? [], true) ? 'checked' : '' }}><span><i data-lucide="{{ $icon }}"></i>{{ $plabel }}<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span></label>
                        @endforeach
                    </div><p class="pg-note"><i data-lucide="info"></i><span>Inside the iOS app Apple only accepts In-App Purchase for coins and VIP, so turning on iOS for this gateway can get the app rejected. Google Play applies a similar rule on Android in most countries.</span></p></div></div>
                    @if(!empty($meta['mode']))
                    <div class="pg-row"><div class="pg-row-label"><h3>Mode</h3><p>Use sandbox for testing or live for real payments.</p></div><div class="pg-row-body"><select name="paypal_mode" class="w-full max-w-xs px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="sandbox" @selected(($g['paypal_mode'] ?? 'live') === 'sandbox')>Sandbox</option><option value="live" @selected(($g['paypal_mode'] ?? 'live') === 'live')>Live</option></select></div></div>
                    @endif
                    <div class="pg-row"><div class="pg-row-label"><h3>Credentials</h3><p>Saved to your server environment.</p></div><div class="pg-row-body"><div class="pg-fields grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($meta['fields'] as $field)
                        <div><label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">{{ $field['label'] }}</label><input type="text" name="{{ $field['name'] }}" value="{{ $g[$field['name']] ?? '' }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm"></div>
                        @endforeach
                    </div></div></div>
                    @if($key === 'paystack')
                    <div class="pg-row"><div class="pg-row-label"><h3>Callback &amp; verification</h3><p>Paystack returns customers to this website after payment, then the order is verified with Paystack before coins or VIP are credited.</p></div><div class="pg-row-body"><div class="pg-note" style="margin:0;"><i data-lucide="info"></i><span>Add the webhook endpoint below in Paystack Dashboard → Settings → API Keys &amp; Webhooks, then enable the <code>charge.success</code> event. Amounts are sent in the smallest currency unit (e.g. kobo/cents).</span></div></div></div>
                    @endif
                    <div class="pg-row"><div class="pg-row-label"><h3>Webhook endpoint</h3><p>Add this URL in the provider dashboard so payments are confirmed automatically.</p></div><div class="pg-row-body"><div class="pg-copy" x-data="{ done: false }"><code>{{ $meta['webhook'] }}</code><button type="button" @click="navigator.clipboard && navigator.clipboard.writeText('{{ $meta['webhook'] }}'); done = true; setTimeout(() => done = false, 1500)"><i data-lucide="copy" x-show="!done"></i><i data-lucide="check" x-show="done" x-cloak></i><span x-text="done ? 'Copied' : 'Copy'">Copy</span></button></div></div></div>
                </div>
                <div class="pg-foot"><span>Changes apply right after saving.</span><button type="submit" class="pg-btn"><i data-lucide="save"></i>Save {{ $name }}</button></div>
            </form>
            @endforeach

            @php $g = $gateways['google_play'] ?? []; $enabled = !empty($g['enabled']); @endphp
            <form x-show="tab === 'google_play'" x-cloak method="POST" action="{{ url('/payments/gateways/env') }}" class="pg-panel">@csrf
                <input type="hidden" name="provider" value="google_play">
                <div class="pg-panel-head">
                    <span class="pg-logo pg-logo-lg"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.6 3.2 13.4 12l-8.8 8.8c-.4-.2-.6-.6-.6-1.1V4.3c0-.5.2-.9.6-1.1Z" fill="#00d26a"/><path d="m16.4 9-3 3 3 3 3.4-1.9c1-.6 1-1.6 0-2.2Z" fill="#ffc107"/><path d="M4.6 3.2c.3-.2.8-.2 1.2 0L16.4 9l-3 3Z" fill="#00b0ff"/><path d="M4.6 20.8 13.4 12l3 3-10.6 5.8c-.4.2-.9.2-1.2 0Z" fill="#ff3d57"/></svg></span>
                    <div class="pg-panel-title"><div class="pg-title-line"><h2>Google Play Billing</h2><span class="pg-state pg-state-pill {{ $enabled ? 'is-live' : 'is-setup' }}"><i></i>{{ $enabled ? 'Active' : 'Needs setup' }}</span></div><p>In-app purchases for Android subscriptions and coin packs.</p></div>
                    <label class="pg-switch" title="Enable Google Play Billing"><input type="checkbox" name="enabled" value="1" {{ $enabled ? 'checked' : '' }}><span class="pg-switch-track"><span></span></span><span class="pg-switch-label">Enabled</span></label>
                </div>
                <div class="pg-rows">
                    <div class="pg-row"><div class="pg-row-label"><h3>Availability</h3><p>Google Play Billing is available on Android only.</p></div><div class="pg-row-body"><div class="pg-chips"><label class="pg-chip"><input type="checkbox" name="platforms[]" value="android" {{ in_array('android', $g['platforms'] ?? ['android'], true) ? 'checked' : '' }}><span><i data-lucide="smartphone"></i>Android app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span></label></div></div></div>
                    <div class="pg-row"><div class="pg-row-label"><h3>Credentials</h3><p>Google Play Console service account credentials.</p></div><div class="pg-row-body"><div class="pg-fields grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div><label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Package Name</label><input type="text" name="google_play_package_name" value="{{ $g['google_play_package_name'] ?? '' }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm"></div>
                        <div class="md:col-span-2"><label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Service Account JSON (or base64)</label><textarea name="google_play_service_account_json_base64" rows="4" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm font-mono">{{ $g['google_play_service_account_json_base64'] ?? '' }}</textarea></div>
                    </div></div></div>
                    <div class="pg-row"><div class="pg-row-label"><h3>Refund notifications URL (Real-time developer notifications)</h3></div><div class="pg-row-body"><div class="pg-copy"><code>{{ url('/api/webhooks/google_play') }}</code></div></div></div>
                </div>
                <div class="pg-foot"><span>Changes apply right after saving.</span><button type="submit" class="pg-btn"><i data-lucide="save"></i>Save Google Play Billing</button></div>
            </form>

            @php $g = $gateways['app_store'] ?? []; $enabled = !empty($g['enabled']); @endphp
            <form x-show="tab === 'app_store'" x-cloak method="POST" action="{{ url('/payments/gateways/env') }}" class="pg-panel">@csrf
                <input type="hidden" name="provider" value="app_store">
                <div class="pg-panel-head">
                    <span class="pg-logo pg-logo-lg pg-logo-dark"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M16.4 12.6c0-2.4 2-3.5 2-3.6-1.1-1.6-2.8-1.8-3.4-1.8-1.4-.2-2.8.8-3.5.8-.7 0-1.8-.8-3-.8-1.5 0-3 .9-3.8 2.3-1.6 2.8-.4 7 1.2 9.3.8 1.1 1.7 2.4 2.9 2.3 1.2 0 1.6-.7 3-.7s1.8.7 3 .7c1.3 0 2.1-1.1 2.8-2.3.9-1.3 1.3-2.6 1.3-2.6s-2.5-1-2.5-3.6ZM14.1 5.6c.6-.8 1.1-1.9 1-3-.9 0-2.1.6-2.7 1.4-.6.7-1.1 1.8-1 2.9 1 .1 2.1-.5 2.7-1.3Z"/></svg></span>
                    <div class="pg-panel-title"><div class="pg-title-line"><h2>Apple In-App Purchase</h2><span class="pg-state pg-state-pill {{ $enabled ? 'is-live' : 'is-setup' }}"><i></i>{{ $enabled ? 'Active' : 'Needs setup' }}</span></div><p>In-app purchases for iOS subscriptions and coin packs.</p></div>
                    <label class="pg-switch" title="Enable Apple In-App Purchase"><input type="checkbox" name="enabled" value="1" {{ $enabled ? 'checked' : '' }}><span class="pg-switch-track"><span></span></span><span class="pg-switch-label">Enabled</span></label>
                </div>
                <div class="pg-rows">
                    <div class="pg-row"><div class="pg-row-label"><h3>Availability</h3><p>Apple In-App Purchase is available on iOS only.</p></div><div class="pg-row-body"><div class="pg-chips"><label class="pg-chip"><input type="checkbox" name="platforms[]" value="ios" {{ in_array('ios', $g['platforms'] ?? ['ios'], true) ? 'checked' : '' }}><span><i data-lucide="apple"></i>iOS app<svg class="pg-chip-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6.5 12.5 3.5 3.5 7.5-8"/></svg></span></label></div></div></div>
                    <div class="pg-row"><div class="pg-row-label"><h3>Credentials</h3><p>From App Store Connect → App Information.</p></div><div class="pg-row-body"><div class="pg-fields grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div><label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">App-Specific Shared Secret</label><input type="text" name="app_store_shared_secret" value="{{ $g['app_store_shared_secret'] ?? '' }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm"></div>
                        <div><label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">iOS Bundle ID (required)</label><input type="text" name="app_store_bundle_id" value="{{ $g['app_store_bundle_id'] ?? '' }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm"></div>
                    </div></div></div>
                    <div class="pg-row"><div class="pg-row-label"><h3>App Store Server Notifications URL (Version 2)</h3></div><div class="pg-row-body"><div class="pg-copy"><code>{{ url('/api/webhooks/store/app-store') }}</code></div></div></div>
                    <div class="pg-row"><div class="pg-row-label"><h3>Receipt Verification Endpoint (Mobile App)</h3></div><div class="pg-row-body"><div class="pg-copy"><code>{{ url('/api/v1/payments/app-store/verify') }}</code></div></div></div>
                </div>
                <div class="pg-foot"><span>Changes apply right after saving.</span><button type="submit" class="pg-btn"><i data-lucide="save"></i>Save Apple In-App Purchase</button></div>
            </form>

            <form x-show="tab === 'deep_link'" x-cloak action="{{ url('/payments/gateways/env') }}" method="POST" class="pg-panel pg-panel-sm">@csrf
                <input type="hidden" name="provider" value="deep_link">
                <div class="pg-row pg-row-solo"><div class="pg-row-label"><h3>App deep link scheme <code class="pg-tag">{{ ($gateways['deep_link']['deep_link_scheme'] ?? 'dramereel') }}://</code></h3><p>Web checkout return links open the app with this scheme. Change it only if you changed the URL scheme in AndroidManifest.xml / Info.plist.</p></div><div class="pg-row-body pg-inline"><input type="text" name="deep_link_scheme" value="{{ $gateways['deep_link']['deep_link_scheme'] ?? 'dramereel' }}" class="pg-input font-mono" placeholder="dramereel"><button type="submit" class="pg-btn pg-btn-ghost">Save</button></div></div>
            </form>
        </div>
    </div>
</div>
@endsection
