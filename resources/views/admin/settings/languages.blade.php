@extends('layouts.admin')
@section('title', 'Language Settings - ' . $appName)
@section('content')
@php
    $flagEmoji = function ($flag) {
        $flag = trim((string) $flag);
        if ($flag === '') return '🏳️';
        if (preg_match('/^[A-Za-z]{2}$/', $flag)) {
            $out = '';
            foreach (str_split(strtoupper($flag)) as $ch) {
                $out .= mb_chr(0x1F1E6 + (ord($ch) - 65), 'UTF-8');
            }
            return $out;
        }
        return $flag;
    };
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <a href="{{ url('/settings') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">App Settings</a>
                    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Manage Langu…</span>
                <span class="hidden sm:inline">Manage Languages</span>
            </span>
            </nav>

    <div x-data="{
        showAddModal: false,
        showEditModal: false,
        newLangName: '',
        newLangCode: '',
        newLangFlag: '',
        newLangIsDefault: false,
        editLangId: '',
        editLangName: '',
        editLangCode: '',
        editLangFlag: ''
    }" class="space-y-6 max-w-5xl">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Manage Languages</h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Add, edit, or delete languages for your app.</p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs" @click="showAddModal = true; newLangName = ''; newLangCode = ''; newLangFlag = ''; newLangIsDefault = false;">
        <i data-lucide="plus-circle" class="w-4 h-4"></i>        <span>Add Language</span>
    </button>
            </div>
        </div>

        <!-- Card Container -->
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">All Languages ({{ $languages->count() }})</h3>
                                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Listed application languages and regional locales.</p>
                            </div>
                    </div>

    <div class="p-6">
        <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">Flag</th>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Language Code</th>
                            <th class="px-4 py-3 text-center">Default</th>
                            <th class="px-4 py-3 text-center">Active</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60 font-medium text-slate-700 dark:text-zinc-300">
                        @foreach($languages as $language)
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-zinc-800/30 transition-colors">
                                <td class="px-4 py-4 font-bold text-sm tracking-wider text-slate-800 dark:text-zinc-250">
                                    <span class="px-2 py-1 bg-slate-100 dark:bg-zinc-850 rounded border border-slate-200 dark:border-zinc-800 text-xs text-slate-650 dark:text-zinc-400">
                                        {{ $flagEmoji($language->flag) }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 font-bold text-sm text-slate-900 dark:text-zinc-100">
                                    {{ $language->name }}
                                </td>
                                <td class="px-4 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-450 font-mono">
                                    {{ $language->code }}
                                </td>
                                <td class="px-4 py-4 text-center">
                                    @if($language->is_default)
                                                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-500 text-white rounded-full text-[10px] font-bold shadow-xs">
                                            <i data-lucide="star" class="w-3 h-3 fill-white"></i> Default
                                        </span>
                                    @else
                                                                            <form method="POST" action="{{ url('/settings/languages/' . $language->id . '/set-default') }}">
                                            @csrf
                                            <button type="submit" class="text-xs text-slate-500 hover:text-slate-900 dark:text-zinc-400 dark:hover:text-zinc-200 underline font-semibold transition-colors">
                                                Set as Default
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <form method="POST" action="{{ url('/settings/languages/' . $language->id . '/toggle-active') }}" class="inline-block">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ $language->is_active ? 'bg-indigo-600' : 'bg-zinc-300 dark:bg-zinc-700' }}"
                                        >
                                            <span
                                                class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-xs ring-0 transition duration-200 ease-in-out {{ $language->is_active ? 'translate-x-4' : 'translate-x-0' }}"
                                            ></span>
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ url('/settings/languages/' . $language->id . '/translations') }}"
                                            class="p-1 text-slate-400 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors"
                                            title="UI Strings / Translations"
                                        >
                                            <i data-lucide="languages" class="w-4 h-4"></i>
                                        </a>

                                        <button
                                            type="button"
                                            @click="
                                                editLangId = '{{ $language->id }}';
                                                editLangName = @js($language->name);
                                                editLangCode = @js($language->code);
                                                editLangFlag = @js($language->flag);
                                                showEditModal = true;
                                            "
                                            class="p-1 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
                                            title="Edit"
                                        >
                                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                                        </button>

                                        @if(!$language->is_default)
                                                                                    <form method="POST" action="{{ url('/settings/languages/' . $language->id) }}" class="inline" onsubmit="return confirm(@js('Delete language ' . $language->name . '?'))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1 text-slate-400 hover:text-rose-600 dark:hover:text-rose-455 transition-colors" title="Delete">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
    </div>
</div>

        <!-- ADD LANGUAGE MODAL -->
        <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-sm bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4" @click.outside="showAddModal = false">
                <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100 uppercase tracking-wider">Add Language</h3>
                <form method="POST" action="{{ url('/settings/languages') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Language Name *</label>
                        <input
                            type="text"
                            name="name"
                            required
                            x-model="newLangName"
                            placeholder="e.g. Spanish"
                            class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Language Code *</label>
                            <input
                                type="text"
                                name="code"
                                required
                                x-model="newLangCode"
                                placeholder="e.g. es"
                                class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                            />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Flag Code (2 Chars)</label>
                            <input
                                type="text"
                                name="flag"
                                x-model="newLangFlag"
                                placeholder="e.g. ES"
                                class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" name="is_default" value="1" x-model="newLangIsDefault" class="rounded text-indigo-600 focus:ring-indigo-500" />
                        <label class="text-xs font-semibold text-slate-700 dark:text-zinc-300">Set as Default Language</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="showAddModal = false">
                <span>Cancel</span>
    </button>
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <span>Add</span>
    </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- EDIT LANGUAGE MODAL -->
        <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-sm bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4" @click.outside="showEditModal = false">
                <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100 uppercase tracking-wider">Edit Language</h3>
                <form method="POST" :action="`{{ url('/settings/languages') }}/${editLangId}`" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Language Name *</label>
                        <input
                            type="text"
                            name="name"
                            required
                            x-model="editLangName"
                            class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Language Code *</label>
                            <input
                                type="text"
                                name="code"
                                required
                                x-model="editLangCode"
                                class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                            />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Flag Code (2 Chars)</label>
                            <input
                                type="text"
                                name="flag"
                                x-model="editLangFlag"
                                class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                            />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="showEditModal = false">
                <span>Cancel</span>
    </button>
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <span>Save Changes</span>
    </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection
