@extends('layouts.admin')
@section('title', ($page->exists ? 'Edit Page' : 'Add Page') . ' - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <a href="{{ url('/pages') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">Pages</a>
                    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">{{ $page->exists ? 'Edit Page' : 'Add Page' }}</span>
                <span class="hidden sm:inline">{{ $page->exists ? 'Edit Page' : 'Add Page' }}</span>
            </span>
            </nav>

    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">{{ $page->exists ? 'Edit Page' : 'Add Page' }}</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">{{ $page->exists ? 'Modify custom static page parameters.' : 'Create a new custom static page.' }}</p>
        </div>

        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="p-6">
                <form method="POST" action="{{ $page->exists ? url('/pages/' . $page->id) : url('/pages') }}" class="space-y-6">
                    @csrf
                    @if($page->exists)
                        @method('PUT')
                    @endif
                    <!-- Title -->
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Page Title</label>
                        <input type="text" name="title" required value="{{ old('title', $page->title) }}" placeholder="e.g. Terms of Service" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-hidden focus:ring-2 focus:ring-indigo-500" />
                    </div>

                    <!-- Slug -->
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Slug (URL Identifier)</label>
                        @if($page->exists)
                            <input type="text" name="slug" required value="{{ old('slug', $page->slug) }}" placeholder="e.g. terms-of-service" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-hidden focus:ring-2 focus:ring-indigo-500" />
                        @else
                            <input type="text" name="slug" value="{{ old('slug') }}" placeholder="e.g. terms-of-service (leave empty to auto-generate)" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-xs font-mono text-slate-900 dark:text-zinc-100 focus:outline-hidden focus:ring-2 focus:ring-indigo-500" />
                        @endif
                    </div>

                    <!-- Content -->
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Page Content (HTML/Text)</label>
                        <textarea name="content" rows="12" required placeholder="Write the page content here (HTML tags are supported)..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-hidden focus:ring-2 focus:ring-indigo-500" >{{ old('content', $page->content) }}</textarea>
                    </div>

                    <!-- Toggle Options Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <!-- Is Active -->
                        <div class="flex items-center gap-3 bg-slate-50 dark:bg-zinc-950 p-4 rounded-xl border border-slate-200/60 dark:border-zinc-800/80">
                            <input type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $page->is_active ?? true)) class="rounded border-slate-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 w-4 h-4" />
                            <label for="is_active" class="select-none cursor-pointer">
                                <span class="block text-xs font-semibold text-slate-900 dark:text-zinc-100">Publish Immediately</span>
                                <span class="block text-[10px] text-slate-500">Make this page active and visible to public endpoints.</span>
                            </label>
                        </div>

                        <!-- In Footer -->
                        <div class="flex items-center gap-3 bg-slate-50 dark:bg-zinc-950 p-4 rounded-xl border border-slate-200/60 dark:border-zinc-800/80">
                            <input type="checkbox" name="in_footer" id="in_footer" value="1" @checked(old('in_footer', $page->show_in_footer ?? true)) class="rounded border-slate-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 w-4 h-4" />
                            <label for="in_footer" class="select-none cursor-pointer">
                                <span class="block text-xs font-semibold text-slate-900 dark:text-zinc-100">Display in Footer</span>
                                <span class="block text-[10px] text-slate-500">Enable flag to show in the website's footer menu list.</span>
                            </label>
                        </div>
                    </div>

                    <!-- Form Action Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-zinc-800/80">
                        <a href="{{ url('/pages') }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300">
                            <span>Cancel</span>
                        </a>
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                            <i data-lucide="check" class="w-4 h-4"></i> <span>{{ $page->exists ? 'Save Changes' : 'Save Page' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
