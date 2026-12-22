@extends('layouts.admin')
@section('title', 'Media File Manager - ' . $appName)
@section('content')
@php
    $fmtBytes = function ($bytes) {
        $bytes = (float) $bytes;
        if ($bytes <= 0) return '0 Bytes';
        $sizes = ['Bytes', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($sizes) - 1);
        return round($bytes / pow(1024, $i), 2) . ' ' . $sizes[$i];
    };
@endphp
<div x-data="{
        renameFolderId: null,
        renameFolderName: '',
        renameFileId: null,
        renameFileName: '',
        videoUrl: '',
        videoName: '',
        openPlayVideo: false,
        selectedFolders: [],
        selectedFiles: [],
        allFolderIds: {{ json_encode($allFolderIds) }},
        allFileIds: {{ json_encode($allFileIds) }},
        get totalSelected() {
            return this.selectedFolders.length + this.selectedFiles.length;
        },
        toggleFolder(id) {
            if (this.selectedFolders.includes(id)) {
                this.selectedFolders = this.selectedFolders.filter(x => x !== id);
            } else {
                this.selectedFolders.push(id);
            }
        },
        toggleFile(id) {
            if (this.selectedFiles.includes(id)) {
                this.selectedFiles = this.selectedFiles.filter(x => x !== id);
            } else {
                this.selectedFiles.push(id);
            }
        },
        clearSelections() {
            this.selectedFolders = [];
            this.selectedFiles = [];
        },
        selectAll() {
            if (this.selectedFolders.length === this.allFolderIds.length && this.selectedFiles.length === this.allFileIds.length) {
                this.clearSelections();
            } else {
                this.selectedFolders = [...this.allFolderIds];
                this.selectedFiles = [...this.allFileIds];
            }
        },
        selectOnlyFolders() {
            this.selectedFolders = [...this.allFolderIds];
            this.selectedFiles = [];
        },
        selectOnlyFiles() {
            this.selectedFolders = [];
            this.selectedFiles = [...this.allFileIds];
        },
        deleteModalOpen: false,
        deleteActionUrl: '',
        deleteItemType: 'file',
        deleteItemName: '',
        confirmDelete(url, type, name) {
            this.deleteActionUrl = url;
            this.deleteItemType = type;
            this.deleteItemName = name;
            this.deleteModalOpen = true;
        }
    }" class="space-y-6">
        <!-- Breadcrumbs & Directory Path Navigation -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-zinc-400">
                <a href="{{ url('/media') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 font-medium">Root</a>
                @if($currentFolder)
                @php
                    $crumbChain = [];
                    $crumb = $currentFolder;
                    while ($crumb) { array_unshift($crumbChain, $crumb); $crumb = $crumb->parent_id ? \App\Models\MediaFolder::find($crumb->parent_id) : null; }
                @endphp
                @foreach($crumbChain as $crumbFolder)
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                <a href="{{ url('/media?folder_id=' . $crumbFolder->id) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 font-medium last:font-bold last:text-slate-800 dark:last:text-zinc-200"> {{ $crumbFolder->name }} </a>
                @endforeach
                @endif
            </div>

            <div class="flex flex-wrap gap-2 sm:flex-nowrap sm:items-center sm:justify-end w-full sm:w-auto">
                @if($currentFolder)
                <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs border-indigo-200 text-indigo-700 hover:bg-indigo-50 dark:border-zinc-800 dark:text-zinc-300 w-full sm:w-auto whitespace-nowrap justify-center" @click="$dispatch('open-sync-series')">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Sync to Series</span>
                </button>
                @endif
                <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300 w-full sm:w-auto whitespace-nowrap justify-center" @click="$dispatch('open-create-folder')">
        <i data-lucide="folder-plus" class="w-4 h-4"></i>        <span>New Folder</span>
    </button>
                <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs w-full sm:w-auto whitespace-nowrap justify-center" @click="$dispatch('open-bulk-upload')">
        <i data-lucide="layers" class="w-4 h-4"></i>        <span>Bulk Upload Assistant</span>
    </button>
                <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs w-full sm:w-auto whitespace-nowrap justify-center" @click="$dispatch('open-single-upload')">
        <i data-lucide="upload-cloud" class="w-4 h-4"></i>        <span>Upload File</span>
    </button>
            </div>
        </div>

        <!-- System Alerts & Upload Errors -->

        <!-- Folder Header info & Directory Search -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-100 dark:border-zinc-800/80">
            <div>
                @if($currentFolder)
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100"> {{ $currentFolder->name }} </h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1"> Managing items inside {{ $currentFolder->name }} </p>
                @else
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">
                    Media &amp; File Storage
                </h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">
                    Upload images, episode clips, banners, and digital assets.
                </p>
                @endif
            </div>

            <!-- Search Input Form -->
            <form method="GET" action="{{ url('/media') }}" class="relative flex items-center max-w-xs w-full">
                <input type="hidden" name="folder_id" value="{{ $folderId }}" />
                <i data-lucide="search" class="absolute left-3 w-4 h-4 text-slate-400"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search in this directory..."
                    class="w-full pl-9 pr-8 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs"
                />
                @if($search !== '')
                <a href="{{ url('/media?folder_id=' . $folderId) }}" class="absolute right-2.5 p-0.5 text-slate-400 hover:text-slate-650 transition-colors">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </a>
                @endif
            </form>
        </div>

        <!-- Grid layout: Folders & Files -->
        <div class="space-y-6">
            <!-- Selection Controls Bar -->
            @if($folders->isNotEmpty() || $files->isNotEmpty())
            <div class="flex items-center pb-2 border-b border-slate-100 dark:border-zinc-800/60">
                <div class="relative" x-data="{ open: false }">
                    <!-- Premium Selection Button -->
                    <button
                        type="button"
                        @click="open = !open"
                        class="flex items-center gap-2 px-3 py-1.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 hover:bg-slate-100 dark:hover:bg-zinc-900 rounded-lg text-xs font-semibold text-slate-700 dark:text-zinc-300 transition-colors shadow-2xs"
                    >
                        <input
                            type="checkbox"
                            :checked="allFolderIds.length > 0 && selectedFolders.length === allFolderIds.length && selectedFiles.length === allFileIds.length"
                            @click.stop
                            @change="selectAll()"
                            class="rounded border-slate-300 dark:border-zinc-800 text-indigo-600 focus:ring-indigo-500 w-3.5 h-3.5 cursor-pointer"
                        />
                        <span>Selection Options</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
                    </button>

                    <!-- Dropdown Menu -->
                    <div
                        x-show="open"
                        @click.outside="open = false"
                        x-cloak
                        class="absolute left-0 mt-1.5 w-52 bg-white dark:bg-zinc-900 rounded-xl shadow-lg border border-slate-200 dark:border-zinc-800 z-30 py-1 text-xs font-medium"
                    >
                        <button type="button" @click="selectAll(); open = false;" class="w-full text-left px-3.5 py-2 hover:bg-slate-50 dark:hover:bg-zinc-800/50 text-slate-700 dark:text-zinc-300 flex items-center gap-2 transition-colors">
                            <i data-lucide="check-square" class="w-4 h-4 text-indigo-500"></i>
                            <span>Select All Items</span>
                        </button>
                        <button type="button" @click="selectOnlyFolders(); open = false;" class="w-full text-left px-3.5 py-2 hover:bg-slate-50 dark:hover:bg-zinc-800/50 text-slate-700 dark:text-zinc-300 flex items-center gap-2 transition-colors">
                            <i data-lucide="folder" class="w-4 h-4 text-amber-500"></i>
                            <span>Select Folders Only</span>
                        </button>
                        <button type="button" @click="selectOnlyFiles(); open = false;" class="w-full text-left px-3.5 py-2 hover:bg-slate-50 dark:hover:bg-zinc-800/50 text-slate-700 dark:text-zinc-300 flex items-center gap-2 transition-colors">
                            <i data-lucide="file-text" class="w-4 h-4 text-indigo-500"></i>
                            <span>Select Files Only</span>
                        </button>
                        <div class="border-t border-slate-100 dark:border-zinc-800/60 my-1"></div>
                        <button type="button" @click="clearSelections(); open = false;" class="w-full text-left px-3.5 py-2 hover:bg-slate-50 dark:hover:bg-zinc-800/50 text-rose-600 dark:text-rose-455 flex items-center gap-2 transition-colors">
                            <i data-lucide="square" class="w-4 h-4 text-rose-500"></i>
                            <span>Deselect All</span>
                        </button>
                    </div>
                </div>
            </div>
            @endif

            <!-- SUBFOLDERS SECTION -->
            @if($folders->isNotEmpty())
            <div>
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Folders</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    @foreach($folders as $folder)
                    <div class="linear-card linear-card-hover p-4 flex items-center justify-between group relative">
                        <!-- Folder Selection Checkbox -->
                        <div
                            :class="selectedFolders.includes({{ $folder->id }}) ? 'opacity-100' : 'opacity-0 group-hover:opacity-100 focus-within:opacity-100'"
                            class="absolute top-1.5 left-1.5 z-10 transition-opacity"
                        >
                            <input
                                type="checkbox"
                                :checked="selectedFolders.includes({{ $folder->id }})"
                                @click.stop="toggleFolder({{ $folder->id }})"
                                class="rounded border-slate-300 dark:border-zinc-850 text-indigo-600 focus:ring-indigo-500 w-3.5 h-3.5 cursor-pointer"
                            />
                        </div>
                        <a href="{{ url('/media?folder_id=' . $folder->id) }}" class="flex items-center gap-3 flex-1 min-w-0 pl-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/20 text-amber-500 flex items-center justify-center border border-amber-100 dark:border-amber-900/30">
                                <i data-lucide="folder" class="w-5 h-5 fill-current"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 dark:text-zinc-100 truncate" title="{{ $folder->name }}">
                                    {{ $folder->name }}
                                </div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $folder->items_count }} items
                                </div>
                            </div>
                        </a>

                        <!-- Folder Actions Dropdown -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click.prevent="open = !open" class="p-1 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200">
                                <i data-lucide="more-vertical" class="w-4 h-4"></i>
                            </button>

                            <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 mt-1 w-32 bg-white dark:bg-zinc-900 rounded-lg shadow-lg border border-slate-200 dark:border-zinc-800 z-10 py-1 text-xs">
                                <button
                                    @click="renameFolderId = '{{ $folder->id }}'; renameFolderName = @js($folder->name); $dispatch('open-rename-folder'); open = false;"
                                    class="w-full text-left px-3 py-1.5 hover:bg-slate-50 dark:hover:bg-zinc-800/50 flex items-center gap-2 text-slate-700 dark:text-zinc-300"
                                >
                                    <i data-lucide="edit-2" class="w-3.5 h-3.5"></i> Rename
                                </button>
                                <button
                                    type="button"
                                    @click="confirmDelete('{{ url('/media/folders/' . $folder->id) }}', 'folder', @js($folder->name)); open = false;"
                                    class="w-full text-left px-3 py-1.5 hover:bg-rose-50 dark:hover:bg-rose-950/20 flex items-center gap-2 text-rose-600 dark:text-rose-400"
                                >
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- FILES SECTION -->
            <div>
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Files</h3>
                @if($files->isNotEmpty())
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                    @foreach($files as $file)
                    @php
                        $ext = strtolower(pathinfo($file->name, PATHINFO_EXTENSION));
                        $isImage = str_starts_with((string) $file->mime_type, 'image') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true);
                        $isVideo = str_starts_with((string) $file->mime_type, 'video') || in_array($ext, ['mp4', 'mov', 'webm', 'mkv', 'm4v'], true);
                        $mime = $file->mime_type ?: ($isVideo ? 'video/mp4' : ($isImage ? 'image/' . $ext : 'application/octet-stream'));
                        $icon = $isVideo ? 'video' : ($isImage ? 'image' : 'file');
                        $streamUrl = media_stream_url($file->path);
                    @endphp
                    <div class="linear-card linear-card-hover p-3 flex flex-col justify-between group relative">
                        <!-- File Selection Checkbox -->
                        <div :class="selectedFiles.includes({{ $file->id }}) ? 'opacity-100' : 'opacity-0 group-hover:opacity-100 focus-within:opacity-100'" class="absolute top-2 left-2 z-10 transition-opacity" >
                            <input type="checkbox" :checked="selectedFiles.includes({{ $file->id }})" @click="toggleFile({{ $file->id }})" class="rounded border-slate-300 dark:border-zinc-800 text-indigo-600 focus:ring-indigo-500 w-3.5 h-3.5 cursor-pointer" />
                        </div>
                        <div class="aspect-square rounded-lg bg-slate-50 dark:bg-zinc-950 overflow-hidden flex items-center justify-center relative border border-slate-100 dark:border-zinc-900">
                            @if($isImage)
                            <img src="{{ $streamUrl }}" class="w-full h-full object-cover" />
                            @else
                            <div class="text-center p-4">
                                <div class="w-12 h-12 rounded-full bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mx-auto mb-2 border border-indigo-100 dark:border-indigo-900/30">
                                    <i data-lucide="{{ $icon }}" class="w-6 h-6"></i>
                                </div>
                                <span class="text-[9px] font-mono uppercase text-slate-400 block truncate max-w-[120px]" title="{{ $mime }}">{{ $mime }}</span>
                            </div>
                            @endif
                        </div>
                        <div class="mt-3">
                            <div class="text-xs font-semibold text-slate-900 dark:text-zinc-100 truncate" title="{{ $file->name }}">{{ $file->name }}</div>
                            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1">
                                <span>{{ $fmtBytes($file->size) }}</span>
                                <span>{{ $file->created_at?->format('M d') }}</span>
                            </div>
                        </div>
                        <div class="mt-3 pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between relative" x-data="{ open: false }">
                            <button type="button" onclick="navigator.clipboard.writeText('{{ $streamUrl }}'); alert('URL copied to clipboard!');" class="text-[10px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-1" >
                                <i data-lucide="copy" class="w-3 h-3"></i> Copy Link
                            </button>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="videoUrl = '{{ $streamUrl }}'; videoName = '{{ $file->name }}'; openPlayVideo = true;" class="p-1.5 text-indigo-650 hover:text-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-950/20 rounded-lg transition-colors flex items-center" title="Play Video" >
                                    <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i>
                                </button>
                                <!-- Actions Dropdown -->
                                <button @click.prevent="open = !open" class="p-1 text-slate-400 hover:text-slate-650 dark:hover:text-zinc-250">
                                    <i data-lucide="more-vertical" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 bottom-8 mt-1 w-32 bg-white dark:bg-zinc-900 rounded-lg shadow-lg border border-slate-200 dark:border-zinc-800 z-20 py-1 text-xs">
                                <button type="button" @click="renameFileId = '{{ $file->id }}'; renameFileName = '{{ pathinfo($file->name, PATHINFO_FILENAME) }}'; $dispatch('open-rename-file'); open = false;" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 dark:hover:bg-zinc-800/50 flex items-center gap-2 text-slate-700 dark:text-zinc-300 font-medium" >
                                    <i data-lucide="edit-2" class="w-3.5 h-3.5"></i> Rename
                                </button>
                                <button type="button" @click="confirmDelete('{{ url('/media/' . $file->id) }}', 'file', '{{ $file->name }}'); open = false;" class="w-full text-left px-3 py-1.5 hover:bg-rose-50 dark:hover:bg-rose-950/20 flex items-center gap-2 text-rose-600 dark:text-rose-450 font-medium" >
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="p-8 border border-dashed border-slate-200 dark:border-zinc-800 rounded-xl text-center">
                    <i data-lucide="files" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                    <h4 class="text-xs font-semibold text-slate-600 dark:text-zinc-400">No files in this folder</h4>
                    <p class="text-[10px] text-slate-400 mt-1">Upload images or videos to this directory.</p>
                </div>
                @endif
            </div>

        </div>

        <!-- CREATE FOLDER MODAL -->
        <div x-data="createFolderForm(window.seriesListData)" x-show="open" @open-create-folder.window="open = true; folderName = ''; searchQuery = '';" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-sm bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4">
                <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100 uppercase tracking-wider">Create New Folder</h3>
                <form method="POST" action="{{ url('/media/folders') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="parent_id" value="{{ $folderId }}" />

                    @if(!$currentFolder)
                    <div class="relative">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Search & Choose Short Drama Series</label>
                        <div class="relative">
                            <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-405"></i>
                            <input
                                type="text"
                                placeholder="Type to search series..."
                                x-model="searchQuery"
                                @focus="showDropdown = true"
                                @click.outside="showDropdown = false"
                                class="w-full pl-9 pr-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                            />
                        </div>
                        <div x-show="showDropdown && filteredSeries.length > 0" class="absolute left-0 right-0 mt-1 max-h-40 overflow-y-auto bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg shadow-lg z-20 py-1 text-xs divide-y divide-slate-100/50 dark:divide-zinc-800/40">
                            <template x-for="s in filteredSeries" :key="s.id">
                                <button
                                    type="button"
                                    @click="folderName = s.title; searchQuery = s.title; showDropdown = false;"
                                    class="w-full text-left px-3 py-2 hover:bg-indigo-50/50 hover:text-indigo-650 dark:hover:bg-indigo-950/20 dark:hover:text-indigo-400 text-slate-700 dark:text-zinc-300 transition-colors flex items-center gap-2 font-medium"
                                >
                                    <i data-lucide="film" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    <span x-text="s.title"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    @endif
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Folder Name *</label>
                        <input
                            type="text"
                            name="name"
                            required
                            x-model="folderName"
                            placeholder="e.g. Season 1"
                            class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="open = false">
                <span>Cancel</span>
    </button>
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <span>Create Folder</span>
    </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- RENAME FOLDER MODAL -->
        <div x-data="{ open: false }" x-show="open" @open-rename-folder.window="open = true" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-sm bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4">
                <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100 uppercase tracking-wider">Rename Folder</h3>
                <form method="POST" :action="`{{ url('/media/folders') }}/${renameFolderId}`" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Folder Name *</label>
                        <input
                            type="text"
                            name="name"
                            required
                            x-model="renameFolderName"
                            class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold text-slate-900 dark:text-zinc-100"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="open = false">
                <span>Cancel</span>
    </button>
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <span>Rename</span>
    </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- SINGLE UPLOAD MODAL -->
        <div x-data="{ open: false }" x-show="open" @open-single-upload.window="open = true" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-md bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4">
                <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100 uppercase tracking-wider">Upload Media File</h3>
                <form method="POST" action="{{ url('/media') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="media_folder_id" value="{{ $folderId }}" />

                    <div class="p-6 border-2 border-dashed border-slate-200 dark:border-zinc-800 rounded-xl text-center">
                        <i data-lucide="upload-cloud" class="w-8 h-8 text-indigo-500 mx-auto mb-2"></i>
                        <input type="file" name="file" required class="text-xs text-slate-500 dark:text-zinc-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-400" />
                        <p class="text-[10px] text-slate-400 mt-2">Supports images and videos up to 512MB.</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="open = false">
                <span>Cancel</span>
    </button>
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <span>Upload Now</span>
    </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- BULK UPLOAD & NAMING ASSISTANT MODAL -->
        <div x-data="bulkUploadAssistant()" x-show="open" x-ref="bulkUploadScroll" @open-bulk-upload.window="open = true; $nextTick(() => { $refs.bulkUploadScroll && ($refs.bulkUploadScroll.scrollTop = 0) })" x-cloak class="fixed inset-0 z-50 flex items-start justify-center p-4 bg-slate-900/50 overflow-y-auto">
            <!-- Styled notice popup (replaces browser alerts) -->
            <div x-show="popup.open" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60" @keydown.escape.window="popup.open = false">
                <div class="w-full max-w-md bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6" @click.outside="popup.open = false">
                    <div class="flex items-start gap-3">
                        <span class="shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-full" :class="popup.type === 'success' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600'">
                            <i :data-lucide="popup.type === 'success' ? 'check-circle-2' : 'alert-triangle'" class="w-5 h-5"></i>
                        </span>
                        <div class="min-w-0">
                            <h4 class="text-sm font-bold text-slate-900 dark:text-zinc-100" x-text="popup.title"></h4>
                            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400 leading-relaxed" x-text="popup.message"></p>
                        </div>
                    </div>
                    <ul x-show="popup.items.length" class="mt-4 max-h-40 overflow-y-auto space-y-1.5">
                        <template x-for="(it, i) in popup.items" :key="i">
                            <li class="text-xs px-3 py-2 rounded-lg bg-slate-50 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 break-words" x-text="it"></li>
                        </template>
                    </ul>
                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" x-show="popup.removeInvalid" @click="removeInvalid(); popup.open = false" class="px-3 py-2 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-slate-700 dark:text-zinc-200">Remove these files</button>
                        <button type="button" @click="popup.open = false" class="px-4 py-2 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white">OK</button>
                    </div>
                </div>
            </div>
            <div class="w-full max-w-4xl bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-6 my-8">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100 uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="layers" class="w-5 h-5 text-indigo-600"></i>
                        Bulk Upload & Naming Assistant
                    </h3>
                    <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
                </div>

                <div class="p-8 border-2 border-dashed border-slate-200 dark:border-zinc-800 bg-slate-50/50 dark:bg-zinc-950/20 hover:border-indigo-500 rounded-2xl flex flex-col items-center justify-center relative cursor-pointer">
                    <input type="file" multiple accept="video/*,image/*" @change="handleFiles" class="absolute inset-0 opacity-0 cursor-pointer" />
                    <div class="text-center">
                        <i data-lucide="upload-cloud" class="w-8 h-8 text-indigo-500 mx-auto mb-2"></i>
                        <span class="text-xs font-bold text-slate-700 dark:text-zinc-300">Drag & drop multiple files to start numbering assistant</span>
                        <span class="text-[10px] text-slate-400 block mt-1">Supports bulk files up to 512MB each</span>
                    </div>
                </div>

                <template x-if="files.length > 0">
                    <div class="space-y-4">
                        <div class="p-4 bg-indigo-50/50 dark:bg-indigo-950/10 border border-indigo-100 dark:border-indigo-900/40 rounded-xl grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                            <div>
                                <label class="block text-[10px] font-bold text-indigo-800 dark:text-indigo-400 uppercase mb-1">Auto Filename Prefix</label>
                                <input type="text" x-model="prefix" class="w-full px-3 py-1.5 text-xs bg-white dark:bg-zinc-900 border border-indigo-200 dark:border-indigo-800 rounded-lg text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-indigo-800 dark:text-indigo-400 uppercase mb-1">Starting Episode Number</label>
                                <input type="number" x-model.number="startNumber" min="1" class="w-full px-3 py-1.5 text-xs bg-white dark:bg-zinc-900 border border-indigo-200 dark:border-indigo-800 rounded-lg text-slate-900 dark:text-zinc-100 font-bold" />
                            </div>
                            <button type="button" @click="autoApplyNames()" class="py-2 px-3 text-xs bg-indigo-600 hover:bg-indigo-500 text-white font-semibold rounded-lg shadow-sm transition-colors flex items-center justify-center gap-1.5">
                                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i> Apply Auto-Numbering
                            </button>
                        </div>

                        <form method="POST" action="{{ url('/media/bulk') }}" enctype="multipart/form-data" @submit.prevent="handleFormSubmit($event)">
                            @csrf
                            <input type="hidden" name="media_folder_id" value="{{ $folderId }}" />

                            <div class="w-full overflow-x-auto border border-slate-200 dark:border-zinc-800 rounded-xl bg-white dark:bg-zinc-900">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">
                                        <tr>
                                            <th class="px-4 py-2.5 w-16 text-center">Status</th>
                                            <th class="px-4 py-2.5">Original File</th>
                                            <th class="px-4 py-2.5">Size</th>
                                            <th class="px-4 py-2.5 w-32">Numbering Verification *</th>
                                            <th class="px-4 py-2.5">Target Filename on Server *</th>
                                            <th class="px-4 py-2.5 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60">
                                        <template x-for="(item, index) in files" :key="index">
                                            <tr class="hover:bg-slate-50/50 dark:hover:bg-zinc-800/30" :class="{
                                                'bg-indigo-50/50 dark:bg-indigo-950/30': item.status === 'uploading',
                                                'bg-emerald-50/40 dark:bg-emerald-950/20': item.status === 'success',
                                                'bg-rose-50/40 dark:bg-rose-950/20': item.status === 'error',
                                                'bg-amber-50/60 dark:bg-amber-950/20': item.status === 'invalid'
                                            }">
                                                <td class="px-4 py-3 text-center">
                                                    <div class="inline-flex items-center justify-center" x-init="$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); })">
                                                        <template x-if="item.status === 'pending'">
                                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-400" title="Waiting in queue">
                                                                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                                            </span>
                                                        </template>
                                                        <template x-if="item.status === 'uploading'">
                                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-indigo-100 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400" title="Uploading now...">
                                                                <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i>
                                                            </span>
                                                        </template>
                                                        <template x-if="item.status === 'success'">
                                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400" title="Uploaded successfully">
                                                                <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                                                            </span>
                                                        </template>
                                                        <template x-if="item.status === 'invalid'">
                                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-100 dark:bg-amber-950 text-amber-600 dark:text-amber-400" :title="item.errorMsg">
                                                                <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                                                            </span>
                                                        </template>
                                                        <template x-if="item.status === 'error'">
                                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-rose-100 dark:bg-rose-950 text-rose-600 dark:text-rose-400" :title="item.errorMsg || 'Upload failed'">
                                                                <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                                            </span>
                                                        </template>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3 text-slate-700 dark:text-zinc-300 font-medium max-w-xs">
                                                    <div class="truncate" x-text="item.name"></div>
                                                    <div x-show="item.status === 'invalid' || item.status === 'error'" class="text-[10px] font-normal mt-0.5 whitespace-normal" :class="item.status === 'invalid' ? 'text-amber-600' : 'text-rose-600'" x-text="item.errorMsg"></div>
                                                </td>
                                                <td class="px-4 py-3 text-slate-400" x-text="formatBytes(item.size)"></td>
                                                <td class="px-4 py-3">
                                                    <input
                                                        type="number"
                                                        x-model.number="item.episode_number"
                                                        @input="updateTargetFilename(index)"
                                                        class="w-20 px-2 py-1 text-center bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg font-bold"
                                                    />
                                                </td>
                                                <td class="px-4 py-3">
                                                    <input
                                                        type="text"
                                                        :name="`names[${index}]`"
                                                        x-model="item.target_name"
                                                        required
                                                        class="w-full px-2 py-1 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold text-slate-900 dark:text-zinc-100 font-mono"
                                                    />
                                                </td>
                                                <td class="px-4 py-3 text-right">
                                                    <button type="button" @click="removeFile(index)" class="p-1 text-slate-400 hover:text-rose-500">
                                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <div class="flex items-center justify-end gap-3 mt-6 pt-4 border-t border-slate-100 dark:border-zinc-800">
                                <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="closeModal()">
                <span>Cancel</span>
    </button>
                                <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="upload-cloud" class="w-4 h-4"></i>        <span>Start Uploading & Renaming</span>
    </button>
                            </div>
                        </form>
                    </div>
                </template>
            </div>
        </div>

        <!-- FLOATING BULK ACTIONS TOOLBAR -->
        <div
            x-show="totalSelected > 0"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-4"
            x-cloak
            class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 px-6 py-3.5 rounded-full shadow-2xl z-40 flex items-center gap-4 border-l-4 border-l-indigo-650"
        >
            <span class="text-xs font-semibold text-slate-700 dark:text-zinc-300">
                <strong class="text-indigo-600 dark:text-indigo-400" x-text="totalSelected"></strong> items selected
            </span>
            <button type="button" @click="clearSelections()" class="text-xs text-slate-450 hover:text-slate-600 dark:hover:text-zinc-300 transition-colors font-medium">Clear</button>

            <form x-ref="bulkDestroyForm" method="POST" action="{{ url('/media/bulk-destroy') }}">
                @csrf
                <input type="hidden" name="media_folder_id" value="{{ $folderId }}" />

                <template x-for="id in selectedFolders" :key="'folder_' + id">
                    <input type="hidden" name="folder_ids[]" :value="id" />
                </template>

                <template x-for="id in selectedFiles" :key="'file_' + id">
                    <input type="hidden" name="file_ids[]" :value="id" />
                </template>

                <button
                    type="button"
                    @click="confirmDelete('', 'bulk', totalSelected + ' selected items')"
                    class="px-3.5 py-1.5 text-xs font-semibold bg-rose-600 hover:bg-rose-500 text-white rounded-lg shadow-sm flex items-center gap-1.5 transition-colors cursor-pointer"
                >
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Delete Selected
                </button>
            </form>
        </div>

        <!-- RENAME FILE MODAL -->
        <div x-data="{ open: false }" x-show="open" @open-rename-file.window="open = true" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-sm bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4">
                <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100 uppercase tracking-wider">Rename File</h3>
                <form method="POST" :action="`{{ url('/media') }}/${renameFileId}`" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">File Name (Without Extension) *</label>
                        <input
                            type="text"
                            name="name"
                            required
                            x-model="renameFileName"
                            class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs font-semibold text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="open = false">
                <span>Cancel</span>
    </button>
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <span>Rename</span>
    </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- DELETE CONFIRMATION MODAL -->
        <template x-teleport="body">
            <div
                x-show="deleteModalOpen"
                x-cloak
                @keydown.escape.window="deleteModalOpen = false"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
            >
                <div
                    @click.outside="deleteModalOpen = false"
                    class="w-full max-w-sm bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-5 space-y-4"
                >
                    <div class="flex items-start gap-3.5">
                        <div class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 shrink-0">
                            <i data-lucide="trash-2" class="w-5 h-5"></i>
                        </div>
                        <div class="space-y-1 min-w-0 flex-1">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100">
                                <span x-show="deleteItemType === 'file'">Delete File</span>
                                <span x-show="deleteItemType === 'folder'">Delete Folder</span>
                                <span x-show="deleteItemType === 'bulk'">Delete Selected Items</span>
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 leading-relaxed break-words">
                                Are you sure you want to delete <strong class="text-slate-800 dark:text-zinc-200 font-medium" x-text="deleteItemName"></strong>?
                                <span x-show="deleteItemType === 'folder' || deleteItemType === 'bulk'" class="block mt-1 text-rose-500 font-medium">All contents inside will be permanently removed.</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-zinc-800">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="deleteModalOpen = false">
                <span>Cancel</span>
    </button>

                        <template x-if="deleteItemType !== 'bulk'">
                            <form method="POST" :action="deleteActionUrl">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-red-600 hover:bg-red-600/90 text-white shadow-xs dark:bg-red-700 dark:hover:bg-red-700/90">
        <i data-lucide="trash-2" class="w-4 h-4"></i>        <span>Delete</span>
    </button>
                            </form>
                        </template>

                        <template x-if="deleteItemType === 'bulk'">
                            <button
                                type="button"
                                @click="$refs.bulkDestroyForm.submit(); deleteModalOpen = false;"
                                class="px-3.5 py-2 text-xs font-semibold bg-rose-600 hover:bg-rose-500 text-white rounded-lg shadow-sm flex items-center gap-1.5 transition-colors cursor-pointer"
                            >
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Delete
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <!-- HTML5 VIDEO PREVIEW MODAL -->
        <div x-show="openPlayVideo" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" @keydown.escape.window="openPlayVideo = false; $refs.videoPlayer.pause();" style="display: none;">
            <div class="w-full max-w-3xl bg-zinc-900 rounded-2xl shadow-2xl overflow-hidden border border-zinc-800 flex flex-col" @click.outside="openPlayVideo = false; $refs.videoPlayer.pause();">
                <!-- Modal Header -->
                <div class="px-5 py-3 border-b border-zinc-850 flex items-center justify-between bg-zinc-950/40">
                    <div class="flex items-center gap-2">
                        <i data-lucide="video" class="w-4 h-4 text-indigo-400"></i>
                        <span class="text-xs font-bold text-zinc-100 truncate max-w-md" x-text="videoName"></span>
                    </div>
                    <button type="button" @click="openPlayVideo = false; $refs.videoPlayer.pause();" class="text-zinc-400 hover:text-zinc-250 transition-colors">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <!-- Video Player Body -->
                <div class="bg-black aspect-video flex items-center justify-center relative">
                    <video
                        x-ref="videoPlayer"
                        :src="videoUrl"
                        controls
                        autoplay
                        class="w-full h-full max-h-[70vh] object-contain"
                    ></video>
                </div>
            </div>
        </div>

<!-- SYNC FOLDER TO SERIES MODAL -->
@if($currentFolder)
                <div x-data="{ 
            open: false,
            selectedSeriesId: '',
            searchQuery: '',
            showDropdown: false,
            series: window.seriesListData || [],
            files: [],
            loading: false,
            errorMessage: '',
            diagnostics: null,
            hasScanned: false,

            init() {
                // Auto match folder name to series
                const currentFolderName = '{{ $currentFolder?->name ?? '' }}';
                const matched = this.series.find(s => s.title.toLowerCase() === currentFolderName.toLowerCase() || s.title.toLowerCase().includes(currentFolderName.toLowerCase()));
                if (matched) {
                    this.selectedSeriesId = matched.id;
                    this.searchQuery = matched.title;
                    this.scanFolder();
                }
            },

            get filteredSeries() {
                if (!this.searchQuery) return this.series;
                return this.series.filter(s => s.title.toLowerCase().includes(this.searchQuery.toLowerCase()));
            },

            scanFolder() {
                if (!this.selectedSeriesId) return;
                this.loading = true;
                this.errorMessage = '';
                this.diagnostics = null;
                this.files = [];
                this.hasScanned = false;
                
                const folderId = '{{ $folderId }}';
                const url = '/media/folders/__FOLDER_ID__/scan'.replace('__FOLDER_ID__', folderId) + '?series_id=' + this.selectedSeriesId;
                
                fetch(url)
                    .then(res => {
                        if (!res.ok) {
                            throw new Error('HTTP Error ' + res.status + ': ' + res.statusText);
                        }
                        return res.json();
                    })
                    .then(data => {
                        this.diagnostics = data.diagnostics || null;
                        const fileList = data.files || [];
                        this.files = fileList.map(f => ({
                            name: f.name,
                            file_path: f.file_path,
                            episode_number: f.episode_number,
                            quality: '1080p',
                            selected: !f.is_imported,
                            is_imported: f.is_imported
                        }));
                        this.loading = false;
                        this.hasScanned = true;
                    })
                    .catch(err => {
                        console.error(err);
                        this.errorMessage = err.message || 'Failed to scan folder.';
                        this.loading = false;
                        this.hasScanned = true;
                    });
            }
        }" x-show="open" @open-sync-series.window="open = true" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto" @keydown.escape.window="open = false; files = [];">
            <div class="w-full max-w-3xl min-h-[280px] bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4 my-8" @click.outside="open = false; files = [];">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100 uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="refresh-cw" class="w-5 h-5 text-indigo-650 animate-spin"></i>
                        Sync Folder to Series Episodes
                    </h3>
                    <button type="button" @click="open = false; files = [];" class="text-slate-400 hover:text-slate-650"><i data-lucide="x" class="w-5 h-5"></i></button>
                </div>

                <div class="space-y-4">
                    <!-- Search & Choose Series -->
                    <div class="relative">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Target Short Drama Series</label>
                        <div class="flex gap-2">
                            <div class="relative flex-1">
                                <div class="relative flex items-center">
                                    <i data-lucide="search" class="absolute left-3 w-3.5 h-3.5 text-slate-400 pointer-events-none"></i>
                                    <input 
                                        type="text" 
                                        placeholder="Type to search series..." 
                                        x-model="searchQuery"
                                        @focus="showDropdown = true"
                                        @click.outside="showDropdown = false"
                                        class="w-full pl-9 pr-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                                    />
                                </div>
                                <div x-show="showDropdown && filteredSeries.length > 0" class="absolute left-0 right-0 mt-1 max-h-40 overflow-y-auto bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg shadow-lg z-35 py-1 text-xs divide-y divide-slate-100/50 dark:divide-zinc-800/40">
                                    <template x-for="s in filteredSeries" :key="s.id">
                                        <button 
                                            type="button" 
                                            @click="selectedSeriesId = s.id; searchQuery = s.title; showDropdown = false; scanFolder();"
                                            class="w-full text-left px-3 py-2 hover:bg-indigo-50/50 hover:text-indigo-650 dark:hover:bg-indigo-950/20 dark:hover:text-indigo-400 text-slate-700 dark:text-zinc-300 transition-colors flex items-center gap-2 font-medium"
                                        >
                                            <i data-lucide="film" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                            <span x-text="s.title"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <button type="button" @click="scanFolder()" :disabled="!selectedSeriesId" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold rounded-lg flex items-center gap-1.5 transition-colors shrink-0">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="loading ? 'animate-spin' : ''"></i> Scan Folder
                            </button>
                        </div>
                    </div>

                    <!-- Error Alert -->
                    <div x-show="errorMessage" class="p-3.5 bg-rose-50 border border-rose-250 rounded-lg text-rose-700 text-xs font-semibold flex items-start gap-2" x-cloak>
                        <i data-lucide="alert-circle" class="w-4 h-4 mt-0.5 shrink-0"></i>
                        <div>
                            <div>Scan Failed:</div>
                            <div class="font-mono text-[10px] mt-1 text-rose-600" x-text="errorMessage"></div>
                        </div>
                    </div>

                    <!-- Loader -->
                    <div x-show="loading" class="py-8 text-center" x-cloak>
                        <i data-lucide="loader-2" class="w-8 h-8 text-indigo-500 animate-spin mx-auto"></i>
                        <p class="text-xs text-slate-400 mt-2">Scanning folder for video assets...</p>
                    </div>

                    <!-- Import Form -->
                    <form method="POST" :action="`{{ url('/series') }}/${selectedSeriesId}/episodes/import`" x-show="files.length > 0 && !loading" class="space-y-4" x-cloak>
                        @csrf                        <div class="border border-slate-200 dark:border-zinc-800 rounded-xl overflow-hidden max-h-80 overflow-y-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead class="bg-slate-50 dark:bg-zinc-900 border-b border-slate-200 dark:border-zinc-800 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                    <tr>
                                        <th class="px-4 py-3 w-12 text-center">Sync</th>
                                        <th class="px-4 py-3">File Name</th>
                                        <th class="px-4 py-3 w-32">Status</th>
                                        <th class="px-4 py-3 w-28">Episode No.</th>
                                        <th class="px-4 py-3 w-32">Quality</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60 font-medium text-slate-700 dark:text-zinc-300">
                                    <template x-for="(file, index) in files" :key="index">
                                        <tr class="hover:bg-slate-50/50 dark:hover:bg-zinc-800/30" :class="!file.selected ? 'opacity-60 bg-slate-50/30 dark:bg-zinc-900/10' : ''">
                                            <td class="px-4 py-2.5 text-center">
                                                <input 
                                                    type="checkbox" 
                                                    x-model="file.selected" 
                                                    :disabled="file.is_imported"
                                                    class="rounded border-slate-350 dark:border-zinc-800 text-indigo-600 focus:ring-indigo-500 w-3.5 h-3.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                                />
                                            </td>
                                            <td class="px-4 py-2.5 truncate max-w-xs font-mono text-[11px]" :class="!file.selected ? 'line-through text-slate-400' : ''" x-text="file.name"></td>
                                            <td class="px-4 py-2.5">
                                                <span x-show="file.is_imported" class="px-2 py-0.5 text-[9px] bg-slate-100 dark:bg-zinc-800 text-slate-450 dark:text-zinc-500 rounded font-semibold" x-cloak>Imported</span>
                                                <span x-show="!file.is_imported" class="px-2 py-0.5 text-[9px] bg-indigo-50 dark:bg-indigo-950/30 text-indigo-600 dark:text-indigo-400 rounded font-semibold" x-cloak>New</span>
                                            </td>
                                            <td class="px-4 py-2.5">
                                                <input 
                                                    type="hidden" 
                                                    :name="file.selected ? `episodes[${index}][file_path]` : ''" 
                                                    :value="file.file_path" 
                                                />
                                                <input 
                                                    type="number" 
                                                    :name="file.selected ? `episodes[${index}][episode_number]` : ''" 
                                                    x-model.number="file.episode_number" 
                                                    :required="file.selected" 
                                                    :disabled="!file.selected"
                                                    class="w-20 px-2 py-1 text-center bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg font-bold disabled:opacity-50 disabled:bg-slate-100"
                                                />
                                            </td>
                                            <td class="px-4 py-2.5">
                                                <select 
                                                    :name="file.selected ? `episodes[${index}][quality]` : ''" 
                                                    x-model="file.quality"
                                                    :disabled="!file.selected"
                                                    class="w-full px-2 py-1 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-xs disabled:opacity-50"
                                                >
                                                    <option value="360p">360p</option>
                                                    <option value="480p">480p</option>
                                                    <option value="720p">720p</option>
                                                    <option value="1080p">1080p</option>
                                                </select>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-zinc-800/80">
                            <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="open = false; files = [];">
                <span>Cancel</span>
    </button>
                            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="refresh-cw" class="w-4 h-4"></i>        <span>Sync Selected Episodes</span>
    </button>
                        </div>
                    </form>

                    <!-- Empty state -->
                    <div x-show="hasScanned && files.length === 0 && !loading && selectedSeriesId && !errorMessage" class="p-8 border border-dashed border-slate-200 dark:border-zinc-850 rounded-xl text-center" x-cloak>
                        <i data-lucide="video-off" class="w-8 h-8 text-slate-350 mx-auto mb-2"></i>
                        <h4 class="text-xs font-semibold text-slate-650 dark:text-zinc-400">No video files found in this folder</h4>
                        <p class="text-[10px] text-slate-450 mt-1">Upload .mp4, .mkv, or .mov files to this storage folder and scan again.</p>

                        <!-- Diagnostics Details -->
                        <div class="mt-6 p-4 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800/80 rounded-xl space-y-3 text-xs text-left max-w-xl mx-auto" x-show="diagnostics" x-cloak>
                            <div class="font-bold text-slate-700 dark:text-zinc-300 flex items-center gap-1.5 border-b border-slate-200/50 dark:border-zinc-800 pb-1.5">
                                <i data-lucide="info" class="w-4 h-4 text-indigo-550 animate-bounce"></i>
                                Scan Diagnostics Report
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-[11px] text-slate-500 dark:text-zinc-400">
                                <div>Folder Name: <span class="font-semibold text-slate-800 dark:text-zinc-200" x-text="diagnostics?.folder_name"></span></div>
                                <div>Folder ID: <span class="font-semibold text-slate-800 dark:text-zinc-200" x-text="diagnostics?.folder_id"></span></div>
                                <div>Total Files Found: <span class="font-semibold text-slate-800 dark:text-zinc-200" x-text="diagnostics?.total_files_count"></span></div>
                                <div>Video Matches: <span class="font-semibold text-slate-800 dark:text-zinc-200" x-text="diagnostics?.matched_count"></span></div>
                            </div>
                            
                            <template x-if="diagnostics && diagnostics.ignored_files && diagnostics.ignored_files.length > 0">
                                <div class="space-y-1.5 pt-2 border-t border-slate-200/50 dark:border-zinc-800">
                                    <div class="font-bold text-[10px] text-slate-400 uppercase tracking-wider">Non-Video Files Ignored (Up to 10 items):</div>
                                    <div class="max-h-24 overflow-y-auto space-y-1 font-mono text-[10px] text-slate-400">
                                        <template x-for="f in diagnostics.ignored_files">
                                            <div class="flex justify-between border-b border-slate-100 dark:border-zinc-900 pb-0.5 last:border-b-0">
                                                <span class="truncate pr-4" x-text="f.name"></span>
                                                <span class="shrink-0 text-indigo-500 dark:text-indigo-400" x-text="'MIME: ' + f.mime_type"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
@endif
    </div>

    <script>
        window.seriesListData = @js($seriesListData, JSON_UNESCAPED_UNICODE);

        function createFolderForm(seriesList) {
            return {
                open: false,
                folderName: '',
                searchQuery: '',
                showDropdown: false,
                series: seriesList || [],
                get filteredSeries() {
                    if (!this.searchQuery) return this.series;
                    return this.series.filter(s => s.title.toLowerCase().includes(this.searchQuery.toLowerCase()));
                }
            };
        }

        function bulkUploadAssistant() {
            return {
                open: false,
                files: [],
                prefix: 'episode_',
                startNumber: 1,
                maxBytes: 536870912,
                maxLabel: '512MB',
                popup: { open: false, type: 'warning', title: '', message: '', items: [], removeInvalid: false },

                showPopup(type, title, message, items = [], removeInvalid = false) {
                    this.popup = { open: true, type, title, message, items, removeInvalid };
                    this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
                },

                removeInvalid() {
                    this.files = this.files.filter(f => f.status !== 'invalid');
                },

                handleFiles(event) {
                    const picked = Array.from(event.target.files);
                    picked.forEach(file => {
                        // Smart regex to extract number from filename: ep01.mp4, 1.mp4, etc.
                        const name = file.name;
                        const match = name.match(/(?:ep|episode|h|_)_?(\d+)/i) || name.match(/(\d+)/);
                        const extractedNum = match ? parseInt(match[1]) : 1;

                        const ext = name.split('.').pop();
                        const tooBig = file.size > this.maxBytes;

                        this.files.push({
                            name: file.name,
                            size: file.size,
                            episode_number: extractedNum,
                            target_name: this.prefix + extractedNum + '.' + ext,
                            ext: ext,
                            fileRef: file,
                            status: tooBig ? 'invalid' : 'pending',
                            errorMsg: tooBig ? ('Exceeds the maximum allowed size (' + this.maxLabel + ')') : ''
                        });
                    });
                    this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
                },

                updateTargetFilename(index) {
                    const item = this.files[index];
                    item.target_name = this.prefix + item.episode_number + '.' + item.ext;
                },

                autoApplyNames() {
                    let num = this.startNumber;
                    this.files.forEach((item, index) => {
                        item.episode_number = num;
                        this.updateTargetFilename(index);
                        num++;
                    });
                },

                removeFile(index) {
                    this.files.splice(index, 1);
                },

                closeModal() {
                    this.open = false;
                    this.files = [];
                },

                async handleFormSubmit(event) {
                    const form = event.currentTarget;
                    const submitBtn = form.querySelector('button[type="submit"]');
                    const cancelBtn = form.querySelector('button[type="button"][variant="ghost"]');
                    const originalBtnText = submitBtn ? submitBtn.innerHTML : '';
                    const actionUrl = form.action;
                    const folderId = form.querySelector('input[name="media_folder_id"]').value;
                    const csrfToken = form.querySelector('input[name="_token"]').value;

                    const invalidFiles = this.files.filter(f => f.status === 'invalid');
                    if (invalidFiles.length) {
                        this.showPopup('warning', 'Some files are too large',
                            'The maximum allowed size is ' + this.maxLabel + ' (limited by your admin setting or the server PHP limits: upload_max_filesize / post_max_size). Remove these files or raise the limit, then try again.',
                            invalidFiles.map(f => f.name + ' (' + this.formatBytes(f.size) + ')'), true);
                        return;
                    }

                    const totalFiles = this.files.length;
                    if (totalFiles === 0) {
                        this.showPopup('warning', 'No files selected', 'Please select at least one file to upload.');
                        return;
                    }

                    const alreadyUploading = this.files.some(f => f.status === 'uploading' || f.status === 'success');
                    if (alreadyUploading) {
                        return;
                    }

                    if (submitBtn) {
                        submitBtn.disabled = true;
                    }
                    if (cancelBtn) {
                        cancelBtn.disabled = true;
                        cancelBtn.classList.add('opacity-50', 'cursor-not-allowed');
                    }

                    let successCount = 0;
                    let errorCount = 0;
                    const pendingItems = this.files.filter(f => f.status === 'pending' || f.status === 'error');

                    for (let i = 0; i < this.files.length; i++) {
                        const item = this.files[i];

                        if (item.status === 'success') {
                            successCount++;
                            continue;
                        }

                        item.status = 'uploading';
                        item.errorMsg = '';

                        await this.$nextTick();
                        if (typeof lucide !== 'undefined') lucide.createIcons();

                        if (submitBtn) {
                            submitBtn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Uploading ${i + 1} / ${totalFiles}...`;
                            if (typeof lucide !== 'undefined') lucide.createIcons();
                        }

                        try {
                            const perItemForm = new FormData();
                            perItemForm.append('_token', csrfToken);
                            if (folderId) {
                                perItemForm.append('media_folder_id', folderId);
                            }
                            perItemForm.append('names[0]', item.target_name);
                            perItemForm.append('files[0]', item.fileRef, item.target_name);

                            const response = await fetch(actionUrl, {
                                method: 'POST',
                                body: perItemForm,
                                redirect: 'follow',
                                credentials: 'include',
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                            });

                            if (response.ok) {
                                item.status = 'success';
                                successCount++;
                            } else {
                                let detail = 'HTTP ' + response.status + ' ' + response.statusText;
                                try {
                                    const data = await response.json();
                                    if (data && data.errors) {
                                        detail = Object.values(data.errors).flat().join(' ');
                                    } else if (data && data.message) {
                                        detail = data.message;
                                    }
                                } catch (e) {}
                                if (response.status === 413 || response.status === 419) {
                                    detail += ' (the file may exceed the server upload limit: check upload_max_filesize / post_max_size)';
                                }
                                item.status = 'error';
                                item.errorMsg = detail;
                                errorCount++;
                            }
                        } catch (err) {
                            item.status = 'error';
                            item.errorMsg = err.message || 'Network error';
                            errorCount++;
                        }

                        await this.$nextTick();
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    }

                    if (submitBtn) {
                        submitBtn.disabled = false;
                    }
                    if (cancelBtn) {
                        cancelBtn.disabled = false;
                        cancelBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    }

                    if (errorCount === 0 && successCount === totalFiles) {
                        if (submitBtn) {
                            submitBtn.innerHTML = '<i data-lucide="check-circle-2" class="w-4 h-4"></i> All Uploaded! Redirecting...';
                            if (typeof lucide !== 'undefined') lucide.createIcons();
                        }
                        setTimeout(() => {
                            const baseUrl = '{{ url('/media') }}';
                            window.location.href = baseUrl + (folderId ? '?folder_id=' + folderId : '');
                        }, 700);
                    } else {
                        if (submitBtn) {
                            submitBtn.innerHTML = originalBtnText;
                        }
                        const failed = this.files.filter(f => f.status === 'error');
                        this.showPopup('warning', 'Some uploads failed', successCount + ' file(s) uploaded, ' + errorCount + ' failed. Failed files are marked in red. Fix the issue and retry to send only the failed ones.', failed.map(f => f.name + ': ' + f.errorMsg));
                    }
                },

                formatBytes(bytes) {
                    if (bytes === 0) return '0 Bytes';
                    const k = 1024;
                    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                    const i = Math.floor(Math.log(bytes) / Math.log(k));
                    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
                }
            };
        }
    </script>
@endsection
