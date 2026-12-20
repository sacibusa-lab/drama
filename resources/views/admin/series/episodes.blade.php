@extends('layouts.admin')
@section('title', 'Episodes - ' . $series->title . ' - ' . $appName)
@section('content')
@php
    $allEpisodeIds = $episodes->pluck('id')->values();
    $qualities = ['360p', '480p', '720p', '1080p'];
@endphp
<div x-data="{
    selectedEpisodes: [],
    allEpisodeIds: @js($allEpisodeIds),
    showDeleteConfirm: false,
    openImport: false,
    selectedFolderId: '',
    files: [],
    loading: false,
    errorMessage: '',
    diagnostics: null,
    hasScanned: false,
    scanFolder() {
        if (!this.selectedFolderId) return;
        this.loading = true;
        this.errorMessage = '';
        this.diagnostics = null;
        this.files = [];
        this.hasScanned = false;
        fetch('/media/folders/' + this.selectedFolderId + '/scan?series_id=' + {{ $series->id }})
            .then(res => { if (!res.ok) throw new Error('HTTP Error ' + res.status + ': ' + res.statusText); return res.json(); })
            .then(data => {
                this.diagnostics = data.diagnostics || null;
                this.files = (data.files || []).map(f => ({ name: f.name, file_path: f.file_path, episode_number: f.episode_number, quality: '1080p', selected: !f.is_imported, is_imported: f.is_imported }));
                this.loading = false;
                this.hasScanned = true;
            })
            .catch(err => { this.errorMessage = err.message || 'Failed to connect to the server.'; this.loading = false; this.hasScanned = true; });
    },
    toggleEpisode(id) {
        if (this.selectedEpisodes.includes(id)) this.selectedEpisodes = this.selectedEpisodes.filter(x => x !== id);
        else this.selectedEpisodes.push(id);
    },
    toggleAll() {
        if (this.selectedEpisodes.length === this.allEpisodeIds.length) this.selectedEpisodes = [];
        else this.selectedEpisodes = [...this.allEpisodeIds];
    },
    isAllSelected() {
        return this.allEpisodeIds.length > 0 && this.selectedEpisodes.length === this.allEpisodeIds.length;
    }
}" class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Series / {{ $series->title }} / Episodes</div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Episodes Management</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Manage video qualities, links, embeds, and uploads for: <span class="font-semibold text-slate-700 dark:text-zinc-200">{{ $series->title }}</span></p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ url('/series/' . $series->id) }}" class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-100 hover:bg-slate-200/80 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4"><i data-lucide="arrow-left" class="w-4 h-4"></i>Back to Series</a>
            <button type="button" @click="openImport = true" class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-100 hover:bg-slate-200/80 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4"><i data-lucide="folder-input" class="w-4 h-4"></i>Import from Media Folder</button>
            <a href="{{ url('/series/' . $series->id . '/episodes/bulk') }}" class="inline-flex items-center justify-center gap-2 rounded-md bg-slate-100 hover:bg-slate-200/80 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4"><i data-lucide="layers" class="w-4 h-4"></i>Bulk Upload</a>
            <a href="{{ url('/series/' . $series->id . '/episodes/create') }}" class="inline-flex items-center justify-center gap-2 rounded-md bg-zinc-900 hover:bg-zinc-900/90 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4"><i data-lucide="plus-circle" class="w-4 h-4"></i>Add Episode</a>
        </div>
    </div>

    <div x-show="openImport" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto" @keydown.escape.window="openImport = false">
        <div class="w-full max-w-3xl bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4 my-8" @click.outside="openImport = false">
            <div class="flex items-start justify-between gap-4">
                <div><h3 class="text-base font-bold text-slate-900 dark:text-zinc-100">Import Episodes from Storage Folder</h3><p class="text-xs text-slate-500 mt-1">Scan a server media folder and import detected video files as episodes.</p></div>
                <button type="button" @click="openImport = false; files = [];" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="space-y-3">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-zinc-400">Select Media Folder</label>
                <div class="flex gap-2">
                    <select x-model="selectedFolderId" @change="hasScanned = false; errorMessage = ''; diagnostics = null; files = [];" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs">
                        <option value="">-- Choose folder from storage --</option>
                        @foreach($folders as $folder)<option value="{{ $folder->id }}">/{{ $folder->name }}</option>@endforeach
                    </select>
                    <button type="button" @click="scanFolder()" :disabled="!selectedFolderId" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold rounded-lg flex items-center gap-1.5"><i data-lucide="search" class="w-3.5 h-3.5"></i>Scan Folder</button>
                </div>
            </div>
            <div x-show="errorMessage" x-cloak class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 p-3 text-xs text-rose-600 dark:text-rose-400"><strong>Scan Failed:</strong> <span x-text="errorMessage"></span></div>
            <div x-show="loading" class="py-10 text-center text-xs text-slate-500"><i data-lucide="loader-2" class="w-6 h-6 mx-auto mb-2 animate-spin"></i>Scanning folder for video assets...</div>
            <form x-show="files.length > 0 && !loading" x-cloak method="POST" action="{{ url('/series/' . $series->id . '/episodes/import') }}" class="space-y-4">
                @csrf
                <div class="max-h-80 overflow-y-auto border border-slate-200 dark:border-zinc-800 rounded-xl">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-zinc-800/80 border-b border-slate-200 dark:border-zinc-800 text-[11px] uppercase text-slate-500"><tr>
                            <th class="px-3 py-2.5 w-10 text-center">Sync</th><th class="px-3 py-2.5">File Name</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5 w-24">Episode No.</th><th class="px-3 py-2.5 w-28">Quality</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                            <template x-for="(file, index) in files" :key="file.file_path">
                                <tr>
                                    <td class="px-3 py-2.5 text-center"><input type="checkbox" x-model="file.selected" :disabled="file.is_imported" class="rounded"></td>
                                    <td class="px-3 py-2.5 font-mono text-[11px] text-slate-600 dark:text-zinc-300" x-text="file.name"></td>
                                    <td class="px-3 py-2.5"><span x-show="file.is_imported" class="rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 px-2 py-0.5 text-[10px] font-semibold">Imported</span><span x-show="!file.is_imported" class="rounded-full bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 px-2 py-0.5 text-[10px] font-semibold">New</span></td>
                                    <td class="px-3 py-2.5"><input type="hidden" :name="file.selected ? `episodes[${index}][file_path]` : ''" :value="file.file_path"><input type="number" :name="file.selected ? `episodes[${index}][episode_number]` : ''" x-model.number="file.episode_number" :required="file.selected" class="w-full px-2 py-1 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded text-xs"></td>
                                    <td class="px-3 py-2.5"><select :name="file.selected ? `episodes[${index}][quality]` : ''" x-model="file.quality" :disabled="!file.selected" class="w-full px-2 py-1 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded text-xs">@foreach($qualities as $q)<option value="{{ $q }}">{{ $q }}</option>@endforeach</select></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="openImport = false; files = [];" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4">Cancel</button>
                    <button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4">Import Selected Files</button>
                </div>
            </form>
            <div x-show="hasScanned && files.length === 0 && !loading && selectedFolderId && !errorMessage" x-cloak class="py-10 text-center text-xs text-slate-500">
                <i data-lucide="video-off" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                <div class="font-semibold text-slate-600 dark:text-zinc-300">No video files found in this folder</div>
                <div class="mt-1">Upload .mp4, .mkv, or .mov files to this storage folder and scan again.</div>
            </div>
            <div x-show="diagnostics" x-cloak class="rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-4 text-xs space-y-1.5">
                <div class="font-bold uppercase tracking-wider text-[10px] text-slate-500 mb-2">Scan Diagnostics Report</div>
                <div class="flex justify-between"><span class="text-slate-500">Folder Name:</span><span class="font-semibold" x-text="diagnostics?.folder_name"></span></div>
                <div class="flex justify-between"><span class="text-slate-500">Folder ID:</span><span class="font-mono" x-text="diagnostics?.folder_id"></span></div>
                <div class="flex justify-between"><span class="text-slate-500">Total Files Found:</span><span class="font-semibold" x-text="diagnostics?.total_files"></span></div>
                <div class="flex justify-between"><span class="text-slate-500">Video Matches:</span><span class="font-semibold text-emerald-600" x-text="diagnostics?.video_matches"></span></div>
                <template x-if="diagnostics?.non_video_files?.length"><div class="pt-2 border-t border-slate-200 dark:border-zinc-800"><div class="text-[10px] uppercase font-semibold text-slate-500 mb-1">Non-Video Files Ignored (Up to 10 items):</div><div class="space-y-1 font-mono text-[10px] text-slate-400"><template x-for="f in diagnostics.non_video_files" :key="f"><div class="truncate" x-text="f"></div></template></div></div></template>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ url('/series/' . $series->id . '/episodes') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-xl p-4 flex flex-wrap items-end gap-3">
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Search</label><input type="number" name="search" value="{{ request('search') }}" placeholder="Search Episode Number..." class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg w-48"></div>
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Quality</label><select name="quality" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"><option value="all">All Qualities</option>@foreach($qualities as $q)<option value="{{ $q }}" @selected(request('quality') === $q)>{{ $q }}</option>@endforeach</select></div>
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Source Type</label><select name="source_type" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"><option value="all">All Source Types</option><option value="upload" @selected(request('source_type') === 'upload')>Upload / Local File</option><option value="url" @selected(request('source_type') === 'url')>Direct URL</option><option value="embed" @selected(request('source_type') === 'embed')>Embed Code</option></select></div>
        <button type="submit" class="py-2 px-3 text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg flex items-center justify-center gap-1.5"><i data-lucide="filter" class="w-3.5 h-3.5"></i>Filter Episodes</button>
        <div class="ml-auto text-xs text-slate-500">Total: <span class="font-semibold text-slate-700 dark:text-zinc-300">{{ $totalEpisodes }}</span> episodes</div>
    </form>

    <form id="episodeBulkForm" method="POST" action="{{ url('/series/' . $series->id . '/episodes/bulk-destroy') }}" class="mb-4 flex items-center justify-between p-3 bg-rose-50/50 dark:bg-rose-950/10 border border-rose-100 dark:border-rose-900/60 rounded-xl" x-show="selectedEpisodes.length > 0" x-cloak>
        @csrf
        <span class="text-xs font-semibold text-rose-600 dark:text-rose-400"><span x-text="selectedEpisodes.length"></span> episodes selected for deletion</span>
        <template x-for="id in selectedEpisodes" :key="id"><input type="hidden" name="episode_ids[]" :value="id"></template>
        <button type="button" @click="showDeleteConfirm = true" class="inline-flex items-center gap-1.5 rounded-md bg-red-600 hover:bg-red-500 text-white text-sm font-medium h-9 px-4"><i data-lucide="trash-2" class="w-4 h-4"></i>Delete Selected</button>
    </form>

    <div class="w-full overflow-x-auto border border-slate-200 dark:border-zinc-800 rounded-xl bg-white dark:bg-zinc-900 shadow-2xs">
        <table class="w-full text-left text-xs border-collapse">
            <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[11px] font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">
                <tr>
                    <th class="px-4 py-3.5 w-12 text-center"><input type="checkbox" :checked="isAllSelected()" @change="toggleAll()" class="rounded w-3.5 h-3.5 cursor-pointer"></th>
                    <th class="px-4 py-3.5">Episode</th>
                    <th class="px-4 py-3.5">Video Quality</th>
                    <th class="px-4 py-3.5">Source Type</th>
                    <th class="px-4 py-3.5">Url / Path / Embed</th>
                    <th class="px-4 py-3.5">Created At</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60 text-slate-700 dark:text-zinc-300">
                @forelse($episodes as $episode)
                <tr class="hover:bg-slate-50/80 dark:hover:bg-zinc-800/40 transition-colors" :class="selectedEpisodes.includes({{ $episode->id }}) ? 'bg-indigo-50/10 dark:bg-indigo-950/5' : ''">
                    <td class="px-4 py-4 text-center"><input type="checkbox" :checked="selectedEpisodes.includes({{ $episode->id }})" @change="toggleEpisode({{ $episode->id }})" class="rounded w-3.5 h-3.5 cursor-pointer"></td>
                    <td class="px-4 py-4 font-bold text-sm text-slate-900 dark:text-zinc-100">Episode {{ $episode->number }}@if($episode->title)<div class="text-[10px] font-normal text-slate-400 mt-0.5">{{ $episode->title }}</div>@endif</td>
                    <td class="px-4 py-4"><span class="px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 font-semibold border border-indigo-200 dark:border-indigo-800/40 text-[10px]">{{ $episode->quality ?: '1080p' }}</span></td>
                    <td class="px-4 py-4"><span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 font-semibold border border-slate-200 dark:border-zinc-700/60 text-[10px] capitalize">{{ $episode->source_type ?: 'upload' }}</span></td>
                    <td class="px-4 py-4 font-mono text-[11px] max-w-xs text-slate-500"><div class="space-y-1">@if($episode->video_path)<div class="truncate" title="{{ $episode->video_path }}"><span class="font-bold text-slate-600 dark:text-zinc-400">{{ $episode->quality ?: '1080p' }}:</span> {{ $episode->video_path }}</div>@elseif($episode->video_url)<div class="truncate" title="{{ $episode->video_url }}"><span class="font-bold text-slate-600 dark:text-zinc-400">{{ $episode->quality ?: '1080p' }}:</span> {{ $episode->video_url }}</div>@elseif($episode->embed_code)<div class="truncate" title="{{ strip_tags($episode->embed_code) }}"><span class="font-bold text-slate-600 dark:text-zinc-400">{{ $episode->quality ?: '1080p' }}:</span> {{ Str::limit(strip_tags($episode->embed_code), 80) }}</div>@endif</div></td>
                    <td class="px-4 py-4 text-slate-500">{{ $episode->created_at?->format('M d, Y H:i') }}</td>
                    <td class="px-4 py-4 text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ url('/series/' . $series->id . '/episodes/' . $episode->id . '/edit') }}" class="p-1.5 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400" title="Edit"><i data-lucide="edit-3" class="w-4 h-4"></i></a>
                            <form method="POST" action="{{ url('/series/' . $series->id . '/episodes/' . $episode->id) }}" class="inline" onsubmit="return confirm('Delete episode {{ $episode->number }}?')">@csrf @method('DELETE')<button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 dark:hover:text-rose-400" title="Delete"><i data-lucide="trash-2" class="w-4 h-4"></i></button></form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">No episodes found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($episodes->hasPages())
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
        <div>Showing <span class="font-semibold">{{ $episodes->firstItem() }}</span> to <span class="font-semibold">{{ $episodes->lastItem() }}</span> of <span class="font-semibold">{{ $episodes->total() }}</span> results</div>
        {{ $episodes->links() }}
    </div>
    @endif

    <div x-show="showDeleteConfirm" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @keydown.escape.window="showDeleteConfirm = false">
        <div class="w-full max-w-md bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4" @click.outside="showDeleteConfirm = false">
            <h3 class="text-base font-bold text-slate-900 dark:text-zinc-100">Confirm Delete</h3>
            <p class="text-sm text-slate-600 dark:text-zinc-300">Are you sure you want to delete selected episodes? This action is permanent and cannot be undone.</p>
            <div class="flex items-center justify-end gap-2">
                <button type="button" @click="showDeleteConfirm = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4">Cancel</button>
                <button type="button" @click="document.getElementById('episodeBulkForm').submit()" class="rounded-md bg-red-600 hover:bg-red-500 text-white text-sm font-medium h-9 px-4">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection
