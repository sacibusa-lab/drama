@extends('layouts.admin')
@section('title', 'Media File Manager - ' . $appName)
@section('content')
@php
    $allFolderIds = $folders->pluck('id')->values();
    $allFileIds = $files->pluck('id')->values();
    $fmtSize = function ($bytes) {
        $bytes = (int) $bytes;
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    };
@endphp
<div x-data="{
    selectedFolders: [], selectedFiles: [], allFolderIds: @js($allFolderIds), allFileIds: @js($allFileIds), selectionMenuOpen: false,
    toggleFolder(id) { this.selectedFolders.includes(id) ? this.selectedFolders = this.selectedFolders.filter(x => x !== id) : this.selectedFolders.push(id); },
    toggleFile(id) { this.selectedFiles.includes(id) ? this.selectedFiles = this.selectedFiles.filter(x => x !== id) : this.selectedFiles.push(id); },
    clearSelections() { this.selectedFolders = []; this.selectedFiles = []; },
    selectAll() { if (this.selectedFolders.length === this.allFolderIds.length && this.selectedFiles.length === this.allFileIds.length) this.clearSelections(); else { this.selectedFolders = [...this.allFolderIds]; this.selectedFiles = [...this.allFileIds]; } },
    selectOnlyFolders() { this.selectedFolders = [...this.allFolderIds]; this.selectedFiles = []; },
    selectOnlyFiles() { this.selectedFolders = []; this.selectedFiles = [...this.allFileIds]; },
    newFolderOpen: false, newFolderName: '', seriesSearch: '',
    renameFolderOpen: false, renameFolderAction: '', renameFolderName: '',
    uploadOpen: false, bulkOpen: false, bulkItems: [], prefix: '', startNumber: 1,
    handleFiles(event) { this.bulkItems = Array.from(event.target.files || []).map((f, i) => ({ name: f.name, size: f.size, episode_number: Number(this.startNumber || 1) + i, target_name: f.name })); },
    applyBulkNames() { const start = Number(this.startNumber || 1); this.bulkItems.forEach((item, i) => { const ext = item.name.includes('.') ? '.' + item.name.split('.').pop() : ''; item.episode_number = start + i; item.target_name = (this.prefix || 'file') + '_' + item.episode_number + ext; }); },
    updateTargetName(index) { const item = this.bulkItems[index]; const ext = item.name.includes('.') ? '.' + item.name.split('.').pop() : ''; item.target_name = (this.prefix || 'episode') + '_' + item.episode_number + ext; },
    removeBulkFile(index) { this.bulkItems.splice(index, 1); },
    renameFileOpen: false, renameFileAction: '', renameFileName: '',
    deleteModalOpen: false, deleteAction: '', deleteType: 'file', deleteItemName: '', deleteIsBulk: false,
    confirmDelete(url, type, name) { this.deleteAction = url; this.deleteType = type; this.deleteItemName = name; this.deleteIsBulk = false; this.deleteModalOpen = true; },
    confirmBulkDelete() { this.deleteType = 'bulk'; this.deleteItemName = (this.selectedFolders.length + this.selectedFiles.length) + ' selected items'; this.deleteIsBulk = true; this.deleteModalOpen = true; },
    doDelete() { if (this.deleteIsBulk) { document.getElementById('bulkDestroyForm').submit(); } else { const f = document.getElementById('singleDeleteForm'); f.action = this.deleteAction; f.submit(); } }
}" class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Media{{ $currentFolder ? ' / ' . $currentFolder->name : '' }}</div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Media &amp; File Storage</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Upload images, episode clips, banners, and digital assets.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('/media') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-800"><i data-lucide="home" class="w-3.5 h-3.5"></i>Root</a>
            <button type="button" @click="newFolderOpen = true; newFolderName = ''; seriesSearch = ''" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-800"><i data-lucide="folder-plus" class="w-3.5 h-3.5"></i>New Folder</button>
            <button type="button" @click="bulkOpen = true" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white"><i data-lucide="layers" class="w-3.5 h-3.5"></i>Bulk Upload Assistant</button>
            <button type="button" @click="uploadOpen = true" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg bg-zinc-900 hover:bg-zinc-800 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 text-zinc-50 dark:text-zinc-900"><i data-lucide="upload" class="w-3.5 h-3.5"></i>Upload File</button>
        </div>
    </div>

    <form method="GET" action="{{ url('/media') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
        <input type="hidden" name="folder_id" value="{{ $folderId }}">
        <div class="relative flex-1">
            <i data-lucide="search" class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="search" value="{{ $search }}" placeholder="Search in this directory..." class="w-full pl-9 pr-8 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg">
            @if($search)<a href="{{ url('/media') . ($folderId ? '?folder_id=' . $folderId : '') }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-3.5 h-3.5"></i></a>@endif
        </div>
        <button type="submit" class="px-3 py-2 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white">Search</button>
        <div class="relative" @click.outside="selectionMenuOpen = false">
            <button type="button" @click="selectionMenuOpen = !selectionMenuOpen" class="flex items-center gap-2 px-3 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 hover:bg-slate-100 dark:hover:bg-zinc-900 rounded-lg text-xs font-semibold"><i data-lucide="check-square" class="w-3.5 h-3.5"></i>Selection Options<i data-lucide="chevron-down" class="w-3 h-3"></i></button>
            <div x-show="selectionMenuOpen" x-cloak class="absolute right-0 mt-1 w-48 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg shadow-lg z-20 py-1 text-xs">
                <button type="button" @click="selectAll(); selectionMenuOpen = false" class="block w-full text-left px-3 py-1.5 hover:bg-slate-50 dark:hover:bg-zinc-800">Select All Items</button>
                <button type="button" @click="selectOnlyFolders(); selectionMenuOpen = false" class="block w-full text-left px-3 py-1.5 hover:bg-slate-50 dark:hover:bg-zinc-800">Select Folders Only</button>
                <button type="button" @click="selectOnlyFiles(); selectionMenuOpen = false" class="block w-full text-left px-3 py-1.5 hover:bg-slate-50 dark:hover:bg-zinc-800">Select Files Only</button>
                <button type="button" @click="clearSelections(); selectionMenuOpen = false" class="block w-full text-left px-3 py-1.5 hover:bg-slate-50 dark:hover:bg-zinc-800">Deselect All</button>
            </div>
        </div>
    </form>

    <form id="bulkDestroyForm" method="POST" action="{{ url('/media/bulk-destroy') }}" class="hidden">@csrf
        <input type="hidden" name="media_folder_id" value="{{ $folderId }}">
        <template x-for="id in selectedFolders" :key="'f'+id"><input type="hidden" name="folder_ids[]" :value="id"></template>
        <template x-for="id in selectedFiles" :key="'i'+id"><input type="hidden" name="file_ids[]" :value="id"></template>
    </form>
    <form id="singleDeleteForm" method="POST" class="hidden">@csrf @method('DELETE')</form>

    @if($folders->count() > 0)
    <div>
        <div class="flex items-center justify-between mb-3"><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Folders</h2><span class="text-xs text-slate-400">{{ $folders->count() }} folders</span></div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach($folders as $folder)
            <div class="group bg-white dark:bg-zinc-900/90 border rounded-2xl p-4 transition-colors {{ ($selectedFolders ?? '') ? '' : '' }} border-slate-200 dark:border-zinc-800 hover:border-indigo-300 dark:hover:border-indigo-700">
                <div class="flex items-start justify-between gap-2">
                    <input type="checkbox" :checked="selectedFolders.includes({{ $folder->id }})" @change="toggleFolder({{ $folder->id }})" class="rounded mt-1">
                    <a href="{{ url('/media?folder_id=' . $folder->id) }}" class="flex-1 flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-500 flex items-center justify-center shrink-0"><i data-lucide="folder" class="w-5 h-5"></i></div>
                        <div class="min-w-0"><div class="font-semibold text-sm text-slate-900 dark:text-zinc-100 truncate">{{ $folder->name }}</div><div class="text-[11px] text-slate-400">{{ $folder->items_count }} items</div></div>
                    </a>
                </div>
                <div class="flex items-center gap-1 mt-3 pt-3 border-t border-slate-100 dark:border-zinc-800">
                    <button type="button" @click="renameFolderOpen = true; renameFolderAction = '{{ url('/media/folders/' . $folder->id) }}'; renameFolderName = @js($folder->name)" class="px-2 py-1 rounded-md bg-slate-100 dark:bg-zinc-800 text-[11px] font-semibold">Rename</button>
                    <button type="button" @click="confirmDelete('{{ url('/media/folders/' . $folder->id) }}', 'folder', @js($folder->name))" class="px-2 py-1 rounded-md text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 text-[11px] font-semibold">Delete</button>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <div>
        <div class="flex items-center justify-between mb-3"><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Files</h2><span class="text-xs text-slate-400">{{ $files->count() }} files</span></div>
        @if($files->count() > 0)
        <div class="w-full overflow-x-auto border border-slate-200 dark:border-zinc-800 rounded-xl bg-white dark:bg-zinc-900">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] uppercase font-semibold text-slate-400"><tr><th class="p-4 w-8"></th><th class="px-4 py-3">File</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Size</th><th class="px-4 py-3">Uploaded</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                    @foreach($files as $file)
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-zinc-800/30">
                        <td class="p-4"><input type="checkbox" :checked="selectedFiles.includes({{ $file->id }})" @change="toggleFile({{ $file->id }})" class="rounded"></td>
                        <td class="px-4 py-3"><div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500"><i data-lucide="{{ str_starts_with((string) $file->mime_type, 'video') ? 'film' : (str_starts_with((string) $file->mime_type, 'image') ? 'image' : 'file') }}" class="w-4 h-4"></i></div>
                            <div class="min-w-0"><div class="font-semibold text-slate-900 dark:text-zinc-100 truncate max-w-md">{{ $file->name }}</div><div class="text-[10px] font-mono text-slate-400 truncate max-w-md">{{ $file->path }}</div></div>
                        </div></td>
                        <td class="px-4 py-3 text-slate-500">{{ $file->mime_type ?: '—' }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $fmtSize($file->size) }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $file->created_at?->format('M d, Y H:i') }}</td>
                        <td class="px-4 py-3 text-right"><div class="inline-flex items-center gap-1">
                            <button type="button" @click="renameFileOpen = true; renameFileAction = '{{ url('/media/files/' . $file->id) }}'; renameFileName = @js(pathinfo($file->name, PATHINFO_FILENAME))" class="p-1.5 text-slate-400 hover:text-indigo-600" title="Rename"><i data-lucide="edit-3" class="w-4 h-4"></i></button>
                            <button type="button" @click="confirmDelete('{{ url('/media/files/' . $file->id) }}', 'file', @js($file->name))" class="p-1.5 text-slate-400 hover:text-rose-600" title="Delete"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                        </div></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="rounded-2xl border border-dashed border-slate-300 dark:border-zinc-700 p-10 text-center">
            <i data-lucide="folder-open" class="w-8 h-8 mx-auto text-slate-300 mb-3"></i>
            <div class="text-sm font-semibold text-slate-600 dark:text-zinc-300">No files in this folder</div>
            <div class="text-xs text-slate-400 mt-1">Upload images or videos to this directory.</div>
        </div>
        @endif
    </div>

    <div x-show="selectedFolders.length + selectedFiles.length > 0" x-cloak class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 px-6 py-3.5 rounded-full shadow-2xl z-40 flex items-center gap-4 border-l-4 border-l-indigo-600">
        <span class="text-xs font-semibold"><span x-text="selectedFolders.length + selectedFiles.length"></span> items selected</span>
        <button type="button" @click="clearSelections()" class="text-xs font-semibold text-slate-500 hover:text-slate-700">Clear</button>
        <button type="button" @click="confirmBulkDelete()" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold">Delete Selected</button>
    </div>

    <div x-show="newFolderOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" @keydown.escape.window="newFolderOpen = false">
        <div class="relative w-full max-w-md bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4" @click.outside="newFolderOpen = false">
            <div class="flex items-center justify-between"><h3 class="text-base font-bold">Create New Folder</h3><button type="button" @click="newFolderOpen = false" class="text-slate-400"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" action="{{ url('/media/folders') }}" class="space-y-3">@csrf
                <input type="hidden" name="parent_id" value="{{ $folderId }}">
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Search &amp; Choose Short Drama Series</label>
                    <input type="text" x-model="seriesSearch" placeholder="Type a series name..." class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg">
                    <div x-show="seriesSearch.length > 0" x-cloak class="mt-1 max-h-40 overflow-y-auto bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg shadow-lg z-20 py-1 text-xs divide-y divide-slate-100/50 dark:divide-zinc-800/40">
                        <template x-for="s in @js($seriesList->map(fn ($s) => ['id' => $s->id, 'title' => $s->title])->values())" :key="s.id">
                            <button type="button" x-show="s.title.toLowerCase().includes(seriesSearch.toLowerCase())" @click="newFolderName = s.title; seriesSearch = ''" class="block w-full text-left px-3 py-1.5 hover:bg-slate-50 dark:hover:bg-zinc-800" x-text="s.title"></button>
                        </template>
                    </div>
                </div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Folder Name *</label><input name="name" x-model="newFolderName" required class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"></div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="newFolderOpen = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4">Create Folder</button></div>
            </form>
        </div>
    </div>

    <div x-show="renameFolderOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" @keydown.escape.window="renameFolderOpen = false">
        <div class="relative w-full max-w-md bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4" @click.outside="renameFolderOpen = false">
            <div class="flex items-center justify-between"><h3 class="text-base font-bold">Rename Folder</h3><button type="button" @click="renameFolderOpen = false" class="text-slate-400"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" :action="renameFolderAction" class="space-y-3">@csrf @method('PUT')
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Folder Name *</label><input name="name" x-model="renameFolderName" required class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"></div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="renameFolderOpen = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4">Rename</button></div>
            </form>
        </div>
    </div>

    <div x-show="uploadOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" @keydown.escape.window="uploadOpen = false">
        <div class="relative w-full max-w-md bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4" @click.outside="uploadOpen = false">
            <div class="flex items-center justify-between"><h3 class="text-base font-bold">Upload Media File</h3><button type="button" @click="uploadOpen = false" class="text-slate-400"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <p class="text-xs text-slate-500">Supports images and videos up to 512MB.</p>
            <form method="POST" action="{{ url('/media') }}" enctype="multipart/form-data" class="space-y-3">@csrf
                <input type="hidden" name="media_folder_id" value="{{ $folderId }}">
                @if(!$folderId)<p class="text-xs text-amber-600">Open a folder first, then upload files into it.</p>@endif
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">File *</label><input type="file" name="file" required class="text-xs text-slate-500 dark:text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-400"></div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="uploadOpen = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" @if(!$folderId) disabled @endif class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4 disabled:opacity-50">Upload Now</button></div>
            </form>
        </div>
    </div>

    <div x-show="bulkOpen" x-cloak class="fixed inset-0 z-50 flex items-start justify-center p-4 bg-slate-900/50 overflow-y-auto" @keydown.escape.window="bulkOpen = false">
        <div class="relative w-full max-w-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4 my-8" @click.outside="bulkOpen = false">
            <div class="flex items-center justify-between"><h3 class="text-base font-bold">Bulk Upload &amp; Naming Assistant</h3><button type="button" @click="bulkOpen = false" class="text-slate-400"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" action="{{ url('/media/bulk') }}" enctype="multipart/form-data" class="space-y-4">@csrf
                <input type="hidden" name="media_folder_id" value="{{ $folderId }}">
                <label class="block rounded-xl border-2 border-dashed border-slate-300 dark:border-zinc-700 p-8 text-center cursor-pointer hover:border-indigo-400 relative">
                    <input type="file" name="files[]" multiple accept="video/*,image/*" @change="handleFiles($event)" class="absolute inset-0 opacity-0 cursor-pointer">
                    <i data-lucide="upload-cloud" class="w-8 h-8 mx-auto text-slate-400 mb-2"></i>
                    <div class="text-sm font-semibold">Drag &amp; drop multiple files to start numbering assistant</div>
                    <div class="text-xs text-slate-400 mt-1">Supports bulk files up to 512MB each</div>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Prefix</label><input type="text" x-model="prefix" placeholder="episode" class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Start Number</label><input type="number" min="1" x-model.number="startNumber" class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"></div>
                    <div class="flex items-end"><button type="button" @click="applyBulkNames()" class="w-full px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold">Auto Apply Names</button></div>
                </div>
                <div x-show="bulkItems.length > 0" class="max-h-64 overflow-y-auto border border-slate-200 dark:border-zinc-800 rounded-xl divide-y divide-slate-100 dark:divide-zinc-800">
                    <template x-for="(item, index) in bulkItems" :key="index">
                        <div class="flex items-center gap-2 p-2.5 text-xs">
                            <div class="w-36 truncate text-slate-500" x-text="item.name"></div>
                            <input type="number" min="1" x-model.number="item.episode_number" @input="updateTargetName(index)" class="w-20 px-2 py-1 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded">
                            <input type="text" :name="`names[${index}]`" x-model="item.target_name" required class="flex-1 px-2 py-1 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded">
                            <button type="button" @click="removeBulkFile(index)" class="p-1 text-slate-400 hover:text-rose-600"><i data-lucide="x" class="w-4 h-4"></i></button>
                        </div>
                    </template>
                </div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="bulkOpen = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" @if(!$folderId) disabled @endif class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4 disabled:opacity-50">Start Uploading &amp; Renaming</button></div>
            </form>
        </div>
    </div>

    <div x-show="renameFileOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs" @keydown.escape.window="renameFileOpen = false">
        <div class="relative w-full max-w-md bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4" @click.outside="renameFileOpen = false">
            <div class="flex items-center justify-between"><h3 class="text-base font-bold">Rename File</h3><button type="button" @click="renameFileOpen = false" class="text-slate-400"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" :action="renameFileAction" class="space-y-3">@csrf @method('PUT')
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">File Name (Without Extension) *</label><input name="name" x-model="renameFileName" required class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"></div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="renameFileOpen = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-950 text-sm font-medium h-9 px-4">Rename</button></div>
            </form>
        </div>
    </div>

    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @keydown.escape.window="deleteModalOpen = false">
        <div class="relative w-full max-w-md bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4" @click.outside="deleteModalOpen = false">
            <h3 class="text-base font-bold">Confirm Delete</h3>
            <p class="text-sm text-slate-600 dark:text-zinc-300">Delete <span class="font-semibold" x-text="deleteItemName"></span>? <span x-show="deleteType === 'folder' || deleteType === 'bulk'" class="block mt-1 text-rose-500 font-medium">All contents inside will be permanently removed.</span></p>
            <div class="flex justify-end gap-2"><button type="button" @click="deleteModalOpen = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="button" @click="doDelete()" class="rounded-md bg-rose-600 hover:bg-rose-500 text-white text-sm font-medium h-9 px-4">Delete</button></div>
        </div>
    </div>
</div>
@endsection
