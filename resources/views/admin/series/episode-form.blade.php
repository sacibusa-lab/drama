@extends('layouts.admin')
@section('title', ($episode->exists ? 'Edit Episode' : 'Add Episode') . ' - ' . $series->title . ' - ' . $appName)
@section('content')
@php $isEdit = $episode->exists; @endphp
<div class="max-w-3xl mx-auto space-y-6 pb-16" x-data="{ sourceType: @js(old('source_type', $episode->source_type ?? 'upload')) }">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Series / <a href="{{ url('/series/' . $series->id) }}" class="hover:text-indigo-600">{{ $series->title }}</a> / <a href="{{ url('/series/' . $series->id . '/episodes') }}" class="hover:text-indigo-600">Episodes</a> / {{ $isEdit ? 'Edit' : 'Add' }}</div>
        <div class="flex items-center justify-between gap-4">
            <div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">{{ $isEdit ? 'Edit Episode ' . $episode->number : 'Add Episode' }}</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">{{ $series->title }}</p></div>
            <a href="{{ url('/series/' . $series->id . '/episodes') }}" class="inline-flex items-center gap-2 rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4"><i data-lucide="arrow-left" class="w-4 h-4"></i>Back to Episodes</a>
        </div>
    </div>

    <form method="POST" action="{{ $isEdit ? url('/series/' . $series->id . '/episodes/' . $episode->id) : url('/series/' . $series->id . '/episodes') }}" enctype="multipart/form-data" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-6">
        @csrf @if($isEdit) @method('PUT') @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Episode Number <span class="text-rose-500">*</span></label><input type="number" name="number" value="{{ old('number', $episode->number) }}" min="1" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Episode Title <span class="text-slate-400 font-normal">(optional)</span></label><input type="text" name="title" value="{{ old('title', $episode->title) }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Video Quality</label><select name="quality" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm">@foreach(['360p','480p','720p','1080p'] as $q)<option value="{{ $q }}" @selected(old('quality', $episode->quality ?? '1080p') === $q)>{{ $q }}</option>@endforeach</select></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Source Type <span class="text-rose-500">*</span></label><select name="source_type" x-model="sourceType" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"><option value="upload">Upload / Local File</option><option value="url">Direct URL</option><option value="embed">Embed Code</option></select></div>
        </div>

        <div x-show="sourceType === 'upload'" class="space-y-3">
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300">Upload Video File</label>
            @if($episode->video_path)<div class="text-xs text-slate-500 font-mono mb-1">Current: {{ $episode->video_path }}</div>@endif
            <input type="file" name="video" accept="video/*,.mkv" class="w-full text-xs">
            <p class="text-[11px] text-slate-400">Supported: MP4, MKV, MOV, WebM. Files are stored under media/{{ $series->id }}/.</p>
        </div>
        <div x-show="sourceType === 'url'" x-cloak>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Direct Video URL</label>
            <input type="text" name="video_url" value="{{ old('video_url', $episode->video_url) }}" placeholder="https://example.com/video.mp4" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-mono">
        </div>
        <div x-show="sourceType === 'embed'" x-cloak>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Embed Code</label>
            <textarea name="embed_code" rows="4" placeholder="<iframe ...></iframe>" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm font-mono">{{ old('embed_code', $episode->embed_code) }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-zinc-800">
            <a href="{{ url('/series/' . $series->id . '/episodes') }}" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4 inline-flex items-center">Cancel</a>
            <button type="submit" class="rounded-md bg-zinc-900 hover:bg-zinc-900/90 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">{{ $isEdit ? 'Update Episode' : 'Save Episode' }}</button>
        </div>
    </form>
</div>
@endsection
