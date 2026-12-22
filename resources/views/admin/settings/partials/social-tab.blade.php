<div x-show="activeTab === 'social'" x-cloak>
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Social, App Store &amp; Legal Links</h3>
                                            </div>
                    </div>
    
    <div class="p-6">
        <form method="POST" action="{{ url('/settings/social') }}" class="space-y-6">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">                    <input type="hidden" name="_method" value="PUT">                    <div class="space-y-6">

                        
                        <div>
                            <div class="flex items-center gap-2 mb-4">
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                                <h4 class="text-xs font-bold uppercase text-slate-900 dark:text-zinc-100 tracking-wide">Social Media Profiles</h4>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Facebook URL</label>
                                    <input type="url" name="facebook_url" value="{{ setting('facebook_url', '') }}" placeholder="https://facebook.com/yourpage" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">X / Twitter URL</label>
                                    <input type="url" name="twitter_url" value="{{ setting('twitter_url', '') }}" placeholder="https://x.com/yourhandle" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Instagram URL</label>
                                    <input type="url" name="instagram_url" value="{{ setting('instagram_url', '') }}" placeholder="https://instagram.com/yourhandle" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">YouTube URL</label>
                                    <input type="url" name="youtube_url" value="{{ setting('youtube_url', '') }}" placeholder="https://youtube.com/@yourchannel" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">TikTok URL</label>
                                    <input type="url" name="tiktok_url" value="{{ setting('tiktok_url', '') }}" placeholder="https://tiktok.com/@yourhandle" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Snapchat URL</label>
                                    <input type="url" name="snapchat_url" value="{{ setting('snapchat_url', '') }}" placeholder="https://snapchat.com/add/yourhandle" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Telegram URL</label>
                                    <input type="url" name="telegram_url" value="{{ setting('telegram_url', '') }}" placeholder="https://t.me/yourchannel" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">WhatsApp Number</label>
                                    <input type="text" name="whatsapp_number" value="{{ setting('whatsapp_number', '') }}" placeholder="+961234567" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                </div>
                            </div>
                        </div>

                        
                        <div class="pt-2 border-t border-slate-200 dark:border-zinc-800">
                            <div class="flex items-center gap-2 mb-4">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <h4 class="text-xs font-bold uppercase text-slate-900 dark:text-zinc-100 tracking-wide">App Store Links</h4>
                                <span class="text-[10px] text-slate-400 dark:text-zinc-500 ml-1">— Displayed in mobile app download buttons and website footer</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="flex items-center gap-2 text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">
                                        <svg class="w-4 h-4 text-green-500" viewBox="0 0 24 24" fill="currentColor"><path d="M3.18 23.76c.28.16.6.24.93.24.32 0 .65-.08.94-.24l10.8-6.24-2.8-2.8-9.87 9.04zm-.69-21.13A1.94 1.94 0 0 0 2 4v16a1.94 1.94 0 0 0 .49 1.37l.07.07L13.45 10.6v-.27L2.56 2.56l-.07.07zm18.1 8.23-2.8-1.62-3.12 3.12 3.12 3.12 2.82-1.62a1.94 1.94 0 0 0 0-3zm-15.3 1.5L16.35 2.5l-2.8 2.8-9.06 8.06z"/></svg>
                                        Google Play URL
                                    </label>
                                    <input type="url" name="play_store_url" value="{{ setting('play_store_url', '') }}" placeholder="https://play.google.com/store/apps/details?id=com.yourapp" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                </div>
                                <div>
                                    <label class="flex items-center gap-2 text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">
                                        <svg class="w-4 h-4 text-slate-600 dark:text-zinc-400" viewBox="0 0 24 24" fill="currentColor"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.8-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg>
                                        Apple App Store URL
                                    </label>
                                    <input type="url" name="app_store_url" value="{{ setting('app_store_url', '') }}" placeholder="https://apps.apple.com/app/yourapp/idXXXXXXXXX" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                                </div>
                            </div>

                            @if(setting('play_store_url') || setting('app_store_url'))
                                                        <div class="mt-3 p-3 bg-slate-50 dark:bg-zinc-950/60 rounded-xl border border-slate-200 dark:border-zinc-800 flex flex-wrap gap-3">
                                <span class="text-[10px] font-semibold uppercase text-slate-400 dark:text-zinc-500 self-center">Saved Links:</span>
                                                                    @if(setting('play_store_url'))
                                    <a href="{{ setting('play_store_url') }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs text-indigo-600 dark:text-indigo-400 hover:underline">
                                        <i data-lucide="play" class="w-3 h-3"></i> Open Google Play
                                    </a>
                                    @endif
                                                                                                    @if(setting('app_store_url'))
                                    <a href="{{ setting('app_store_url') }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs text-indigo-600 dark:text-indigo-400 hover:underline">
                                        <i data-lucide="smartphone" class="w-3 h-3"></i> Open App Store
                                    </a>
                                    @endif
                                                            </div>
                            @endif
                                                    </div>

                    </div>
                    <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-zinc-800">
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="check" class="w-4 h-4"></i>        <span>Save Social Settings</span>
    </button>
                    </div>
                </form>
    </div>
</div>
        </div>
