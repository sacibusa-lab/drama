@extends('layouts.admin')
@section('title', 'Series Management - ' . $appName)
@section('content')
@php
    $statusClasses = [
        'active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50',
        'draft' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400 border-amber-200 dark:border-amber-800/50',
        'upcoming' => 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-400 border-sky-200 dark:border-sky-800/50',
    ];
    $pageIds = $series->pluck('id')->values()->all();
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Series Manag…</span>
                <span class="hidden sm:inline">Series Management</span>
            </span>
            </nav>

<div x-data="{ selectedIds: [], selectAll: false }" class="space-y-6">
        <!-- Header Controls -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Short Drama Series</h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Manage mobile short dramas, posters, episode counts, genres, and preview cards.</p>
            </div>

            <a href="{{ url('/series/create') }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="plus-circle" class="w-4 h-4"></i>        <span>Add New Series</span>
    </a>
        </div>

        <!-- Filters & Search Toolbar -->
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50 p-4">

    <div class="p-6">
        <form method="GET" action="{{ url('/series') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search drama title, synopsis, slug..."
                    class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100"
                />

                <select name="is_featured" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100">
                    <option value="">All Featured Status</option>
                    <option value="1" @selected($isFeatured === '1')>Featured Only</option>
                    <option value="0" @selected($isFeatured === '0')>Not Featured</option>
                </select>

                <select name="status" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100">
                    <option value="">All Statuses</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="draft" @selected($status === 'draft')>Draft</option>
                    <option value="upcoming" @selected($status === 'upcoming')>Upcoming</option>
                </select>

                <select name="per_page" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100 font-semibold">
                    @foreach([10, 25, 50, 100, 200] as $pp)
                    <option value="{{ $pp }}" @selected($perPage === $pp)>{{ $pp }} Per Page</option>
                    @endforeach
                </select>

                <button type="submit" class="py-2 px-3 text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg transition-colors flex items-center justify-center gap-1.5">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i> Filter Series
                </button>
            </form>
    </div>
</div>

        <!-- Bulk Action Bar -->
        <form id="bulkForm" method="POST" action="{{ url('/series/bulk-delete') }}">
            @csrf
            <div
                x-show="selectedIds.length > 0"
                x-cloak
                class="flex items-center justify-between p-3 bg-indigo-950/80 border border-indigo-800 rounded-xl text-white text-xs mb-4 animate-fade-in"
            >
                <div class="flex items-center gap-2 font-medium">
                    <i data-lucide="check-square" class="w-4 h-4 text-indigo-400"></i>
                    <span>Selected <strong x-text="selectedIds.length"></strong> series</span>
                </div>
                <div class="flex items-center gap-2">
                    <template x-for="id in selectedIds" :key="id">
                        <input type="hidden" name="ids[]" :value="id" />
                    </template>
                    <button type="button" onclick="confirmBulkDelete()" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-500 rounded text-xs font-semibold">Delete Selected</button>
                </div>
            </div>
        </form>

        <!-- Series Grid / Data Table -->
        <div class="w-full overflow-x-auto border border-slate-200 dark:border-zinc-800 rounded-xl bg-white dark:bg-zinc-900 shadow-2xs">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[11px] font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">
                        <tr>
                            <th class="p-4 w-10 text-center whitespace-nowrap">
                                <input
                                    type="checkbox"
                                    x-model="selectAll"
                                    @change="selectedIds = selectAll ? [{{ implode(',', $pageIds) }}] : []"
                                    class="rounded bg-slate-100 dark:bg-zinc-800 border-slate-350 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 w-4 h-4 cursor-pointer"
                                />
                            </th>
                            <th class="px-4 py-3.5">Series Poster & Title</th>
                            <th class="px-4 py-3.5">Genres & Tags</th>
                            <th class="px-4 py-3.5">Free Episodes</th>
                            <th class="px-4 py-3.5">Views & Likes</th>
                            <th class="px-4 py-3.5">Badges / Settings</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60 text-slate-700 dark:text-zinc-300">
                        @forelse($series as $item)
                        @php
                            $genreNames = $item->categories->pluck('name');
                            $langCodes = array_values(array_filter((array) ($item->languages ?? [])));
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-zinc-800/40 transition-colors">
                                <td class="p-4 text-center align-middle">
                                    <input
                                        type="checkbox"
                                        :value="{{ $item->id }}"
                                        x-model="selectedIds"
                                        class="rounded bg-slate-100 dark:bg-zinc-800 border-slate-350 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 w-4 h-4 cursor-pointer"
                                    />
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $item->poster_url }}" class="w-12 h-16 shrink-0 rounded-lg object-cover border border-slate-200 dark:border-zinc-700 shadow-xs" />
                                        <div class="flex flex-col gap-1 min-w-0">
                                            <a href="{{ url('/series/' . $item->id) }}" class="font-bold text-sm text-slate-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 truncate leading-snug">{{ $item->title }}</a>
                                            <div class="text-[10px] font-mono text-slate-400 truncate leading-tight">{{ $item->slug }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex flex-wrap gap-1 max-w-[180px]">
                                        @foreach($genreNames->take(2) as $genre)
                                        <span class="text-[10px] px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/50 text-indigo-650 dark:text-indigo-400 font-semibold border border-indigo-200/50 dark:border-indigo-800/40 whitespace-nowrap">{{ $genre }}</span>
                                        @endforeach
                                        @if($genreNames->count() > 2)
                                        <span class="text-[10px] px-2 py-0.5 rounded bg-slate-50 dark:bg-zinc-800 text-slate-600 dark:text-zinc-400 font-semibold border border-slate-200 dark:border-zinc-700/60 whitespace-nowrap">+{{ $genreNames->count() - 2 }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 text-xs font-bold whitespace-nowrap border border-emerald-200/50 dark:border-emerald-800/20">
                                        <i data-lucide="gift" class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0"></i>
                                        <span>{{ $item->free_episodes }} Free Ep.</span>
                                    </span>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex flex-col gap-1 text-[11px] font-medium whitespace-nowrap">
                                        <span class="flex items-center gap-1.5 text-slate-650 dark:text-zinc-400">
                                            <i data-lucide="eye" class="w-3.5 h-3.5 text-indigo-500/80"></i>
                                            <span>{{ number_format($item->views) }}</span>
                                        </span>
                                        <span class="flex items-center gap-1.5 text-slate-650 dark:text-zinc-400">
                                            <i data-lucide="heart" class="w-3.5 h-3.5 text-rose-500/80"></i>
                                            <span>{{ number_format($item->likes) }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="space-y-2">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            @if($item->is_premium)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-purple-600/10 text-purple-600 dark:text-purple-400 font-extrabold text-[9px] uppercase border border-purple-500/20 whitespace-nowrap">
                                                <i data-lucide="crown" class="w-2.5 h-2.5 fill-purple-600/25 text-purple-600"></i> Premium
                                            </span>
                                            @endif
                                            @if($item->is_featured)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400 font-extrabold text-[9px] uppercase border border-amber-500/20 whitespace-nowrap">
                                                <i data-lucide="star" class="w-2.5 h-2.5 fill-amber-500/25 text-amber-550"></i> Featured
                                            </span>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap gap-1 items-center">
                                            @if(count($langCodes) > 0)
                                            <i data-lucide="globe" class="w-3.5 h-3.5 text-rose-500/80 shrink-0"></i>
                                            @foreach(array_slice($langCodes, 0, 2) as $code)
                                            <span class="px-1.5 py-0.5 bg-rose-50 dark:bg-rose-950/20 text-rose-600 dark:text-rose-450 font-bold text-[9px] uppercase border border-rose-100 dark:border-rose-900/40 rounded shadow-3xs whitespace-nowrap">{{ $code }}</span>
                                            @endforeach
                                            @if(count($langCodes) > 2)
                                            <span class="px-1.5 py-0.5 bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-400 font-bold text-[9px] uppercase border border-slate-200 dark:border-zinc-700 rounded shadow-3xs whitespace-nowrap">+{{ count($langCodes) - 2 }}</span>
                                            @endif
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap {{ $statusClasses[$item->status] ?? 'bg-slate-50 text-slate-600 dark:bg-zinc-800 dark:text-zinc-400 border-slate-200 dark:border-zinc-700' }}">
    {{ ucfirst($item->status) }}
</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ url('/series/' . $item->id) }}" class="p-1.5 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400" title="View details & Preview Card">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                        <a href="{{ url('/series/' . $item->id . '/edit?redirect_to=%2Fseries') }}" class="p-1.5 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400" title="Edit">
                                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                                        </a>
                                        <a href="{{ url('/series/' . $item->id . '/episodes') }}" class="p-1.5 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400" title="Manage Episodes">
                                            <i data-lucide="video" class="w-4 h-4"></i>
                                        </a>
                                        <form method="POST" action="{{ url('/series/' . $item->id) }}" class="inline delete-series-form-{{ $item->id }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" onclick="confirmDeleteSeries({{ $item->id }}, @js($item->title))" class="p-1.5 text-slate-400 hover:text-rose-600 dark:hover:text-rose-400" title="Delete">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-500 dark:text-zinc-400">No series found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $series->links() }}
            </div>
            </div>

    <!-- SweetAlert2 Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmDeleteSeries(id, title) {
            Swal.fire({
                title: 'Are you sure?',
                text: `You are about to delete series "${title}". This will soft-delete the series and all related episodes.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel',
                background: document.documentElement.classList.contains('dark') ? '#18181b' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#f4f4f5' : '#18181b'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.querySelector(`.delete-series-form-${id}`).submit();
                }
            });
        }

        function confirmBulkDelete() {
            const count = document.getElementById('bulkForm').querySelectorAll('input[name="ids[]"]').length;
            Swal.fire({
                title: 'Delete Selected Series?',
                text: `You have selected ${count} series to delete. This will soft-delete all of them!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete all!',
                cancelButtonText: 'Cancel',
                background: document.documentElement.classList.contains('dark') ? '#18181b' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#f4f4f5' : '#18181b'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('bulkForm').submit();
                }
            });
        }
    </script>
@endsection
