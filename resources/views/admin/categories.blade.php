@extends('layouts.admin')
@section('title', 'Categories - ' . $appName)
@section('content')
                <nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Categories</span>
                <span class="hidden sm:inline">Categories</span>
            </span>
            </nav>

    <div x-data="{ createModal: false, editModal: false, activeCat: null }" class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Category Management</h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Organize mobile drama categories, icons, and display ordering.</p>
            </div>
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs" @click="createModal = true">
        <i data-lucide="folder-plus" class="w-4 h-4"></i>        <span>Create Category</span>
    </button>
                    </div>

        <!-- Categories Table -->
        <div class="w-full overflow-x-auto border border-slate-200 dark:border-zinc-800 rounded-xl bg-white dark:bg-zinc-900 shadow-2xs">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[11px] font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5">Category</th>
                        <th class="px-4 py-3.5">Slug</th>
                        <th class="px-4 py-3.5">Icon</th>
                        <th class="px-4 py-3.5">Order</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60 text-slate-700 dark:text-zinc-300">
                    @foreach($categories as $category)
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-zinc-800/40 transition-colors">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold">
                                        <i data-lucide="{{ $category->icon }}" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-zinc-100">{{ $category->name }}</div>
                                        <div class="text-[11px] text-slate-400 truncate max-w-xs">{{ $category->description ?: 'No description' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-500 text-[11px]">{{ $category->slug }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $category->icon }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $category->sort_order }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap {{ $category->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border-rose-200 dark:border-rose-800/50' }}">
    {{ $category->is_active ? 'Active' : 'Inactive' }}
</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="activeCat = {{ json_encode($category) }}; editModal = true">
        <i data-lucide="edit-2" class="w-4 h-4"></i>        <span>Edit</span>
    </button>
                                    <form method="POST" action="{{ url('/categories/' . $category->id) }}" class="inline" onsubmit="return confirm('Delete category?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-1 text-slate-400 hover:text-rose-500"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Create Category Modal -->
        <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4">
                <h3 class="text-lg font-bold text-slate-900 dark:text-zinc-100">Create Category</h3>
                <form method="POST" action="{{ url('/categories') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1">Name *</label>
                            <input type="text" name="name" required placeholder="e.g. Drama & Romance" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-slate-900 dark:text-zinc-100" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1">Lucide Icon</label>
                            <input type="text" name="icon" placeholder="e.g. heart, film, tv" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-slate-900 dark:text-zinc-100" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1">Description</label>
                        <textarea name="description" rows="2" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-slate-900 dark:text-zinc-100"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1">Sort Order</label>
                            <input type="number" name="sort_order" value="0" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-slate-900 dark:text-zinc-100" />
                        </div>
                        <div class="flex items-center pt-6">
                            <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700 dark:text-zinc-300">
                                <input type="checkbox" name="is_active" checked class="w-4 h-4 rounded text-indigo-600">
                                <span>Active Category</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="createModal = false">
                <span>Cancel</span>
    </button>
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <span>Create Category</span>
    </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Category Modal -->
        <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4">
                <h3 class="text-lg font-bold text-slate-900 dark:text-zinc-100">Edit Category</h3>
                <template x-if="activeCat">
                    <form :action="'/categories/' + activeCat.id" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1">Name *</label>
                                <input type="text" name="name" :value="activeCat.name" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1">Slug *</label>
                                <input type="text" name="slug" :value="activeCat.slug" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-slate-900 dark:text-zinc-100" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1">Description</label>
                            <textarea name="description" rows="2" x-text="activeCat.description" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-slate-900 dark:text-zinc-100"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1">Sort Order</label>
                                <input type="number" name="sort_order" :value="activeCat.sort_order" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-slate-900 dark:text-zinc-100" />
                            </div>
                            <div class="flex items-center pt-6">
                                <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700 dark:text-zinc-300">
                                    <input type="checkbox" name="is_active" :checked="activeCat.is_active" class="w-4 h-4 rounded text-indigo-600">
                                    <span>Active Category</span>
                                </label>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-3">
                            <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="editModal = false">
                <span>Cancel</span>
    </button>
                            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <span>Save Changes</span>
    </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
@endsection
