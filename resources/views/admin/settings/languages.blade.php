@extends('layouts.admin')
@section('title', 'Language Settings - ' . $appName)
@section('content')
<div x-data="{ showAddModal: false, showEditModal: false, newLangName: '', newLangCode: '', newLangFlag: '', newLangIsDefault: false, editLangId: '', editLangName: '', editLangCode: '', editLangFlag: '' }" class="space-y-6 max-w-5xl mx-auto pb-16">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-[11px] text-slate-400 font-medium mb-1">Home / App Settings / Languages</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Manage Languages</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Add, edit, or delete languages for your app.</p></div>
        <button type="button" class="inline-flex items-center gap-2 rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4" @click="showAddModal = true; newLangName = ''; newLangCode = ''; newLangFlag = ''; newLangIsDefault = false;"><i data-lucide="plus-circle" class="w-4 h-4"></i><span>Add Language</span></button>
    </div>

    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden">
        <div class="px-6 pt-6 space-y-1.5"><h3 class="text-base font-semibold text-zinc-950 dark:text-zinc-50">All Languages ({{ $languages->count() }})</h3><p class="text-sm text-zinc-500 dark:text-zinc-400">Listed application languages and regional locales.</p></div>
        <div class="p-6">
            <div class="overflow-x-auto"><table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider"><tr><th class="px-4 py-3">Flag</th><th class="px-4 py-3">Name</th><th class="px-4 py-3">Language Code</th><th class="px-4 py-3 text-center">Default</th><th class="px-4 py-3 text-center">Active</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60 font-medium text-slate-700 dark:text-zinc-300">
                    @foreach($languages as $language)
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-zinc-800/30 transition-colors">
                        <td class="px-4 py-4"><span class="inline-flex items-center justify-center w-9 h-7 rounded-md bg-slate-100 dark:bg-zinc-800 text-[10px] font-bold uppercase tracking-wider">{{ $language->flag ?: strtoupper($language->code) }}</span></td>
                        <td class="px-4 py-4"><div class="font-bold text-sm text-slate-900 dark:text-zinc-100">{{ $language->name }}</div><div class="text-[10px] text-slate-400">{{ $language->translations_count }} translations</div></td>
                        <td class="px-4 py-4"><code class="rounded-md bg-slate-100 dark:bg-zinc-800 px-2 py-1 text-[11px] font-mono">{{ $language->code }}</code></td>
                        <td class="px-4 py-4 text-center">@if($language->is_default)<span class="rounded-full bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 px-2.5 py-1 text-[10px] font-bold">Default</span>@else<form method="POST" action="{{ url('/settings/languages/' . $language->id . '/set-default') }}" class="inline">@csrf<button type="submit" class="text-[11px] font-semibold text-slate-500 hover:text-indigo-600">Set Default</button></form>@endif</td>
                        <td class="px-4 py-4 text-center"><form method="POST" action="{{ url('/settings/languages/' . $language->id . '/toggle-active') }}" class="inline-block">@csrf<button type="submit" class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $language->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800' }}" title="Toggle active">{{ $language->is_active ? 'Active' : 'Inactive' }}</button></form></td>
                        <td class="px-4 py-4 text-right"><div class="inline-flex items-center gap-1.5">
                            <a href="{{ url('/settings/languages/' . $language->id . '/translations') }}" class="px-2.5 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-[11px] font-semibold">UI Strings</a>
                            <button type="button" class="px-2.5 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-[11px] font-semibold" @click="editLangId = '{{ $language->id }}'; editLangName = @js($language->name); editLangCode = @js($language->code); editLangFlag = @js($language->flag); showEditModal = true;">Edit</button>
                            @unless($language->is_default)
                            <form method="POST" action="{{ url('/settings/languages/' . $language->id) }}" class="inline" onsubmit="return confirm({{ Illuminate\Support\Js::from('Delete language ' . $language->name . '?') }})">@csrf @method('DELETE')<button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600"><i data-lucide="trash-2" class="w-4 h-4"></i></button></form>
                            @endunless
                        </div></td>
                    </tr>
                    @endforeach
                </tbody>
            </table></div>
        </div>
    </div>

    <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto" @keydown.escape.window="showAddModal = false">
        <div class="relative w-full max-w-md bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4 my-8" @click.outside="showAddModal = false">
            <div class="flex items-center justify-between"><h3 class="text-base font-bold">Add Language</h3><button type="button" @click="showAddModal = false" class="text-slate-400"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" action="{{ url('/settings/languages') }}" class="space-y-4">@csrf
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Language Name *</label><input type="text" name="name" x-model="newLangName" required placeholder="e.g. Spanish" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold"></div>
                <div class="grid grid-cols-2 gap-4">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Language Code *</label><input type="text" name="code" x-model="newLangCode" required placeholder="e.g. es" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Flag Code</label><input type="text" name="flag" x-model="newLangFlag" placeholder="e.g. ES" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold"></div>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="is_default" value="1" x-model="newLangIsDefault" class="rounded">Set as default language</label>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="showAddModal = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4">Add Language</button></div>
            </form>
        </div>
    </div>

    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto" @keydown.escape.window="showEditModal = false">
        <div class="relative w-full max-w-md bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4 my-8" @click.outside="showEditModal = false">
            <div class="flex items-center justify-between"><h3 class="text-base font-bold">Edit Language</h3><button type="button" @click="showEditModal = false" class="text-slate-400"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" :action="'{{ url('/settings/languages') }}/' + editLangId" class="space-y-4">@csrf @method('PUT')
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Language Name *</label><input type="text" name="name" x-model="editLangName" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold"></div>
                <div class="grid grid-cols-2 gap-4">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Language Code *</label><input type="text" name="code" x-model="editLangCode" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-mono"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Flag Code</label><input type="text" name="flag" x-model="editLangFlag" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold"></div>
                </div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="showEditModal = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4">Save Changes</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
