<div x-show="activeTab === 'firebase'" x-cloak>
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Firebase Push Notifications Credentials</h3>
                                            </div>
                    </div>
    
    <div class="p-6">
        <form method="POST" action="{{ url('/settings/firebase') }}" class="space-y-6">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">                    <input type="hidden" name="_method" value="PUT">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Firebase Project ID</label>
                            <input type="text" name="firebase_project_id" value="{{ setting('firebase_project_id', '') }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Firebase Server Key / Credentials JSON</label>
                            <textarea name="firebase_credentials" rows="4" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-mono text-slate-900 dark:text-zinc-100">{{ setting('firebase_credentials', '') }}</textarea>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-zinc-800">
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="check" class="w-4 h-4"></i>        <span>Save Firebase Credentials</span>
    </button>
                    </div>
                </form>
    </div>
</div>
        </div>
