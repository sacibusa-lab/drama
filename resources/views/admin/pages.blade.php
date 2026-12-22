@extends('layouts.admin')
@section('title', 'Manage Pages - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Pages</span>
                <span class="hidden sm:inline">Pages</span>
            </span>
            </nav>

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Manage Pages</h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Create and manage custom static pages.</p>
            </div>
            <a href="{{ url('/pages/create') }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <i data-lucide="plus-circle" class="w-4 h-4"></i> <span>Add Page</span>
            </a>
        </div>

        <!-- Pages List Table Card -->
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">All Pages ({{ $pages->count() }})</h3>
                </div>
            </div>

            <div class="p-6">
                <div class="w-full overflow-x-auto md:overflow-x-visible scrollbar-thin">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[11px] font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3.5 whitespace-nowrap">Title</th>
                                <th class="px-4 py-3.5 whitespace-nowrap">Slug</th>
                                <th class="px-4 py-3.5 whitespace-nowrap">In Footer?</th>
                                <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
                                <th class="px-4 py-3.5 text-right whitespace-nowrap">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60 text-slate-700 dark:text-zinc-300">
                            @foreach($pages as $p)
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-zinc-800/40 transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="font-bold text-slate-900 dark:text-zinc-100">{{ $p->title }}</span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-500 dark:text-zinc-400">
                                        /p/{{ $p->slug }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap {{ $p->show_in_footer ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50' : 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300 border-slate-200 dark:border-zinc-700' }}">
{{ $p->show_in_footer ? 'Yes' : 'No' }}
</span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap {{ $p->is_active ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800/50' : 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300 border-slate-200 dark:border-zinc-700' }}">
{{ $p->is_active ? 'Active' : 'Inactive' }}
</span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-2.5">
                                            <!-- Edit button -->
                                            <a href="{{ url('/pages/' . $p->id . '/edit') }}" class="p-1 rounded text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                                            </a>

                                            <!-- Delete button -->
                                            <form method="POST" action="{{ url('/pages/' . $p->id) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete this page?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1 rounded text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 transition-colors">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Links -->
            </div>
        </div>
    </div>
@endsection
