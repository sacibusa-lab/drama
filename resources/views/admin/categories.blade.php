@extends('layouts.admin')
@section('title', 'Categories & Genres - ' . $appName)
@section('content')
<div x-data="{ createOpen: false, editOpen: false, edit: { id: null, name: '', slug: '', icon: 'clapperboard', description: '', sort_order: 0, is_active: true } }" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-xs text-slate-500 mb-1">Home / Categories</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Categories</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Organize mobile drama categories, icons, and display ordering.</p></div>
        <button type="button" @click="createOpen = true" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold px-3.5 py-2"><i data-lucide="plus" class="w-4 h-4"></i>Create Category</button>
    </div>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full text-left text-xs">
            <thead class="border-b border-zinc-200 dark:border-zinc-800 text-slate-400 uppercase text-[10px] font-semibold"><tr><th class="py-3 px-4">Category</th><th class="py-3 px-4">Slug</th><th class="py-3 px-4">Icon</th><th class="py-3 px-4">Order</th><th class="py-3 px-4">Status</th><th class="py-3 px-4 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60">
                @foreach($categories as $cat)
                <tr class="hover:bg-slate-50 dark:hover:bg-zinc-900/40">
                    <td class="py-3 px-4"><div class="font-semibold text-slate-900 dark:text-zinc-100">{{ $cat->name }}</div><div class="text-[10px] text-slate-400">{{ $cat->description ?: 'No description' }}</div></td>
                    <td class="py-3 px-4 font-mono text-slate-500">{{ $cat->slug }}</td>
                    <td class="py-3 px-4"><span class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 dark:bg-zinc-900 px-2 py-1 text-[11px]"><i data-lucide="{{ $cat->icon ?: 'clapperboard' }}" class="w-3.5 h-3.5"></i>{{ $cat->icon }}</span></td>
                    <td class="py-3 px-4 text-slate-500">{{ $cat->sort_order }}</td>
                    <td class="py-3 px-4"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $cat->is_active ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500' }}">{{ $cat->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="py-3 px-4 text-right"><div class="inline-flex items-center gap-1.5">
                        <button type="button" data-cat="{{ json_encode(['id'=>$cat->id,'name'=>$cat->name,'slug'=>$cat->slug,'icon'=>$cat->icon,'description'=>$cat->description,'sort_order'=>$cat->sort_order,'is_active'=>(bool)$cat->is_active]) }}" @click="edit = JSON.parse($el.dataset.cat); editOpen = true" class="px-2.5 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-900 hover:bg-slate-200 dark:hover:bg-zinc-800 text-[11px] font-semibold">Edit</button>
                        <form method="POST" action="{{ url('/categories/' . $cat->id) }}" onsubmit="return confirm('Delete this category?')">@csrf @method('DELETE')<button class="px-2.5 py-1.5 rounded-md text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 text-[11px] font-semibold">Delete</button></form>
                    </div></td>
                </tr>
                @endforeach
            </tbody>
        </table></div>
    </div>

    <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="createOpen = false"></div>
        <div class="relative w-full max-w-md bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between"><h2 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Create Category</h2><button type="button" @click="createOpen = false" class="text-slate-400 hover:text-slate-900"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" action="{{ url('/categories') }}" class="space-y-3">@csrf
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Name *</label><input name="name" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Lucide Icon</label><input name="icon" value="clapperboard" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Description</label><textarea name="description" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></textarea></div>
                <div class="grid grid-cols-2 gap-3"><div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Sort Order</label><input type="number" name="sort_order" value="0" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div><label class="flex items-center gap-2 text-xs font-medium text-slate-600 dark:text-zinc-300 pt-5"><input type="checkbox" name="is_active" value="1" checked class="rounded">Active Category</label></div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="createOpen = false" class="px-4 py-2 rounded-lg bg-slate-100 dark:bg-zinc-900 text-xs font-semibold">Cancel</button><button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold">Create Category</button></div>
            </form>
        </div>
    </div>

    <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="editOpen = false"></div>
        <div class="relative w-full max-w-md bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between"><h2 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Edit Category</h2><button type="button" @click="editOpen = false" class="text-slate-400 hover:text-slate-900"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" :action="'/categories/' + edit.id" class="space-y-3">@csrf<input type="hidden" name="_method" value="PUT">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Name *</label><input name="name" x-model="edit.name" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Slug</label><input name="slug" x-model="edit.slug" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Lucide Icon</label><input name="icon" x-model="edit.icon" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Description</label><textarea name="description" x-model="edit.description" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></textarea></div>
                <div class="grid grid-cols-2 gap-3"><div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Sort Order</label><input type="number" name="sort_order" x-model="edit.sort_order" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div><label class="flex items-center gap-2 text-xs font-medium text-slate-600 dark:text-zinc-300 pt-5"><input type="checkbox" name="is_active" value="1" x-model="edit.is_active" class="rounded">Active Category</label></div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="editOpen = false" class="px-4 py-2 rounded-lg bg-slate-100 dark:bg-zinc-900 text-xs font-semibold">Cancel</button><button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold">Save Changes</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
