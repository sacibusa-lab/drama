@php
    $webPushService = app(\App\Services\WebPushService::class);
    $pwaBrand = setting('app_name', 'ViralStories AI');
    $vapidPublic = $webPushService->publicKey();
    $webSubscriberCount = \App\Models\WebPushSubscription::count();
    $webPushReady = $webPushService->ready();
    $pwaInput = 'w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 placeholder:text-slate-400 dark:placeholder:text-zinc-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50';
    $pwaToggle = 'md:col-span-2 flex items-center justify-between p-4 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800/80';
@endphp
<div x-show="activeTab === 'pwa'" x-cloak class="space-y-6">
    @unless($webPushService->hasLibrary())
        <div class="rounded-xl border border-amber-400/50 bg-amber-50 dark:bg-amber-950/30 px-4 py-3 text-xs text-amber-800 dark:text-amber-300">
            <b class="font-semibold">Web push library missing.</b> Run <code class="font-mono">composer install --no-dev</code> on the server to install <code class="font-mono">minishlink/web-push</code>. The install prompt keeps working; VAPID keys and sending stay disabled until the package is installed.
        </div>
    @endunless
    <div class="bg-white dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight">Web App (PWA)</h3>
                <p class="text-xs text-slate-500 dark:text-zinc-400">Invite visitors to install the site on their phone and send them push notifications to bring them back.</p>
            </div>
        </div>

        <div class="p-6">
            <form method="POST" action="{{ url('/settings/pwa') }}" class="space-y-6">
                <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">
                <input type="hidden" name="_method" value="PUT">

                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                        <h4 class="text-xs font-bold uppercase tracking-wide">Install prompt</h4>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="{{ $pwaToggle }}">
                            <div>
                                <span class="block text-xs font-bold">Show install prompt</span>
                                <span class="block text-[10px] text-slate-500 mt-0.5">Banner encouraging visitors to install the app on their phone.</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="pwa_install_prompt_enabled" value="0">
                                <input type="checkbox" name="pwa_install_prompt_enabled" value="1" @checked(setting_bool('pwa_install_prompt_enabled', true)) class="sr-only dr-settings-toggle-input">
                                <div class="dr-settings-toggle-track"></div>
                            </label>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Title</label>
                            <input type="text" name="pwa_install_title" maxlength="80" value="{{ setting('pwa_install_title', 'Install ' . $pwaBrand) }}" placeholder="Install {{ $pwaBrand }}" class="{{ $pwaInput }}" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Button label</label>
                            <input type="text" name="pwa_install_button" maxlength="40" value="{{ setting('pwa_install_button', 'Install app') }}" placeholder="Install app" class="{{ $pwaInput }}" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Message</label>
                            <textarea name="pwa_install_text" rows="2" maxlength="240" placeholder="Add {{ $pwaBrand }} to your home screen for quick access to new episodes." class="{{ $pwaInput }}">{{ setting('pwa_install_text', 'Add ' . $pwaBrand . ' to your home screen — watch new episodes faster, even on the go.') }}</textarea>
                            <p class="text-[10px] text-slate-500 mt-1">Shown in the banner. Chrome/Edge show the native install dialog; iPhone/iPad users see the hint below.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">iPhone / iPad hint</label>
                            <input type="text" name="pwa_install_ios_hint" maxlength="160" value="{{ setting('pwa_install_ios_hint', 'Tap Share then “Add to Home Screen”.') }}" class="{{ $pwaInput }}" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Android hint (when no install dialog)</label>
                            <input type="text" name="pwa_install_android_hint" maxlength="160" value="{{ setting('pwa_install_android_hint', 'Open the browser menu (⋮) and tap Add to Home screen.') }}" class="{{ $pwaInput }}" />
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 dark:border-zinc-800">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <h4 class="text-xs font-bold uppercase tracking-wide">Web push notifications</h4>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="{{ $pwaToggle }}">
                            <div>
                                <span class="block text-xs font-bold">Enable web push</span>
                                <span class="block text-[10px] text-slate-500 mt-0.5">
                                    @if($webPushReady)
                                        Ready — {{ $webSubscriberCount }} subscriber(s).
                                    @else
                                        Turn on and save to generate the VAPID keys.
                                    @endif
                                </span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="web_push_enabled" value="0">
                                <input type="checkbox" name="web_push_enabled" value="1" @checked(setting_bool('web_push_enabled', false)) class="sr-only dr-settings-toggle-input">
                                <div class="dr-settings-toggle-track"></div>
                            </label>
                        </div>
                        <div class="{{ $pwaToggle }}">
                            <div>
                                <span class="block text-xs font-bold">Show notification prompt</span>
                                <span class="block text-[10px] text-slate-500 mt-0.5">Banner asking visitors to allow notifications.</span>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="web_push_prompt_enabled" value="0">
                                <input type="checkbox" name="web_push_prompt_enabled" value="1" @checked(setting_bool('web_push_prompt_enabled', true)) class="sr-only dr-settings-toggle-input">
                                <div class="dr-settings-toggle-track"></div>
                            </label>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Prompt title</label>
                            <input type="text" name="web_push_prompt_title" maxlength="80" value="{{ setting('web_push_prompt_title', 'Never miss a new episode') }}" placeholder="Never miss a new episode" class="{{ $pwaInput }}" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Prompt button label</label>
                            <input type="text" name="web_push_prompt_button" maxlength="40" value="{{ setting('web_push_prompt_button', 'Enable notifications') }}" placeholder="Enable notifications" class="{{ $pwaInput }}" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Prompt message</label>
                            <textarea name="web_push_prompt_text" rows="2" maxlength="240" placeholder="Turn on notifications and we'll let you know when new dramas drop." class="{{ $pwaInput }}">{{ setting('web_push_prompt_text', "Turn on notifications and we'll let you know when new dramas drop.") }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">VAPID contact (subject)</label>
                            <input type="text" name="web_push_subject" maxlength="190" value="{{ setting('web_push_subject', '') }}" placeholder="support@yourdomain.com" class="{{ $pwaInput }}" />
                            <p class="text-[10px] text-slate-500 mt-1">Email or URL sent to push services (defaults to the support email).</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">VAPID public key</label>
                            <input type="text" readonly value="{{ $vapidPublic }}" placeholder="Generated when you save" class="{{ $pwaInput }} font-mono !text-[11px]" />
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-zinc-800">
                    <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                        <i data-lucide="check" class="w-4 h-4"></i><span>Save Web App Settings</span>
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-200 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-slate-500 dark:text-zinc-400">
                    <b class="text-slate-900 dark:text-zinc-100">{{ $webSubscriberCount }}</b> browser subscription(s).
                    Send a notification from
                    <a href="{{ url('/settings/push-notifications') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline font-medium">Push Notifications &rarr; Web push</a>.
                </div>
                <form method="POST" action="{{ url('/settings/pwa/regenerate-vapid') }}" onsubmit="return confirm('Regenerate VAPID keys? Existing subscribers will have to enable notifications again.');">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">
                    <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md border border-slate-200 dark:border-zinc-700 hover:bg-slate-50 dark:hover:bg-zinc-900 h-9 px-4 py-2 text-xs gap-2 text-slate-700 dark:text-zinc-200">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Regenerate VAPID keys</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
