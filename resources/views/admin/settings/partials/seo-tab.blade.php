<div x-show="activeTab === 'seo'" x-cloak>
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">SEO &amp; Search Metadata</h3>
                                            </div>
                    </div>
    
    <div class="p-6">
        <form method="POST" action="{{ url('/settings/seo') }}" class="space-y-6">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">                    <input type="hidden" name="_method" value="PUT">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Meta Title</label>
                            <input type="text" name="meta_title" value="{{ setting('meta_title', '') }}" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 placeholder:text-slate-400 dark:placeholder:text-zinc-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Meta Description</label>
                            <textarea name="meta_description" rows="3" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 placeholder:text-slate-400 dark:placeholder:text-zinc-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50">{{ setting('meta_description', '') }}</textarea>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-zinc-800">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <h4 class="text-xs font-bold uppercase text-slate-900 dark:text-zinc-100 tracking-wide">Google Analytics</h4>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2 flex items-center justify-between p-4 bg-slate-50 dark:bg-zinc-950 rounded-xl border border-slate-100 dark:border-zinc-800/80">
                                <div>
                                    <span class="block text-xs font-bold text-slate-900 dark:text-zinc-100">Enable Google Analytics</span>
                                    <span class="block text-[10px] text-slate-500 mt-0.5">Injects GA4 tracking into the public website.</span>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="ga_enabled" value="0">
                                    <input type="checkbox" name="ga_enabled" value="1" @checked(setting('ga_enabled', '1') === '1') class="sr-only dr-settings-toggle-input">
                                    <div class="dr-settings-toggle-track"></div>
                                </label>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">GA4 Measurement ID</label>
                                <input type="text" name="ga_measurement_id" value="{{ setting('ga_measurement_id', '') }}" placeholder="G-XXXXXXXXXX" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 placeholder:text-slate-400 dark:placeholder:text-zinc-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" />
                                                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-zinc-800">
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="check" class="w-4 h-4"></i>        <span>Save SEO Settings</span>
    </button>
                    </div>
                </form>
    </div>
</div>
        </div>
