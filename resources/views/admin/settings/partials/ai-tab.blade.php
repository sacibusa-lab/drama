<div x-show="activeTab === 'ai'" x-cloak class="space-y-6">
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Artificial Intelligence &amp; Metadata Engine</h3>
                                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Configure AI models (Google Gemini &amp; OpenAI ChatGPT) used for automatic short drama synopsis and metadata generation.</p>
                            </div>
                    </div>
    
    <div class="p-6">
        <div class="p-6">
                    <form action="{{ url('/') }}/settings/ai" method="POST" class="space-y-8">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">                        <input type="hidden" name="_method" value="PUT">
                        <!-- Active AI Provider Selection -->
                        <div class="space-y-3" x-data="{ selectedProvider: @js(setting('ai_provider', 'gemini')) }">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-zinc-300">Active AI Provider</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <label class="flex items-start gap-4 p-4 rounded-xl border cursor-pointer select-none transition-all"
                                       :class="selectedProvider === 'gemini' ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/40 shadow-xs' : 'border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/60 hover:border-slate-300 dark:hover:border-zinc-700'">
                                    <div class="pt-0.5 shrink-0">
                                        <input type="radio" name="ai_provider" value="gemini" x-model="selectedProvider" class="text-indigo-600 focus:ring-indigo-500 w-4 h-4 cursor-pointer">
                                    </div>
                                    <div class="flex-1 min-w-0 pl-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-bold text-slate-900 dark:text-zinc-100">Google Gemini</span>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0">Recommended</span>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 leading-relaxed">Ultra-fast generation with Gemini 3.1 Flash-Lite, 2.5 Flash & 2.0 Flash models.</p>
                                    </div>
                                </label>

                                <label class="flex items-start gap-4 p-4 rounded-xl border cursor-pointer select-none transition-all"
                                       :class="selectedProvider === 'openai' ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/40 shadow-xs' : 'border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/60 hover:border-slate-300 dark:hover:border-zinc-700'">
                                    <div class="pt-0.5 shrink-0">
                                        <input type="radio" name="ai_provider" value="openai" x-model="selectedProvider" class="text-indigo-600 focus:ring-indigo-500 w-4 h-4 cursor-pointer">
                                    </div>
                                    <div class="flex-1 min-w-0 pl-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-sm font-bold text-slate-900 dark:text-zinc-100">OpenAI (ChatGPT)</span>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-400 border border-slate-200 dark:border-zinc-700 shrink-0">GPT-4o</span>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 leading-relaxed">High precision creative generation via GPT-4o and GPT-4o-mini.</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Google Gemini Configuration Card -->
                        <div class="p-5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50/50 dark:bg-zinc-950/40 space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-200/60 dark:border-zinc-800/80 pb-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-xs">
                                        G
                                    </div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-zinc-100">Google Gemini Settings</h4>
                                </div>
                                <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                    <span>Get Gemini API Key</span>
                                    <i data-lucide="external-link" class="w-3 h-3"></i>
                                </a>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Gemini API Key</label>
                                    <input type="password" name="gemini_api_key" value="{{ setting('gemini_api_key', '') }}" placeholder="AIzaSy..." class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                    <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">Available for free from Google AI Studio.</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Gemini Model</label>
                                    <select name="gemini_model" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                                                <option value="gemini-3.1-flash-lite" @selected(((string) setting('gemini_model', 'gemini-3.1-flash-lite')) === 'gemini-3.1-flash-lite')>gemini-3.1-flash-lite (Flash-Lite - High Efficiency & Fast - Recommended)</option>
                                        <option value="gemini-3-flash-preview" >gemini-3-flash-preview (Ultra-Fast Response)</option>
                                        <option value="gemini-3.6-flash" >gemini-3.6-flash (Flash 3.6)</option>
                                        <option value="gemini-flash-lite-latest" >gemini-flash-lite-latest (Auto-Updated Flash-Lite)</option>
                                        <option value="gemini-flash-latest" >gemini-flash-latest (Auto-Updated Flash)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- OpenAI / ChatGPT Configuration Card -->
                        <div class="p-5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50/50 dark:bg-zinc-950/40 space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-200/60 dark:border-zinc-800/80 pb-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-xs">
                                        O
                                    </div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-zinc-100">OpenAI (ChatGPT) Settings</h4>
                                </div>
                                <a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                    <span>Get OpenAI API Key</span>
                                    <i data-lucide="external-link" class="w-3 h-3"></i>
                                </a>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">OpenAI API Key</label>
                                    <input type="password" name="openai_api_key" value="{{ setting('openai_api_key', '') }}" placeholder="sk-proj-..." class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                    <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">Found in your OpenAI developer platform dashboard.</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">OpenAI Model</label>
                                    <select name="openai_model" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                                                                                <option value="gpt-4o-mini" @selected(((string) setting('openai_model', 'gpt-4o-mini')) === 'gpt-4o-mini')>gpt-4o-mini (Fast & Cost Efficient - Recommended)</option>
                                        <option value="gpt-4o" >gpt-4o (Flagship Model)</option>
                                        <option value="gpt-4-turbo" >gpt-4-turbo</option>
                                        <option value="gpt-3.5-turbo" >gpt-3.5-turbo</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="flex justify-end pt-4 border-t border-slate-200 dark:border-zinc-800">
                            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="check" class="w-4 h-4"></i>        <span>Save AI Settings</span>
    </button>
                        </div>
                    </form>
                </div>
    </div>
</div>
        </div>
    </div>
