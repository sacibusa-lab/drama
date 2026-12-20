@extends('layouts.admin')
@section('title', 'UI Strings - ' . $language->name . ' - ' . $appName)
@section('content')
@php $defaultLang = \App\Models\Language::where('is_default', true)->first() ?? \App\Models\Language::where('code', 'en')->first(); @endphp
<div x-data="{ showAddKeyModal: false, newKeyName: '', newKeyEnglishValue: '' }" class="max-w-6xl mx-auto space-y-6 pb-24">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] text-slate-400 font-medium mb-1">Home / App Settings / <a href="{{ url('/settings/languages') }}" class="hover:text-indigo-600">Languages</a> / {{ $language->name }}</div>
            <div class="flex items-center gap-2"><span class="inline-flex items-center justify-center w-9 h-7 rounded-md bg-slate-100 dark:bg-zinc-800 text-[10px] font-bold uppercase">{{ $language->flag ?: $language->code }}</span><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">{{ $language->name }} — UI Strings</h1></div>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">UI Strings</p>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Standard labels, buttons, and system messages for {{ $language->name }}.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="showAddKeyModal = true; newKeyName = ''; newKeyEnglishValue = ''" class="inline-flex items-center gap-2 rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4"><i data-lucide="plus-circle" class="w-4 h-4"></i>Add Key</button>
            <a href="{{ url('/settings/languages') }}" class="inline-flex items-center gap-2 rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4"><i data-lucide="arrow-left" class="w-4 h-4"></i>Back to Languages</a>
        </div>
    </div>

    <form id="deleteKeyForm" method="POST" action="{{ url('/settings/languages/translations/delete-key') }}" class="hidden">@csrf<input type="hidden" name="key" id="deleteKeyInput"></form>

    <form method="POST" action="{{ url('/settings/languages/' . $language->id . '/translations') }}" class="space-y-4">@csrf
        <div class="sticky top-14 z-10 bg-white/95 dark:bg-zinc-900/95 backdrop-blur border border-slate-200 dark:border-zinc-800 rounded-xl p-3 flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <i data-lucide="search" class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" id="translation-search" placeholder="Search keys or values..." class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg">
            </div>
            <span class="text-xs text-slate-400" id="translation-count">{{ $keys->count() }} keys</span>
            <button type="submit" class="rounded-md bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium h-9 px-5">Save Translations</button>
        </div>

        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl divide-y divide-slate-100 dark:divide-zinc-800">
            @foreach($keys as $key)
            @php $current = $values[$key] ?? ''; $eng = $english[$key] ?? null; @endphp
            <div class="translation-row p-4 flex flex-col lg:flex-row lg:items-start gap-3" data-search="{{ strtolower($key . ' ' . $current . ' ' . ($eng ?? '')) }}">
                <div class="lg:w-80 shrink-0">
                    <div class="font-mono text-xs font-bold text-slate-800 dark:text-zinc-100 break-all">{{ $key }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">English: "{{ $eng !== null && $eng !== '' ? $eng : '--' }}"</div>
                </div>
                <div class="flex-1 flex items-start gap-2">
                    <textarea name="values[{{ $key }}]" rows="{{ strlen($current) > 90 ? 2 : 1 }}" class="translation-input flex-1 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100" placeholder="{{ $eng ?? '' }}">{{ $current }}</textarea>
                    <button type="button" data-key="{{ $key }}" onclick="deleteTranslationKey(this.dataset.key)" class="p-2 text-slate-400 hover:text-rose-600" title="Delete key"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                </div>
            </div>
            @endforeach
        </div>
        <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save Translations</button></div>
    </form>

    <div x-show="showAddKeyModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @keydown.escape.window="showAddKeyModal = false">
        <div class="relative w-full max-w-md bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4" @click.outside="showAddKeyModal = false">
            <div class="flex items-center justify-between"><h3 class="text-base font-bold">Add Translation Key</h3><button type="button" @click="showAddKeyModal = false" class="text-slate-400"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" action="{{ url('/settings/languages/translations/add-key') }}" class="space-y-4">@csrf
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Key Name *</label><input type="text" name="key" x-model="newKeyName" required placeholder="e.g. auth_register_btn" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">English Default Value</label><textarea name="english_value" x-model="newKeyEnglishValue" rows="2" placeholder="e.g. Register Now" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs"></textarea></div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="showAddKeyModal = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4">Add Key</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    function deleteTranslationKey(key) {
        if (!confirm('Delete translation key "' + key + '" from all languages?')) return;
        document.getElementById('deleteKeyInput').value = key;
        document.getElementById('deleteKeyForm').submit();
    }
    (function () {
        const input = document.getElementById('translation-search');
        const rows = Array.from(document.querySelectorAll('.translation-row'));
        const count = document.getElementById('translation-count');
        if (!input) return;
        input.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            let visible = 0;
            rows.forEach(function (row) {
                const match = !q || (row.dataset.search || '').includes(q);
                row.style.display = match ? '' : 'none';
                if (match) visible++;
            });
            if (count) count.textContent = visible + ' / ' + rows.length + ' keys';
        });
    })();
</script>
@endsection
