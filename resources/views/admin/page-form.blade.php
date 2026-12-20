@extends('layouts.admin')
@section('title', ($page->exists ? 'Edit Page' : 'Add Page') . ' - ' . $appName)
@section('content')
<div class="max-w-4xl space-y-6">
    <div><div class="text-xs text-slate-500 mb-1">Home / Pages / {{ $page->exists ? 'Edit' : 'Add' }}</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">{{ $page->exists ? 'Edit Page' : 'Add Page' }}</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">{{ $page->exists ? 'Update this custom static page.' : 'Create a new custom static page.' }}</p></div>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl p-6">
        <form method="POST" action="{{ $page->exists ? url('/pages/' . $page->id) : url('/pages') }}" class="space-y-4">@csrf @if($page->exists) @method('PUT') @endif
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Page Title</label><input name="title" value="{{ old('title', $page->title) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Slug (URL Identifier)</label><input name="slug" value="{{ old('slug', $page->slug) }}" placeholder="about-us" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Page Content (HTML/Text)</label><textarea name="content" rows="14" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-mono">{{ old('content', $page->content) }}</textarea></div>
            <div class="flex flex-wrap gap-6"><label class="flex items-center gap-2 text-xs font-medium"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $page->is_active ?? true) ? 'checked' : '' }} class="rounded">Publish Immediately</label><label class="flex items-center gap-2 text-xs font-medium"><input type="checkbox" name="show_in_footer" value="1" {{ old('show_in_footer', $page->show_in_footer ?? true) ? 'checked' : '' }} class="rounded">Display in Footer</label></div>
            <div class="flex justify-end gap-2 pt-2"><a href="{{ url('/pages') }}" class="px-4 py-2 rounded-lg bg-slate-100 dark:bg-zinc-900 text-xs font-semibold">Cancel</a><button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold">Save Page</button></div>
        </form>
    </div>
</div>
@endsection
